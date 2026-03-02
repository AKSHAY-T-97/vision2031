<?php

namespace App\Http\Controllers;

use App\Models\Gate;
use App\Models\GateSession;
use App\Models\GateScan;
use App\Models\Invitation;
use App\Models\OrganizationType;
use App\Models\ParticipationType;
use App\Models\Registration;
use App\Models\RegistrationDeskImportLog;
use App\Models\RegistrationKey;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use App\Events\RegistrationCreated;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use App\Imports\InvitationRawImport;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataValidation;
use PhpOffice\PhpSpreadsheet\NamedRange;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class RegistrationController extends Controller
{
    public function create(string $token)
    {
        $invitation = Invitation::where('token', $token)->firstOrFail();

        $this->ensureInvitationIsValid($invitation);

        $participationTypes = ParticipationType::orderBy('sort_order')->get();
        $organizationTypes = OrganizationType::orderBy('sort_order')->get();

        return view('registrations.create', compact('invitation', 'participationTypes', 'organizationTypes'));
    }

    public function store(Request $request, string $token)
    {
        $invitation = Invitation::where('token', $token)->firstOrFail();

        $this->ensureInvitationIsValid($invitation);

        $validated = $this->validateInvitationRegistration($request);
        if ($invitation->participation_type) {
            $validated['participation_type'] = $invitation->participation_type;
        }

        // If the invited person is attending themself, require the submitted mobile to match
        // the invited mobile. If delegating, the attendee (delegate) will provide their own mobile.
        if (($validated['attending_type'] ?? 'self') === 'self') {
            if ($validated['mobile'] !== $invitation->mobile) {
                return back()
                    ->withInput()
                    ->withErrors(['mobile' => 'The mobile number must match the invited number.']);
            }

            // If the invitation has an email, require it to match when the invited person attends themself
            if ($invitation->email) {
                if (($validated['email'] ?? null) !== $invitation->email) {
                    return back()
                        ->withInput()
                        ->withErrors(['email' => 'The email must match the invited email.']);
                }
            }
        }

        if (User::where('mobile', $validated['mobile'])->exists()) {
            return back()
                ->withInput()
                ->withErrors(['mobile' => 'An attendee is already registered with this mobile number.']);
        }

        $registration = $this->createInvitationRegistration($invitation, $validated, 'invitation');

        Auth::login($registration->user);

        // Dispatch registration created event so notifications can be sent (email/sms/whatsapp)
        event(new RegistrationCreated($registration));

        return redirect()->route('qr.card')->with('status', 'Registration submitted. Your details are pending approval.');
    }

    protected function ensureInvitationIsValid(Invitation $invitation): void
    {
        abort_if($invitation->status === 'registered', 410, 'This invitation has already been used.');

        if ($invitation->expires_at && $invitation->expires_at->isPast()) {
            abort(410, 'This invitation link has expired.');
        }
    }

    protected function buildRegistrationCode(?string $participationType = null): string
    {
        $code = null;
        if ($participationType) {
            $code = ParticipationType::where('slug', $participationType)->value('code');
        }

        $prefix = $code ? strtoupper($code) : 'ID';

        return $prefix . '-' . now()->format('ymd') . '-' . strtoupper(Str::random(4));
    }

    protected function buildQrPayload(string $mobile): string
    {
        return hash('sha256', $mobile . '|' . now()->timestamp . '|' . Str::random());
    }

    /**
     * Public event registration (non-invitation).
     */
    public function eventCreate()
    {
        $participationTypes = ParticipationType::orderBy('sort_order')->get();
        $organizationTypes = OrganizationType::orderBy('sort_order')->get();

        return view('registrations.event', compact('participationTypes', 'organizationTypes'));
    }

    public function eventKeyLookup(Request $request)
    {
        $code = trim((string) $request->query('key', ''));
        if ($code === '') {
            return response()->json(['valid' => false]);
        }

        $registrationKey = RegistrationKey::where('code', $code)->first();
        if (!$registrationKey || $registrationKey->status !== 'active' || $registrationKey->used_at) {
            return response()->json(['valid' => false]);
        }

        return response()->json([
            'valid' => true,
            'participation_type' => $registrationKey->participation_type,
        ]);
    }

    public function eventStore(Request $request)
    {
        $validated = $this->validateDirectRegistration($request);

        $registrationKey = RegistrationKey::where('code', $validated['registration_key'])->first();
        if (!$registrationKey || $registrationKey->status !== 'active' || $registrationKey->used_at) {
            return back()
                ->withInput()
                ->withErrors(['registration_key' => 'This registration key is invalid or already used.']);
        }
        if (($registrationKey->participation_type ?? null) !== $validated['participation_type']) {
            return back()
                ->withInput()
                ->withErrors(['registration_key' => 'This registration key is not valid for the selected participation type.']);
        }

        if (User::where('mobile', $validated['mobile'])->exists()) {
            return back()
                ->withInput()
                ->withErrors(['mobile' => 'An attendee is already registered with this mobile number.']);
        }

        $registration = $this->createDirectRegistration($validated, 'self');

        $registrationKey->update([
            'status' => 'used',
            'used_by_registration_id' => $registration->id,
            'used_at' => now(),
        ]);

        Auth::login($registration->user);

        event(new RegistrationCreated($registration));

        return redirect()->route('qr.card')->with('status', 'Registration successful! Show your QR code at the event.');
    }

    public function manualCreate(Request $request, Invitation $invitation)
    {
        $this->ensureInviterOwnsInvitation($request, $invitation);
        $this->ensureInvitationIsValid($invitation);

        $participationTypes = ParticipationType::orderBy('sort_order')->get();
        $organizationTypes = OrganizationType::orderBy('sort_order')->get();
        $formAction = route('invitations.manual.store', $invitation);
        $pageTitle = 'Manual registration';
        $introText = 'Enter attendee details on behalf of the invitee.';

        return view('registrations.create', compact(
            'invitation',
            'participationTypes',
            'organizationTypes',
            'formAction',
            'pageTitle',
            'introText'
        ));
    }

    public function manualStore(Request $request, Invitation $invitation)
    {
        $this->ensureInviterOwnsInvitation($request, $invitation);
        $this->ensureInvitationIsValid($invitation);

        $validated = $this->validateInvitationRegistration($request);
        if ($invitation->participation_type) {
            $validated['participation_type'] = $invitation->participation_type;
        }

        if (($validated['attending_type'] ?? 'self') === 'self') {
            if ($validated['mobile'] !== $invitation->mobile) {
                return back()
                    ->withInput()
                    ->withErrors(['mobile' => 'The mobile number must match the invited number.']);
            }

            if ($invitation->email) {
                if (($validated['email'] ?? null) !== $invitation->email) {
                    return back()
                        ->withInput()
                        ->withErrors(['email' => 'The email must match the invited email.']);
                }
            }
        }

        if (User::where('mobile', $validated['mobile'])->exists()) {
            return back()
                ->withInput()
                ->withErrors(['mobile' => 'An attendee is already registered with this mobile number.']);
        }

        $registration = $this->createInvitationRegistration($invitation, $validated, 'invitation_manual', $request->user()->id);

        event(new RegistrationCreated($registration));

        return redirect()
            ->route('invitations.index')
            ->with('status', 'Manual registration completed.');
    }

    protected function ensureInviterOwnsInvitation(Request $request, Invitation $invitation): void
    {
        $user = $request->user();
        abort_unless($user && (int) $invitation->inviter_id === (int) $user->id, 403);
    }

    protected function ensureDeskRegistrationOwner(Request $request, Registration $registration): void
    {
        $user = $request->user();
        abort_unless($user && (int) $registration->created_by === (int) $user->id, 403);
    }

    protected function ensureSessionRegistrationLimit(?int $gateSessionId, ?int $ignoreRegistrationId = null)
    {
        if (!$gateSessionId) {
            return null;
        }

        $session = GateSession::find($gateSessionId);
        if (!$session || empty($session->registration_limit)) {
            return null;
        }

        $query = Registration::where('gate_session_id', $session->id);
        if ($ignoreRegistrationId) {
            $query->where('id', '!=', $ignoreRegistrationId);
        }

        if ($query->count() >= (int) $session->registration_limit) {
            return back()
                ->withInput()
                ->withErrors(['gate_session_id' => 'Registration limit reached for the selected session.']);
        }

        return null;
    }

    public function deskIndex(Request $request)
    {
        $registrationsQuery = $this->deskRegistrationsQuery($request);

        $registrations = $registrationsQuery->paginate(25)->withQueryString();

        $gates = Gate::orderBy('name')->get();
        $gateSessions = GateSession::orderBy('name')->get();
        return view('registrations.desk.index', compact('registrations', 'gates', 'gateSessions'));
    }

    public function deskExport(Request $request)
    {
        $registrationsQuery = $this->deskRegistrationsQuery($request);
        $fileName = 'registration-desk-' . now()->format('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
        ];

        return response()->stream(function () use ($registrationsQuery) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Registration Code',
                'Full Name',
                'Mobile',
                'Email',
                'Participation Type',
                'Designation',
                'Organization',
                'Gate',
                'Session',
                'Created At',
                'Created By',
                'Created By Email',
            ]);

            foreach ($registrationsQuery->cursor() as $registration) {
                fputcsv($handle, [
                    $registration->registration_code,
                    $registration->full_name,
                    $registration->mobile,
                    $registration->email,
                    $registration->participation_type,
                    $registration->designation,
                    $registration->organization,
                    $registration->gate?->name,
                    $registration->gateSession?->name,
                    $registration->created_at?->format('Y-m-d H:i:s'),
                    $registration->createdBy?->name,
                    $registration->createdBy?->email,
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    private function deskRegistrationsQuery(Request $request)
    {
        $registrationsQuery = Registration::where('created_by', $request->user()->id)
            ->orderByDesc('created_at')
            ->with(['gate', 'gateSession', 'createdBy']);

        if ($request->filled('registration_code')) {
            $registrationsQuery->where('registration_code', 'like', '%' . $request->registration_code . '%');
        }

        if ($request->filled('full_name')) {
            $registrationsQuery->where('full_name', 'like', '%' . $request->full_name . '%');
        }

        if ($request->filled('mobile')) {
            $registrationsQuery->where('mobile', 'like', '%' . $request->mobile . '%');
        }

        if ($request->filled('email')) {
            $registrationsQuery->where('email', 'like', '%' . $request->email . '%');
        }

        if ($request->filled('gate_id')) {
            $registrationsQuery->where('gate_id', $request->gate_id);
        }

        if ($request->filled('gate_session_id')) {
            $registrationsQuery->where('gate_session_id', $request->gate_session_id);
        }

        return $registrationsQuery;
    }

    public function deskCreate()
    {
        $participationTypes = ParticipationType::orderBy('sort_order')->get();
        $organizationTypes = OrganizationType::orderBy('sort_order')->get();
        $gates = Gate::orderBy('name')->get();
        $formAction = route('registration.desk.store');
        $pageTitle = 'Create Registration';
        $introText = 'Enter attendee details to create a registration.';
        $cancelRoute = route('registration.desk.index');

        return view('registrations.desk.create', compact(
            'participationTypes',
            'organizationTypes',
            'gates',
            'formAction',
            'pageTitle',
            'introText',
            'cancelRoute'
        ));
    }

    public function deskEdit(Request $request, Registration $registration)
    {
        $this->ensureDeskRegistrationOwner($request, $registration);

        $participationTypes = ParticipationType::orderBy('sort_order')->get();
        $organizationTypes = OrganizationType::orderBy('sort_order')->get();
        $gates = Gate::orderBy('name')->get();
        $formAction = route('registration.desk.update', $registration);
        $pageTitle = 'Edit Registration';
        $introText = 'Update attendee details for this registration.';
        $cancelRoute = route('registration.desk.index');

        return view('registrations.desk.create', compact(
            'registration',
            'participationTypes',
            'organizationTypes',
            'gates',
            'formAction',
            'pageTitle',
            'introText',
            'cancelRoute'
        ));
    }

    public function getGateSessions(Request $request)
    {
        $gateId = $request->query('gate_id');
        if (!$gateId) {
            $sessions = GateSession::orderBy('name')->get(['id', 'name']);
        } else {
            $sessions = GateSession::where('gate_id', $gateId)->orderBy('name')->get(['id', 'name']);
        }
        return response()->json($sessions);
    }

    public function deskStore(Request $request)
    {
        $validated = $this->validateDeskRegistration($request);
        $validated['password'] = 'Event@1234';

        // Validate that gate_session_id belongs to gate_id if both are provided
        if (!empty($validated['gate_id']) && !empty($validated['gate_session_id'])) {
            $session = GateSession::where('id', $validated['gate_session_id'])->where('gate_id', $validated['gate_id'])->first();
            if (!$session) {
                return back()
                    ->withInput()
                    ->withErrors(['gate_session_id' => 'The selected session does not belong to the selected gate.']);
            }
        }

        if (User::where('mobile', $validated['mobile'])->exists()) {
            return back()
                ->withInput()
                ->withErrors(['mobile' => 'An attendee is already registered with this mobile number.']);
        }

        if ($response = $this->ensureSessionRegistrationLimit($validated['gate_session_id'] ?? null)) {
            return $response;
        }

        $registration = $this->createDirectRegistration($validated, 'manual', $request->user()->id);
        // Auto-generate ID card for desk registrations
        try {
            $idcardController = app(\App\Http\Controllers\IdCardController::class);
            $idcardController->generateAndSave($request, $registration);

            // Attempt to send WhatsApp message after ID card generation
            try {
                $idcardController->sendWhatsApp($request, $registration);
            } catch (\Throwable $we) {
                Log::warning('WhatsApp send failed for desk registration', [
                    'registration_id' => $registration->id,
                    'error' => $we->getMessage(),
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('ID card generation failed for desk registration', [
                'registration_id' => $registration->id,
                'error' => $e->getMessage(),
            ]);
        }

        // event(new RegistrationCreated($registration));

        return redirect()
            ->route('registration.desk.index')
            ->with('status', 'Registration saved.');
    }

    public function deskImportIndex(Request $request)
    {
        $participationTypes = ParticipationType::orderBy('sort_order')->get();
        $gates = Gate::orderBy('name')->get();
        $importLogs = RegistrationDeskImportLog::where('imported_by', $request->user()->id)
            ->latest()
            ->take(25)
            ->get();

        return view('registrations.desk.import', compact('importLogs', 'participationTypes', 'gates'));
    }

    public function deskImportSample()
    {
        $fileName = 'registration-desk-import-sample.csv';

        $headers = [
            'first_name',
            'last_name (optional)',
            'gender',
            'email (optional)',
            'mobile',
            'whatsapp_number',
            'accomp_no',
            'organization',
            'organization_type',
            'designation',
        ];

        $sampleRow = [
            'Asha',
            'Kumar',  // Optional
            'female',
            'asha@example.com',  // Optional
            '+91 9876543210',
            '+91 9876543210',
            '0',
            'Example Org',
            'industry',
            'Manager',
        ];

        $callback = function () use ($headers, $sampleRow) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, $headers);
            // fputcsv($handle, $sampleRow);
            fclose($handle);
        };

        return response()->streamDownload($callback, $fileName, [
            'Content-Type' => 'text/csv',
        ]);
    }

    public function deskImportSampleXlsx()
    {
        $fileName = 'registration-desk-import-template.xlsx';
        $participationTypes = ParticipationType::orderBy('sort_order')->get(['name', 'slug']);
        $organizationTypes = OrganizationType::orderBy('sort_order')->get(['name', 'slug']);
        $gates = Gate::orderBy('name')->get(['id', 'name']);
        $gateSessions = GateSession::orderBy('name')->get(['id', 'name', 'gate_id']);

        if ($participationTypes->isEmpty()) {
            return back()->withErrors(['import_file' => 'Participation types are not configured.']);
        }

        if ($organizationTypes->isEmpty()) {
            return back()->withErrors(['import_file' => 'Organization types are not configured.']);
        }

        if ($gates->isEmpty()) {
            return back()->withErrors(['import_file' => 'Gates are not configured.']);
        }

        if ($gateSessions->isEmpty()) {
            return back()->withErrors(['import_file' => 'Gate sessions are not configured.']);
        }

        $headers = [
            'participation_type',
            'first_name',
            'last_name (optional)',
            'gender',
            'email (optional)',
            'mobile',
            'whatsapp_number',
            'accomp_no',
            'organization',
            'organization_type',
            'designation',
            'venue',
            'session',
        ];

        $firstGate = $gates->first();
        $firstSession = $gateSessions->firstWhere('gate_id', $firstGate?->id) ?? $gateSessions->first();

        $sampleRow = [
            $participationTypes->first()['name'] ?? '',
            'Asha',
            'Kumar',
            'female',
            'asha@example.com',
            '+91 9876543210',
            '+91 9876543210',
            '0',
            'Example Org',
            $organizationTypes->first()['name'] ?? '',
            'Manager',
            $firstGate?->name ?? '',
            $firstSession?->name ?? '',
        ];

        $spreadsheet = new Spreadsheet();
        $templateSheet = $spreadsheet->getActiveSheet();
        $templateSheet->setTitle('Template');
        $templateSheet->fromArray($headers, null, 'A1');
        // $templateSheet->fromArray($sampleRow, null, 'A2');

        $listSheet = $spreadsheet->createSheet();
        $listSheet->setTitle('Lists');
        $listSheet->fromArray(['Participation Types', 'Organization Types', 'Gender', 'Gates', 'Gate Keys'], null, 'A1');
        $listSheet->fromArray(
            $participationTypes->pluck('name')->map(fn ($value) => [$value])->toArray(),
            null,
            'A2'
        );
        $listSheet->fromArray(
            $organizationTypes->pluck('name')->map(fn ($value) => [$value])->toArray(),
            null,
            'B2'
        );
        $listSheet->fromArray([['male'], ['female'], ['other']], null, 'C2');
        $listSheet->fromArray(
            $gates->pluck('name')->map(fn ($value) => [$value])->toArray(),
            null,
            'D2'
        );
        $listSheet->fromArray(
            $gates->map(fn ($gate) => ['G' . $gate->id])->toArray(),
            null,
            'E2'
        );

        $sessionsByGate = $gateSessions->groupBy('gate_id');
        $sessionStartColIndex = 6; // column F
        $sessionColIndex = $sessionStartColIndex;
        foreach ($gates as $gate) {
            $gateKey = 'G' . $gate->id;
            $colLetter = Coordinate::stringFromColumnIndex($sessionColIndex);
            $listSheet->setCellValue($colLetter . '1', 'Sessions_' . $gateKey);
            $sessionNames = ($sessionsByGate[$gate->id] ?? collect())->pluck('name')->values();
            foreach ($sessionNames as $idx => $name) {
                $listSheet->setCellValue($colLetter . (2 + $idx), $name);
            }

            $endRow = max(2, 1 + $sessionNames->count());
            $range = $listSheet->getTitle() . '!' . '$' . $colLetter . '$2:$' . $colLetter . '$' . $endRow;
            $spreadsheet->addNamedRange(new NamedRange('Sessions_' . $gateKey, $listSheet, $range));

            $sessionColIndex++;
        }

        $listSheet->setSheetState(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet::SHEETSTATE_HIDDEN);

        $participationCol = Coordinate::stringFromColumnIndex(array_search('participation_type', $headers, true) + 1);
        $genderCol = Coordinate::stringFromColumnIndex(array_search('gender', $headers, true) + 1);
        $organizationCol = Coordinate::stringFromColumnIndex(array_search('organization_type', $headers, true) + 1);
        $gateCol = Coordinate::stringFromColumnIndex(array_search('venue', $headers, true) + 1);
        $sessionCol = Coordinate::stringFromColumnIndex(array_search('session', $headers, true) + 1);
        $gateKeyColIndex = count($headers) + 1;
        $gateKeyCol = Coordinate::stringFromColumnIndex($gateKeyColIndex);
        $participationEnd = count($participationTypes) + 1;
        $organizationEnd = count($organizationTypes) + 1;
        $gateEnd = count($gates) + 1;
        $participationRange = "'Lists'!\$A\$2:\$A\$" . $participationEnd;
        $organizationRange = "'Lists'!\$B\$2:\$B\$" . $organizationEnd;
        $genderRange = "'Lists'!\$C\$2:\$C\$4";
        $gateRange = "'Lists'!\$D\$2:\$D\$" . $gateEnd;

        $maxRows = 2000;
        for ($row = 2; $row <= $maxRows; $row++) {
            $participationValidation = new DataValidation();
            $participationValidation->setType(DataValidation::TYPE_LIST);
            $participationValidation->setErrorStyle(DataValidation::STYLE_STOP);
            $participationValidation->setAllowBlank(true);
            $participationValidation->setShowDropDown(true);
            $participationValidation->setFormula1($participationRange);
            $templateSheet->setDataValidation($participationCol . $row, $participationValidation);

            $genderValidation = new DataValidation();
            $genderValidation->setType(DataValidation::TYPE_LIST);
            $genderValidation->setErrorStyle(DataValidation::STYLE_STOP);
            $genderValidation->setAllowBlank(true);
            $genderValidation->setShowDropDown(true);
            $genderValidation->setFormula1($genderRange);
            $templateSheet->setDataValidation($genderCol . $row, $genderValidation);

            $organizationValidation = new DataValidation();
            $organizationValidation->setType(DataValidation::TYPE_LIST);
            $organizationValidation->setErrorStyle(DataValidation::STYLE_STOP);
            $organizationValidation->setAllowBlank(true);
            $organizationValidation->setShowDropDown(true);
            $organizationValidation->setFormula1($organizationRange);
            $templateSheet->setDataValidation($organizationCol . $row, $organizationValidation);

            $gateValidation = new DataValidation();
            $gateValidation->setType(DataValidation::TYPE_LIST);
            $gateValidation->setErrorStyle(DataValidation::STYLE_STOP);
            $gateValidation->setAllowBlank(true);
            $gateValidation->setShowDropDown(true);
            $gateValidation->setFormula1($gateRange);
            $templateSheet->setDataValidation($gateCol . $row, $gateValidation);

            $gateKeyCell = $gateKeyCol . $row;
            $templateSheet->setCellValue(
                $gateKeyCell,
                '=IFERROR(VLOOKUP(' . $gateCol . $row . ',\'Lists\'!$D$2:$E$' . $gateEnd . ',2,FALSE),"")'
            );

            $sessionValidation = new DataValidation();
            $sessionValidation->setType(DataValidation::TYPE_LIST);
            $sessionValidation->setErrorStyle(DataValidation::STYLE_STOP);
            $sessionValidation->setAllowBlank(true);
            $sessionValidation->setShowDropDown(true);
            $sessionValidation->setFormula1('=INDIRECT("Sessions_"&' . $gateKeyCell . ')');
            $templateSheet->setDataValidation($sessionCol . $row, $sessionValidation);
        }

        $templateSheet->getColumnDimension($gateKeyCol)->setVisible(false);

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function deskImportSampleXlsxSimple()
    {
        $fileName = 'registration-desk-import-template-simple.xlsx';
        $participationTypes = ParticipationType::orderBy('sort_order')->get(['name', 'slug']);
        $organizationTypes = OrganizationType::orderBy('sort_order')->get(['name', 'slug']);
        $gates = Gate::orderBy('name')->get(['id', 'name']);
        $gateSessions = GateSession::orderBy('name')->get(['id', 'name', 'gate_id']);

        if ($participationTypes->isEmpty()) {
            return back()->withErrors(['import_file' => 'Participation types are not configured.']);
        }

        if ($organizationTypes->isEmpty()) {
            return back()->withErrors(['import_file' => 'Organization types are not configured.']);
        }

        if ($gates->isEmpty()) {
            return back()->withErrors(['import_file' => 'Gates are not configured.']);
        }

        if ($gateSessions->isEmpty()) {
            return back()->withErrors(['import_file' => 'Gate sessions are not configured.']);
        }

        $headers = [
            'participation_type',
            'first_name',
            'last_name (optional)',
            'gender',
            'email (optional)',
            'mobile',
            'whatsapp_number',
            'accomp_no',
            'organization',
            'organization_type',
            'designation',
            'venue',
            'session',
        ];

        $firstGate = $gates->first();
        $firstSession = $gateSessions->firstWhere('gate_id', $firstGate?->id) ?? $gateSessions->first();

        $sampleRow = [
            $participationTypes->first()['name'] ?? '',
            'Asha',
            'Kumar',  // Optional
            'female',
            'asha@example.com',  // Optional
            '+91 9876543210',
            '+91 9876543210',
            '0',
            'Example Org',
            $organizationTypes->first()['name'] ?? '',
            'Manager',
            $firstGate?->name ?? '',
            $firstSession?->name ?? '',
        ];

        $spreadsheet = new Spreadsheet();
        $templateSheet = $spreadsheet->getActiveSheet();
        $templateSheet->setTitle('Template');
        $templateSheet->fromArray($headers, null, 'A1');
        // $templateSheet->fromArray($sampleRow, null, 'A2');

        $listSheet = $spreadsheet->createSheet();
        $listSheet->setTitle('Lists');
        $listSheet->fromArray(['Participation Types', 'Organization Types', 'Gender', 'Gates', 'Sessions', 'Session Gate'], null, 'A1');
        $listSheet->fromArray(
            $participationTypes->pluck('name')->map(fn ($value) => [$value])->toArray(),
            null,
            'A2'
        );
        $listSheet->fromArray(
            $organizationTypes->pluck('name')->map(fn ($value) => [$value])->toArray(),
            null,
            'B2'
        );
        $listSheet->fromArray([['male'], ['female'], ['other']], null, 'C2');
        $listSheet->fromArray(
            $gates->pluck('name')->map(fn ($value) => [$value])->toArray(),
            null,
            'D2'
        );
        $listSheet->fromArray(
            $gateSessions->pluck('name')->map(fn ($value) => [$value])->toArray(),
            null,
            'E2'
        );
        $listSheet->fromArray(
            $gateSessions->map(fn ($session) => [$gates->firstWhere('id', $session->gate_id)?->name ?? ''])->toArray(),
            null,
            'F2'
        );
        $listSheet->setSheetState(\PhpOffice\PhpSpreadsheet\Worksheet\Worksheet::SHEETSTATE_HIDDEN);

        $participationCol = Coordinate::stringFromColumnIndex(array_search('participation_type', $headers, true) + 1);
        $genderCol = Coordinate::stringFromColumnIndex(array_search('gender', $headers, true) + 1);
        $organizationCol = Coordinate::stringFromColumnIndex(array_search('organization_type', $headers, true) + 1);
        $gateCol = Coordinate::stringFromColumnIndex(array_search('venue', $headers, true) + 1);
        $sessionCol = Coordinate::stringFromColumnIndex(array_search('session', $headers, true) + 1);
        $participationEnd = count($participationTypes) + 1;
        $organizationEnd = count($organizationTypes) + 1;
        $gateEnd = count($gates) + 1;
        $sessionEnd = count($gateSessions) + 1;
        $participationRange = "'Lists'!\$A\$2:\$A\$" . $participationEnd;
        $organizationRange = "'Lists'!\$B\$2:\$B\$" . $organizationEnd;
        $genderRange = "'Lists'!\$C\$2:\$C\$4";
        $gateRange = "'Lists'!\$D\$2:\$D\$" . $gateEnd;
        $sessionRange = "'Lists'!\$E\$2:\$E\$" . $sessionEnd;

        $maxRows = 1000;
        for ($row = 2; $row <= $maxRows; $row++) {
            $participationValidation = new DataValidation();
            $participationValidation->setType(DataValidation::TYPE_LIST);
            $participationValidation->setErrorStyle(DataValidation::STYLE_STOP);
            $participationValidation->setAllowBlank(true);
            $participationValidation->setShowDropDown(true);
            $participationValidation->setFormula1($participationRange);
            $templateSheet->setDataValidation($participationCol . $row, $participationValidation);

            $genderValidation = new DataValidation();
            $genderValidation->setType(DataValidation::TYPE_LIST);
            $genderValidation->setErrorStyle(DataValidation::STYLE_STOP);
            $genderValidation->setAllowBlank(true);
            $genderValidation->setShowDropDown(true);
            $genderValidation->setFormula1($genderRange);
            $templateSheet->setDataValidation($genderCol . $row, $genderValidation);

            $organizationValidation = new DataValidation();
            $organizationValidation->setType(DataValidation::TYPE_LIST);
            $organizationValidation->setErrorStyle(DataValidation::STYLE_STOP);
            $organizationValidation->setAllowBlank(true);
            $organizationValidation->setShowDropDown(true);
            $organizationValidation->setFormula1($organizationRange);
            $templateSheet->setDataValidation($organizationCol . $row, $organizationValidation);

            $gateValidation = new DataValidation();
            $gateValidation->setType(DataValidation::TYPE_LIST);
            $gateValidation->setErrorStyle(DataValidation::STYLE_STOP);
            $gateValidation->setAllowBlank(true);
            $gateValidation->setShowDropDown(true);
            $gateValidation->setFormula1($gateRange);
            $templateSheet->setDataValidation($gateCol . $row, $gateValidation);

            $sessionValidation = new DataValidation();
            $sessionValidation->setType(DataValidation::TYPE_LIST);
            $sessionValidation->setErrorStyle(DataValidation::STYLE_STOP);
            $sessionValidation->setAllowBlank(true);
            $sessionValidation->setShowDropDown(true);
            $sessionValidation->setFormula1($sessionRange);
            $templateSheet->setDataValidation($sessionCol . $row, $sessionValidation);
        }

        $writer = new Xlsx($spreadsheet);

        return response()->streamDownload(function () use ($writer) {
            $writer->save('php://output');
        }, $fileName, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    public function deskImport(Request $request)
    {
        $request->validate([
            'import_file' => ['required', 'file', 'mimes:csv,txt,xlsx'],
        ]);

        $extension = strtolower((string) $request->file('import_file')->getClientOriginalExtension());
        $isExcel = $extension === 'xlsx';

        if ($isExcel) {
            $request->validate([
                'default_participation_type' => ['nullable', 'string'],
                'default_gate_id' => ['nullable', 'exists:gates,id'],
                'default_gate_session_id' => ['nullable', 'exists:gate_sessions,id'],
            ]);
        } else {
            $request->validate([
                'default_participation_type' => ['required', 'string'],
                'default_gate_id' => ['required', 'exists:gates,id'],
                'default_gate_session_id' => ['required', 'exists:gate_sessions,id'],
            ]);
        }

        $sheets = Excel::toArray(new InvitationRawImport(), $request->file('import_file'));
        $rows = $sheets[0] ?? [];

        if (count($rows) < 2) {
            return back()->withErrors(['import_file' => 'The uploaded file is empty.']);
        }

        $headers = array_map(function ($value) {
            $value = trim((string) $value);
            $value = strtolower($value);
            $value = preg_replace('/\s+/', '_', $value);
            return $value;
        }, $rows[0]);

        $headerMap = array_flip($headers);
        $headerAlias = [
            'venue' => 'gate_id',
            'session' => 'gate_session_id',
            'accomp._no' => 'accomp_no',
            'accomp_no' => 'accomp_no',
        ];
        foreach ($headerAlias as $alias => $canonical) {
            if (array_key_exists($alias, $headerMap) && !array_key_exists($canonical, $headerMap)) {
                $headerMap[$canonical] = $headerMap[$alias];
            }
        }

        if (!$isExcel) {
            unset(
                $headerMap['participation_type'],
                $headerMap['gate_id'],
                $headerMap['gate_session_id']
            );
        }
        $requiredHeaders = ['first_name', 'last_name', 'email', 'mobile', 'organization', 'designation'];
        foreach ($requiredHeaders as $requiredHeader) {
            if (!array_key_exists($requiredHeader, $headerMap)) {
                return back()->withErrors(['import_file' => 'Missing required header: ' . $requiredHeader]);
            }
        }

        $gateIdIndex = $headerMap['gate_id'] ?? null;
        $gateSessionIndex = $headerMap['gate_session_id'] ?? null;

        $defaultParticipationType = strtolower(trim((string) $request->input('default_participation_type', '')));
        $defaultGateId = $request->input('default_gate_id');
        $defaultGateSessionId = $request->input('default_gate_session_id');

        $englishRule = "/^[A-Za-z0-9\\s\\.\\-\\'\\,\\&\\(\\)\\/]+$/";
        $mobileRule = "/^[0-9+\\-\\s]{4,20}$/";
        $genderOptions = ['male', 'female', 'other'];

        $errors = [];
        $validRows = [];
        $seenMobiles = [];
        $seenEmails = [];
        $mobilesInFile = [];
        $emailsInFile = [];

        $participationTypeRows = ParticipationType::orderBy('sort_order')->get(['name', 'slug']);
        if ($participationTypeRows->isEmpty()) {
            return back()->withErrors(['import_file' => 'Participation types are not configured.']);
        }

        $validParticipationTypes = $participationTypeRows
            ->pluck('slug')
            ->map(fn ($slug) => strtolower((string) $slug))
            ->flip()
            ->all();
        $participationNameMap = $participationTypeRows
            ->mapWithKeys(fn ($row) => [strtolower((string) $row['name']) => (string) $row['slug']])
            ->all();

        if (!$isExcel && $defaultParticipationType !== '' && !isset($validParticipationTypes[$defaultParticipationType])) {
            return back()->withErrors(['default_participation_type' => 'Default participation type is invalid.']);
        }

        if (!$isExcel && !empty($defaultGateId) && !empty($defaultGateSessionId)) {
            $session = GateSession::where('id', $defaultGateSessionId)
                ->where('gate_id', $defaultGateId)
                ->first();
            if (!$session) {
                return back()->withErrors(['default_gate_session_id' => 'Default session does not belong to the selected gate.']);
            }
        }

        $organizationTypeRows = OrganizationType::orderBy('sort_order')->get(['name', 'slug']);
        if ($organizationTypeRows->isEmpty()) {
            return back()->withErrors(['import_file' => 'Organization types are not configured.']);
        }

        $validOrganizationTypes = $organizationTypeRows
            ->pluck('slug')
            ->map(fn ($slug) => strtolower((string) $slug))
            ->flip()
            ->all();
        $organizationNameMap = $organizationTypeRows
            ->mapWithKeys(fn ($row) => [strtolower((string) $row['name']) => (string) $row['slug']])
            ->all();

        $gateNameMap = Gate::orderBy('name')
            ->get(['id', 'name'])
            ->mapWithKeys(fn ($gate) => [strtolower((string) $gate->name) => (int) $gate->id])
            ->all();
        $sessionNameMap = GateSession::orderBy('name')
            ->get(['id', 'name'])
            ->mapWithKeys(fn ($session) => [strtolower((string) $session->name) => (int) $session->id])
            ->all();

        foreach (array_slice($rows, 1) as $index => $row) {
            $rowNumber = $index + 2;
            $participationType = $defaultParticipationType;
            $participationTypeValue = '';
            if (isset($headerMap['participation_type'])) {
                $participationTypeValue = strtolower(trim((string) ($row[$headerMap['participation_type']] ?? '')));
            }
            $firstName = trim((string) ($row[$headerMap['first_name']] ?? ''));
            $lastName = trim((string) ($row[$headerMap['last_name']] ?? ''));
            $gender = strtolower(trim((string) ($row[$headerMap['gender']] ?? '')));
            $email = trim((string) ($row[$headerMap['email']] ?? ''));
            $mobile = trim((string) ($row[$headerMap['mobile']] ?? ''));
            $whatsappIndex = $headerMap['whatsapp_number'] ?? null;
            $whatsappNumber = $whatsappIndex !== null
                ? trim((string) ($row[$whatsappIndex] ?? ''))
                : '';
            $accompIndex = $headerMap['accomp_no'] ?? null;
            $accompNoRaw = $accompIndex !== null
                ? trim((string) ($row[$accompIndex] ?? ''))
                : '';
            $organization = trim((string) ($row[$headerMap['organization']] ?? ''));
            $organizationTypeRaw = strtolower(trim((string) ($row[$headerMap['organization_type']] ?? '')));
            $organizationType = $organizationTypeRaw;
            $designation = trim((string) ($row[$headerMap['designation']] ?? ''));
            $gateId = (string) $defaultGateId;
            $gateSessionId = (string) $defaultGateSessionId;
            $rowErrors = [];

            if ($gateIdIndex !== null) {
                $gateValue = trim((string) ($row[$gateIdIndex] ?? ''));
                if ($gateValue !== '') {
                    if (ctype_digit($gateValue)) {
                        $gateId = $gateValue;
                    } else {
                        $gateKey = strtolower($gateValue);
                        if (isset($gateNameMap[$gateKey])) {
                            $gateId = (string) $gateNameMap[$gateKey];
                        } else {
                            $rowErrors[] = 'Gate name is invalid.';
                        }
                    }
                }
            }

            if ($gateSessionIndex !== null) {
                $sessionValue = trim((string) ($row[$gateSessionIndex] ?? ''));
                if ($sessionValue !== '') {
                    if (ctype_digit($sessionValue)) {
                        $gateSessionId = $sessionValue;
                    } else {
                        $sessionKey = strtolower($sessionValue);
                        if (isset($sessionNameMap[$sessionKey])) {
                            $gateSessionId = (string) $sessionNameMap[$sessionKey];
                        } else {
                            $rowErrors[] = 'Gate session name is invalid.';
                        }
                    }
                }
            }

            if ($participationType === '' && $participationTypeValue === '' && $firstName === '' && $lastName === '' && $gender === '' && $email === '' && $mobile === '' && $whatsappNumber === '' && $accompNoRaw === '' && $organization === '' && $organizationTypeRaw === '' && $designation === '' && $gateId === '' && $gateSessionId === '') {
                continue;
            }

            if ($participationTypeValue !== '') {
                if (isset($validParticipationTypes[$participationTypeValue])) {
                    $participationType = $participationTypeValue;
                } elseif (isset($participationNameMap[$participationTypeValue])) {
                    $participationType = $participationNameMap[$participationTypeValue];
                } else {
                    $rowErrors[] = 'Participation type is invalid.';
                }
            }

            if ($participationType === '' || !isset($validParticipationTypes[$participationType])) {
                $rowErrors[] = 'Participation type is invalid.';
            }

            if ($firstName === '' || !preg_match($englishRule, $firstName)) {
                $rowErrors[] = 'First name is required and must contain valid characters.';
            }

            if ($lastName !== '' && !preg_match($englishRule, $lastName)) {
                $rowErrors[] = 'Last name must contain valid characters.';
            }

            if ($gender !== '' && !in_array($gender, $genderOptions, true)) {
                $rowErrors[] = 'Gender must be male, female, or other.';
            }

            if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $rowErrors[] = 'Email must be a valid email address.';
            }

            if ($mobile === '' || !preg_match($mobileRule, $mobile)) {
                $rowErrors[] = 'Mobile must contain only digits, spaces, + or - and be 4-20 characters long.';
            }

            if ($whatsappNumber !== '' && !preg_match($mobileRule, $whatsappNumber)) {
                $rowErrors[] = 'WhatsApp number must contain only digits, spaces, + or - and be 4-20 characters long.';
            }

            if ($accompNoRaw !== '' && (!ctype_digit($accompNoRaw) || (int) $accompNoRaw < 0)) {
                $rowErrors[] = 'Accomp. No must be a non-negative integer.';
            }

            if ($organization === '' || !preg_match($englishRule, $organization)) {
                $rowErrors[] = 'Organization is required and must contain valid characters.';
            }

            if ($organizationTypeRaw !== '') {
                if (isset($validOrganizationTypes[$organizationTypeRaw])) {
                    $organizationType = $organizationTypeRaw;
                } elseif (isset($organizationNameMap[$organizationTypeRaw])) {
                    $organizationType = $organizationNameMap[$organizationTypeRaw];
                } else {
                    $organizationType = $organizationTypeRaw;
                }
            } else {
                $organizationType = '';
            }

            if ($designation === '' || !preg_match($englishRule, $designation)) {
                $rowErrors[] = 'Designation is required and must contain valid characters.';
            }

            if ($gateId !== '' && !ctype_digit($gateId)) {
                $rowErrors[] = 'Gate ID must be numeric.';
            }

            if ($gateSessionId !== '' && !ctype_digit($gateSessionId)) {
                $rowErrors[] = 'Gate session ID must be numeric.';
            }

            if ($mobile !== '') {
                $mobileKey = strtolower($mobile);
                if (isset($seenMobiles[$mobileKey])) {
                    $rowErrors[] = 'Duplicate mobile in file.';
                } else {
                    $seenMobiles[$mobileKey] = true;
                    $mobilesInFile[] = $mobile;
                }
            }

            if ($gateId === '' && $gateSessionId !== '') {
                $session = GateSession::find($gateSessionId);
                if ($session) {
                    $gateId = (string) $session->gate_id;
                } else {
                    $rowErrors[] = 'Gate session ID not found.';
                }
            }

            if ($gateId !== '' && $gateSessionId !== '') {
                $session = GateSession::where('id', $gateSessionId)->where('gate_id', $gateId)->first();
                if (!$session) {
                    $rowErrors[] = 'Gate session does not belong to the selected gate.';
                }
            } elseif ($gateId !== '' && !Gate::where('id', $gateId)->exists()) {
                $rowErrors[] = 'Gate ID not found.';
            }

            if ($rowErrors) {
                $errors[] = [
                    'row' => $rowNumber,
                    'participation_type' => $participationType,
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'gender' => $gender,
                    'email' => $email,
                    'mobile' => $mobile,
                    'whatsapp_number' => $whatsappNumber,
                    'accomp_no' => $accompNoRaw,
                    'organization' => $organization,
                    'organization_type' => $organizationType,
                    'designation' => $designation,
                    'gate_id' => $gateId,
                    'gate_session_id' => $gateSessionId,
                    'error' => implode(' ', $rowErrors),
                ];
                continue;
            }

            $validRows[] = [
                'row' => $rowNumber,
                'participation_type' => $participationType,
                'first_name' => $firstName,
                'last_name' => $lastName,
                'gender' => $gender,
                'email' => $email,
                'mobile' => $mobile,
                'whatsapp_number' => $whatsappNumber !== '' ? $whatsappNumber : null,
                'accomp_no' => $accompNoRaw,
                'organization' => $organization,
                'organization_type' => $organizationType,
                'designation' => $designation,
                'gate_id' => $gateId !== '' ? (int) $gateId : null,
                'gate_session_id' => $gateSessionId !== '' ? (int) $gateSessionId : null,
            ];
        }

        $existingMobiles = [];
        if ($mobilesInFile) {
            $existingMobiles = User::whereIn('mobile', $mobilesInFile)
                ->pluck('mobile')
                ->map(fn ($value) => strtolower($value))
                ->flip()
                ->all();
        }

        $createdCount = 0;
        $createdBy = $request->user()->id;

        foreach ($validRows as $row) {
            $mobileKey = strtolower($row['mobile']);
            $emailKey = strtolower($row['email']);

            if (isset($existingMobiles[$mobileKey])) {
                $errors[] = [
                    'row' => $row['row'],
                    'participation_type' => $row['participation_type'],
                    'first_name' => $row['first_name'],
                    'last_name' => $row['last_name'],
                    'gender' => $row['gender'],
                    'email' => $row['email'],
                    'mobile' => $row['mobile'],
                    'whatsapp_number' => $row['whatsapp_number'] ?? null,
                    'accomp_no' => $row['accomp_no'] !== '' ? (int) $row['accomp_no'] : null,
                    'organization' => $row['organization'],
                    'organization_type' => $row['organization_type'],
                    'designation' => $row['designation'],
                    'gate_id' => $row['gate_id'],
                    'gate_session_id' => $row['gate_session_id'],
                    'error' => 'Mobile already exists.',
                ];
                continue;
            }

            if ($row['gate_session_id']) {
                $session = GateSession::find($row['gate_session_id']);
                if ($session && !empty($session->registration_limit)) {
                    $count = Registration::where('gate_session_id', $session->id)->count();
                    if ($count >= (int) $session->registration_limit) {
                        $errors[] = [
                            'row' => $row['row'],
                            'participation_type' => $row['participation_type'],
                            'first_name' => $row['first_name'],
                            'last_name' => $row['last_name'],
                            'gender' => $row['gender'],
                            'email' => $row['email'],
                            'mobile' => $row['mobile'],
                            'whatsapp_number' => $row['whatsapp_number'] ?? null,
                            'accomp_no' => $row['accomp_no'] !== '' ? (int) $row['accomp_no'] : null,
                            'organization' => $row['organization'],
                            'organization_type' => $row['organization_type'],
                            'designation' => $row['designation'],
                            'gate_id' => $row['gate_id'],
                            'gate_session_id' => $row['gate_session_id'],
                            'error' => 'Registration limit reached for the selected session.',
                        ];
                        continue;
                    }
                }
            }

            $payload = [
                'participation_type' => $row['participation_type'],
                'first_name' => $row['first_name'],
                'last_name' => $row['last_name'],
                'gender' => $row['gender'],
                'date_of_birth' => null,
                'email' => $row['email'],
                'mobile' => $row['mobile'],
                'whatsapp_number' => $row['whatsapp_number'] ?? null,
                'accomp_no' => $row['accomp_no'] !== '' ? (int) $row['accomp_no'] : null,
                'state' => null,
                'city' => null,
                'pincode' => null,
                'organization' => $row['organization'],
                'organization_type' => $row['organization_type'] !== '' ? $row['organization_type'] : null,
                'designation' => $row['designation'],
                'gate_id' => $row['gate_id'],
                'gate_session_id' => $row['gate_session_id'],
                'password' => 'Event@1234',
            ];

            $registration = $this->createDirectRegistration($payload, 'manual', $createdBy);
            // Auto-generate ID card, send WhatsApp and email where possible; failures are logged and skipped
            $idcardController = app(\App\Http\Controllers\IdCardController::class);
            $idCardGenerated = false;
            try {
                $filePath = $idcardController->generateAndSave($request, $registration);
                $idCardGenerated = !empty($filePath);
                if (!$idCardGenerated) {
                    Log::warning('ID card generation returned empty result for imported registration', [
                        'registration_id' => $registration->id ?? null,
                    ]);
                }
            } catch (\Throwable $e) {
                Log::warning('ID card generation failed for imported registration', [
                    'registration_id' => $registration->id ?? null,
                    'error' => $e->getMessage(),
                ]);
            }

            if ($idCardGenerated) {
                try {
                    $whatsAppResponse = $idcardController->sendWhatsApp($request, $registration);
                    if (method_exists($whatsAppResponse, 'getStatusCode') && $whatsAppResponse->getStatusCode() >= 400) {
                        Log::warning('WhatsApp send failed for imported registration', [
                            'registration_id' => $registration->id,
                            'mobile' => $registration->mobile,
                            'status' => $whatsAppResponse->getStatusCode(),
                        ]);
                    }
                } catch (\Throwable $we) {
                    Log::warning('WhatsApp send failed for imported registration', [
                        'registration_id' => $registration->id,
                        'mobile' => $registration->mobile,
                        'error' => $we->getMessage(),
                    ]);
                }
            }

            try {
                if ($registration->email) {
                    Mail::to($registration->email)->send(new \App\Mail\RegistrationCreatedMailable($registration));
                }
            } catch (\Throwable $me) {
                Log::warning('Email send failed for imported registration', [
                    'registration_id' => $registration->id,
                    'email' => $registration->email,
                    'error' => $me->getMessage(),
                ]);
            }
            $createdCount++;
        }

        $reportUrl = null;
        if ($errors) {
            $dir = public_path('imports');
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $fileName = 'registration-desk-import-errors-' . now()->format('Ymd-His') . ($isExcel ? '.xlsx' : '.csv');
            $filePath = $dir . '/' . $fileName;
            $errorHeaders = $isExcel
                ? [
                    'row',
                    'participation_type',
                    'first_name',
                    'last_name',
                    'gender',
                    'email',
                    'mobile',
                    'whatsapp_number',
                    'accomp_no',
                    'organization',
                    'organization_type',
                    'designation',
                    'venue',
                    'session',
                    'error',
                ]
                : [
                    'row',
                    'first_name',
                    'last_name',
                    'gender',
                    'email',
                    'mobile',
                    'whatsapp_number',
                    'accomp_no',
                    'organization',
                    'organization_type',
                    'designation',
                    'error',
                ];

            $gateNameMap = Gate::pluck('name', 'id')->mapWithKeys(fn ($name, $id) => [(string) $id => $name])->all();
            $sessionNameMap = GateSession::pluck('name', 'id')->mapWithKeys(fn ($name, $id) => [(string) $id => $name])->all();
            $rowsForExport = [];
            foreach ($errors as $errorRow) {
                $gateValue = (string) ($errorRow['gate_id'] ?? '');
                $sessionValue = (string) ($errorRow['gate_session_id'] ?? '');
                $gateDisplay = $gateNameMap[$gateValue] ?? ($errorRow['gate_id'] ?? '');
                $sessionDisplay = $sessionNameMap[$sessionValue] ?? ($errorRow['gate_session_id'] ?? '');
                $rowData = [
                    $errorRow['row'] ?? '',
                    $errorRow['first_name'] ?? '',
                    $errorRow['last_name'] ?? '',
                    $errorRow['gender'] ?? '',
                    $errorRow['email'] ?? '',
                    $errorRow['mobile'] ?? '',
                    $errorRow['whatsapp_number'] ?? '',
                    $errorRow['accomp_no'] ?? '',
                    $errorRow['organization'] ?? '',
                    $errorRow['organization_type'] ?? '',
                    $errorRow['designation'] ?? '',
                ];

                if ($isExcel) {
                    array_splice($rowData, 1, 0, [$errorRow['participation_type'] ?? '']);
                    $rowData[] = $gateDisplay;
                    $rowData[] = $sessionDisplay;
                }

                $rowData[] = $errorRow['error'] ?? '';
                $rowsForExport[] = $rowData;
            }

            if ($isExcel) {
                $spreadsheet = new Spreadsheet();
                $sheet = $spreadsheet->getActiveSheet();
                $sheet->setTitle('Errors');
                $sheet->fromArray($errorHeaders, null, 'A1');
                if ($rowsForExport) {
                    $sheet->fromArray($rowsForExport, null, 'A2');
                }
                $writer = new Xlsx($spreadsheet);
                $writer->save($filePath);
            } else {
                $handle = fopen($filePath, 'w');
                fputcsv($handle, $errorHeaders);
                foreach ($rowsForExport as $rowData) {
                    fputcsv($handle, $rowData);
                }
                fclose($handle);
            }

            $reportUrl = asset('imports/' . $fileName);
        }

        RegistrationDeskImportLog::create([
            'imported_by' => $createdBy,
            'original_file_name' => $request->file('import_file')->getClientOriginalName(),
            'total_rows' => count($validRows) + count($errors),
            'created_count' => $createdCount,
            'skipped_count' => count($errors),
            'error_report_url' => $reportUrl,
        ]);

        return redirect()
            ->route('registration.desk.index')
            ->with('import_summary', [
                'created' => $createdCount,
                'skipped' => count($errors),
                'report_url' => $reportUrl,
            ]);
    }

    public function deskUpdate(Request $request, Registration $registration)
    {
        $this->ensureDeskRegistrationOwner($request, $registration);

        $validated = $this->validateDeskRegistration($request);

        if (empty($validated['gate_id'])) {
            $validated['gate_session_id'] = null;
        } elseif (!empty($validated['gate_session_id'])) {
            $session = GateSession::where('id', $validated['gate_session_id'])
                ->where('gate_id', $validated['gate_id'])
                ->first();
            if (!$session) {
                return back()
                    ->withInput()
                    ->withErrors(['gate_session_id' => 'The selected session does not belong to the selected gate.']);
            }
        }

        if (User::where('mobile', $validated['mobile'])->where('id', '!=', $registration->user_id)->exists()) {
            return back()
                ->withInput()
                ->withErrors(['mobile' => 'An attendee is already registered with this mobile number.']);
        }

        if ($response = $this->ensureSessionRegistrationLimit($validated['gate_session_id'] ?? null, $registration->id)) {
            return $response;
        }

        $fullName = trim($validated['first_name'] . ' ' . $validated['last_name']);

        DB::transaction(function () use ($registration, $validated, $fullName) {
            if ($registration->user) {
                $registration->user->update([
                    'name' => $fullName,
                    'email' => $validated['email'],
                    'mobile' => $validated['mobile'],
                ]);
            }

            $registration->update([
                'participation_type' => $validated['participation_type'],
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'gender' => $validated['gender'],
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'full_name' => $fullName,
                'email' => $validated['email'],
                'mobile' => $validated['mobile'],
                'whatsapp_number' => $validated['whatsapp_number'] ?? null,
                'accomp_no' => $validated['accomp_no'] ?? null,
                'organization' => $validated['organization'] ?? null,
                'organization_type' => $validated['organization_type'],
                'designation' => $validated['designation'] ?? null,
                'city' => $validated['city'] ?? null,
                'state' => $validated['state'],
                'pincode' => $validated['pincode'] ?? null,
                'gate_id' => $validated['gate_id'] ?? null,
                'gate_session_id' => $validated['gate_session_id'] ?? null,
                'qr_payload' => $this->buildQrPayload($validated['mobile']),
            ]);
        });

        return redirect()
            ->route('registration.desk.index')
            ->with('status', 'Registration updated.');
    }

    public function deskDelete(Request $request, Registration $registration)
    {
        $this->ensureDeskRegistrationOwner($request, $registration);

        // Check if registration has checked_in_at
        if ($registration->checked_in_at) {
            return back()
                ->withErrors(['delete' => 'Cannot delete a registration that has been checked in.']);
        }

        // Check if there are any gate scans for this registration
        if (GateScan::where('registration_id', $registration->id)->exists()) {
            return back()
                ->withErrors(['delete' => 'Cannot delete a registration that has gate scan records.']);
        }

        DB::transaction(function () use ($registration) {
            // Delete the user if it only has this registration
            if ($registration->user && $registration->user->registrations()->count() === 1) {
                $registration->user->delete();
            }

            $registration->delete();
        });

        return redirect()
            ->route('registration.desk.index')
            ->with('status', 'Registration deleted successfully.');
    }

    protected function validateInvitationRegistration(Request $request): array
    {
        // Only allow English (basic Latin) characters and limited punctuation in textual fields.
        $englishRule = 'regex:/^[A-Za-z0-9\s\.\-\'\,\&\(\)\/]+$/';
        $participationOptions = ParticipationType::pluck('slug')->toArray() ?: ['delegate', 'speaker', 'official', 'partner', 'sponsor'];
        $organizationTypes = OrganizationType::pluck('slug')->toArray() ?: ['government', 'psu', 'industry', 'startup', 'academia', 'other'];

        return $request->validate([
            'participation_type' => ['required', 'in:' . implode(',', $participationOptions)],
            'first_name' => ['required', 'string', 'max:255', $englishRule],
            'last_name' => ['nullable', 'string', 'max:255', $englishRule],
            'gender' => ['required', 'in:male,female,other'],
            'date_of_birth' => ['required', 'date'],
            'email' => ['nullable', 'email', 'max:255'],
            'mobile' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{4,20}$/'],
            'whatsapp_number' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]{4,20}$/'],
            'accomp_no' => ['nullable', 'integer', 'min:0', 'max:99'],
            'state' => ['required', 'string', 'max:255', $englishRule],
            'city' => ['required', 'string', 'max:255', $englishRule],
            'pincode' => ['required', 'string', 'max:20', 'regex:/^[0-9]{4,10}$/'],
            'organization' => ['required', 'string', 'max:255', $englishRule],
            'organization_type' => ['required', 'in:' . implode(',', $organizationTypes)],
            'designation' => ['required', 'string', 'max:255', $englishRule],
            'attending_type' => ['required', 'in:self,delegate'],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
        ], [
            'mobile.regex' => 'Mobile must contain only digits, spaces, + or - and be 4-20 characters long.',
            'whatsapp_number.regex' => 'WhatsApp number must contain only digits, spaces, + or - and be 4-20 characters long.',
            'accomp_no.integer' => 'Accomp. No must be a non-negative integer.',
            'accomp_no.min' => 'Accomp. No must be a non-negative integer.',
            'first_name.regex' => 'First name may only contain English letters, numbers and basic punctuation (. , - " \' & ( ) /).',
            'last_name.regex' => 'Last name may only contain English letters, numbers and basic punctuation (. , - " \' & ( ) /).',
            'organization.regex' => 'Organization may only contain English letters, numbers and basic punctuation (. , - \" \' & ( ) /).',
            'organization_type.in' => 'Select a valid organization type.',
            'designation.regex' => 'Designation may only contain English letters, numbers and basic punctuation (. , - \" \' & ( ) /).',
            'city.regex' => 'City may only contain English letters, numbers and basic punctuation (. , - \" \' & ( ) /).',
            'pincode.regex' => 'Pincode must be 4-10 digits.',
        ]);
    }

    protected function validateDirectRegistration(Request $request): array
    {
        $englishRule = 'regex:/^[A-Za-z0-9\s\.\-\'\,\&\(\)\/]+$/';
        $participationOptions = ParticipationType::pluck('slug')->toArray() ?: ['delegate', 'speaker', 'official', 'partner', 'sponsor'];
        $organizationTypes = OrganizationType::pluck('slug')->toArray() ?: ['government', 'psu', 'industry', 'startup', 'academia', 'other'];

        return $request->validate([
            'registration_key' => ['required', 'string', 'max:50'],
            'participation_type' => ['required', 'in:' . implode(',', $participationOptions)],
            'first_name' => ['required', 'string', 'max:255', $englishRule],
            'last_name' => ['nullable', 'string', 'max:255', $englishRule],
            'gender' => ['required', 'in:male,female,other'],
            'email' => ['nullable', 'email', 'max:255'],
            'mobile' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{4,20}$/'],
            'whatsapp_number' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]{4,20}$/'],
            'accomp_no' => ['nullable', 'integer', 'min:0', 'max:99'],
            'state' => ['required', 'string', 'max:255', $englishRule],
            'organization' => ['required', 'string', 'max:255', $englishRule],
            'organization_type' => ['required', 'in:' . implode(',', $organizationTypes)],
            'designation' => ['required', 'string', 'max:255', $englishRule],
            'password' => ['required', 'confirmed', Password::min(8)->mixedCase()->numbers()->symbols()],
        ], [
            'mobile.regex' => 'Mobile must contain only digits, spaces, + or - and be 4-20 characters long.',
            'whatsapp_number.regex' => 'WhatsApp number must contain only digits, spaces, + or - and be 4-20 characters long.',
            'accomp_no.integer' => 'Accomp. No must be a non-negative integer.',
            'accomp_no.min' => 'Accomp. No must be a non-negative integer.',
            'first_name.regex' => 'First name may only contain English letters, numbers and basic punctuation (. , - " \' & ( ) /).',
            'last_name.regex' => 'Last name may only contain English letters, numbers and basic punctuation (. , - " \' & ( ) /).',
            'organization.regex' => 'Organization may only contain English letters, numbers and basic punctuation (. , - \" \' & ( ) /).',
            'organization_type.in' => 'Select a valid organization type.',
            'designation.regex' => 'Designation may only contain English letters, numbers and basic punctuation (. , - \" \' & ( ) /).',
            'state.regex' => 'State may only contain English letters, numbers and basic punctuation (. , - \" \' & ( ) /).',
        ]);
    }

    protected function validateDeskRegistration(Request $request): array
    {
        $englishRule = 'regex:/^[A-Za-z0-9\s\.\-\'\,\&\(\)\/]+$/';
        $participationOptions = ParticipationType::pluck('slug')->toArray() ?: ['delegate', 'speaker', 'official', 'partner', 'sponsor'];
        $organizationTypes = OrganizationType::pluck('slug')->toArray() ?: ['government', 'psu', 'industry', 'startup', 'academia', 'other'];

        return $request->validate([
            'participation_type' => ['required', 'in:' . implode(',', $participationOptions)],
            'first_name' => ['required', 'string', 'max:255', $englishRule],
            'last_name' => ['nullable', 'string', 'max:255', $englishRule],
            'gender' => ['nullable', 'in:male,female,other'],
            'date_of_birth' => ['nullable', 'date'],
            'email' => ['nullable', 'email', 'max:255'],
            'mobile' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s]{4,20}$/'],
            'whatsapp_number' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]{4,20}$/'],
            'accomp_no' => ['nullable', 'integer', 'min:0', 'max:99'],
            'state' => ['nullable', 'string', 'max:255', $englishRule],
            'city' => ['nullable', 'string', 'max:255', $englishRule],
            'pincode' => ['nullable', 'string', 'max:20', 'regex:/^[0-9]{4,10}$/'],
            'organization' => ['nullable', 'string', 'max:255', $englishRule],
            'organization_type' => ['nullable', 'in:' . implode(',', $organizationTypes)],
            'designation' => ['nullable', 'string', 'max:255', $englishRule],
            'gate_id' => ['nullable', 'exists:gates,id'],
            'gate_session_id' => ['nullable', 'exists:gate_sessions,id'],
        ], [
            'mobile.regex' => 'Mobile must contain only digits, spaces, + or - and be 4-20 characters long.',
            'whatsapp_number.regex' => 'WhatsApp number must contain only digits, spaces, + or - and be 4-20 characters long.',
            'accomp_no.integer' => 'Accomp. No must be a non-negative integer.',
            'accomp_no.min' => 'Accomp. No must be a non-negative integer.',
            'first_name.regex' => 'First name may only contain English letters, numbers and basic punctuation (. , - " \' & ( ) /).',
            'last_name.regex' => 'Last name may only contain English letters, numbers and basic punctuation (. , - " \' & ( ) /).',
            'organization.regex' => 'Organization may only contain English letters, numbers and basic punctuation (. , - \" \' & ( ) /).',
            'organization_type.in' => 'Select a valid organization type.',
            'designation.regex' => 'Designation may only contain English letters, numbers and basic punctuation (. , - \" \' & ( ) /).',
            'city.regex' => 'City may only contain English letters, numbers and basic punctuation (. , - \" \' & ( ) /).',
            'state.regex' => 'State may only contain English letters, numbers and basic punctuation (. , - \" \' & ( ) /).',
            'pincode.regex' => 'Pincode must be 4-10 digits.',
        ]);
    }

    protected function createInvitationRegistration(Invitation $invitation, array $validated, string $registrationType, ?int $createdByUserId = null): Registration
    {
        return DB::transaction(function () use ($invitation, $validated, $registrationType, $createdByUserId) {
            $fullName = trim($validated['first_name'] . ' ' . $validated['last_name']);

            $user = User::updateOrCreate(
                ['mobile' => $validated['mobile']],
                [
                    'name' => $fullName,
                    'email' => $validated['email'] ?: ($invitation->email ?: null),
                    'password' => Hash::make($validated['password']),
                    'user_type' => 'attendee',
                ]
            );

            $registration = Registration::create([
                'invitation_id' => $invitation->id,
                'category_id' => $invitation->category_id ?? null,
                'registration_type' => $registrationType,
                'approval_status' => 'approved',
                'approved_at' => now(),
                'approved_by' => $createdByUserId,
                'created_by' => $createdByUserId,
                'user_id' => $user->id,
                'attending_type' => $validated['attending_type'] ?? 'self',
                'participation_type' => $validated['participation_type'],
                'invited_name' => $invitation->invitee_name,
                'invited_mobile' => $invitation->mobile,
                'invited_email' => $invitation->email,
                'registration_code' => $this->buildRegistrationCode($validated['participation_type'] ?? null),
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'gender' => $validated['gender'],
                'date_of_birth' => $validated['date_of_birth'],
                'full_name' => $fullName,
                'email' => $validated['email'] ?: ($invitation->email ?: null),
                'mobile' => $validated['mobile'],
                'whatsapp_number' => $validated['whatsapp_number'] ?? null,
                'accomp_no' => $validated['accomp_no'] ?? null,
                'organization' => $validated['organization'] ?? null,
                'organization_type' => $validated['organization_type'],
                'designation' => $validated['designation'] ?? null,
                'city' => $validated['city'] ?? null,
                'state' => $validated['state'],
                'pincode' => $validated['pincode'],
                'qr_payload' => $this->buildQrPayload($validated['mobile']),
            ]);

            $invitation->update([
                'status' => 'registered',
                'accepted_at' => now(),
            ]);

            return $registration;
        });
    }

    protected function createDirectRegistration(array $validated, string $registrationType, ?int $createdByUserId = null): Registration
    {
        return DB::transaction(function () use ($validated, $registrationType, $createdByUserId) {
            $fullName = trim($validated['first_name'] . ' ' . $validated['last_name']);

            $user = User::updateOrCreate(
                ['mobile' => $validated['mobile']],
                [
                    'name' => $fullName,
                    'email' => $validated['email'] ?: null,
                    'password' => Hash::make($validated['password']),
                    'user_type' => 'attendee',
                ]
            );

            $approvalStatus = $registrationType === 'self' ? 'pending' : 'approved';
            $approvedAt = $approvalStatus === 'approved' ? now() : null;
            $approvedBy = $approvalStatus === 'approved' ? $createdByUserId : null;

            return Registration::create([
                'invitation_id' => null,
                'category_id' => null,
                'registration_type' => $registrationType,
                'approval_status' => $approvalStatus,
                'approved_at' => $approvedAt,
                'approved_by' => $approvedBy,
                'created_by' => $createdByUserId,
                'user_id' => $user->id,
                'attending_type' => 'self',
                'participation_type' => $validated['participation_type'],
                'invited_name' => null,
                'invited_mobile' => null,
                'invited_email' => null,
                'registration_code' => $this->buildRegistrationCode($validated['participation_type'] ?? null),
                'first_name' => $validated['first_name'],
                'last_name' => $validated['last_name'],
                'gender' => $validated['gender'],
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'full_name' => $fullName,
                'email' => $validated['email'] ?: null,
                'mobile' => $validated['mobile'],
                'whatsapp_number' => $validated['whatsapp_number'] ?? null,
                'accomp_no' => $validated['accomp_no'] ?? null,
                'organization' => $validated['organization'] ?? null,
                'organization_type' => $validated['organization_type'],
                'designation' => $validated['designation'] ?? null,
                'city' => $validated['city'] ?? null,
                'state' => $validated['state'],
                'pincode' => $validated['pincode'] ?? null,
                'gate_id' => $validated['gate_id'] ?? null,
                'gate_session_id' => $validated['gate_session_id'] ?? null,
                'qr_payload' => $this->buildQrPayload($validated['mobile']),
            ]);
        });
    }
}
