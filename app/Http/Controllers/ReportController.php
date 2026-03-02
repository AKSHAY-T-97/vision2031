<?php

namespace App\Http\Controllers;

use App\Models\Gate;
use App\Models\GateSession;
use App\Models\OrganizationType;
use App\Models\PanelRole;
use App\Models\ParticipationType;
use App\Models\PrintTemplate;
use App\Models\PublicInterest;
use App\Models\Registration;
use App\Models\RegistrationInvitationWhatsAppLog;
use App\Models\RegistrationKey;
use App\Models\SessionDuration;
use App\Models\SlotAllottedOption;
use App\Models\SpeakerDetail;
use App\Models\TopicSelection;
use App\Models\TravelMode;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use App\Mail\PublicInterestApproved;
use App\Services\WhatsAppService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        // Stats for dashboard
        $stats = [
            'total' => Registration::count(),
            'checked_in' => Registration::whereNotNull('checked_in_at')->count(),
            'pending' => Registration::whereNull('checked_in_at')->count(),
        ];

        $categories = \App\Models\Category::orderBy('name')->get();
        $participationTypes = ParticipationType::orderBy('sort_order')->get();
        $organizationTypes = OrganizationType::orderBy('sort_order')->get();
        $templates = PrintTemplate::orderByDesc('is_default')->orderBy('name')->get();
        $gates = Gate::orderBy('name')->get();
        $defaultTemplate = $templates->firstWhere('is_default', true) ?? $templates->first();

        return view('reports.index', compact('stats', 'categories', 'participationTypes', 'organizationTypes', 'templates', 'defaultTemplate', 'gates'));
    }

    public function approvalsIndex()
    {
        $gates = Gate::orderBy('name')->get();

        return view('reports.approvals', compact('gates'));
    }

    public function approvedIndex()
    {
        $participationTypes = ParticipationType::orderBy('sort_order')->get();
        $gates = Gate::orderBy('name')->get();

        $statsQuery = Registration::query()->where('approval_status', 'approved');
        $stats = $this->buildApprovedStats($statsQuery);

        return view('reports.approved', compact('participationTypes', 'gates', 'stats'));
    }

    public function registrationKeysIndex()
    {
        $participationTypes = ParticipationType::orderBy('sort_order')->get();
        $gates = Gate::orderBy('name')->get();

        return view('reports.registration-keys', compact('participationTypes', 'gates'));
    }

    public function publicInterestIndex()
    {
        return view('reports.public-interest');
    }

    public function undeliveredIndex()
    {
        return view('reports.undelivered');
    }

    public function undeliveredStore(Request $request)
    {
        $validated = $request->validate([
            'numbers_csv' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
        ], [
            'numbers_csv.mimes' => 'Upload a CSV file.',
        ]);

        $file = $validated['numbers_csv'];
        $handle = fopen($file->getRealPath(), 'r');
        if ($handle === false) {
            return back()->withErrors(['numbers_csv' => 'Unable to read the uploaded file.']);
        }

        $whatsAppService = app(WhatsAppService::class);
        $numberMeta = [];
        $rowIndex = 0;
        $headerMap = null;
        while (($row = fgetcsv($handle)) !== false) {
            $rowIndex++;
            if (!is_array($row)) {
                continue;
            }

            if ($headerMap === null) {
                $headerMap = $this->buildUndeliveredHeaderMap($row);
                continue;
            }

            $mobileIndex = $headerMap['mobile'] ?? null;
            $statusIndex = $headerMap['status'] ?? null;
            if ($mobileIndex === null || $statusIndex === null) {
                continue;
            }

            $statusRaw = trim((string) ($row[$statusIndex] ?? ''));
            if ($statusRaw === '' || !$this->isUndeliveredStatus($statusRaw)) {
                continue;
            }

            $mobileRaw = (string) ($row[$mobileIndex] ?? '');
            $normalized = $whatsAppService->normalizePhoneNumber($mobileRaw);
            if ($normalized === '') {
                continue;
            }

            if (!isset($numberMeta[$normalized])) {
                $numberMeta[$normalized] = [
                    'count' => 0,
                    'rows' => [],
                ];
            }
            $numberMeta[$normalized]['count']++;
            $numberMeta[$normalized]['rows'][] = $rowIndex;
        }
        fclose($handle);

        if (empty($numberMeta)) {
            return back()->withErrors(['numbers_csv' => 'No valid numbers found in the CSV.']);
        }

        $duplicateRows = [];
        $uniqueNumbers = [];
        foreach ($numberMeta as $number => $meta) {
            if ($meta['count'] > 1) {
                $duplicateRows[] = [
                    'number' => $number,
                    'reason' => 'duplicate_in_upload',
                    'count' => $meta['count'],
                    'registration_ids' => '',
                    'row_numbers' => implode('|', $meta['rows']),
                ];
                continue;
            }
            $uniqueNumbers[] = $number;
        }

        $matches = collect();
        $matchedNumbers = [];
        $duplicateDbNumbers = [];

        if (!empty($uniqueNumbers)) {
            $inputSet = array_fill_keys($uniqueNumbers, true);
            $duplicateNumbers = [];

            $whatsappGroups = $this->collectNormalizedMatches(
                $whatsAppService,
                'whatsapp_number',
                $this->buildTailList($uniqueNumbers),
                $inputSet
            );

            foreach ($whatsappGroups as $number => $registrations) {
                if (count($registrations) > 1) {
                    $duplicateDbNumbers[] = [
                        'number' => $number,
                        'reason' => 'duplicate_whatsapp_in_db',
                        'count' => count($registrations),
                        'registration_ids' => collect($registrations)->pluck('id')->implode('|'),
                        'row_numbers' => implode('|', $numberMeta[$number]['rows'] ?? []),
                    ];
                    $duplicateNumbers[] = $number;
                    continue;
                }
                $registration = $registrations[0];
                $matches->push($registration);
                $matchedNumbers[] = $number;
            }

            $remaining = array_values(array_diff($uniqueNumbers, $matchedNumbers, $duplicateNumbers));

            if (!empty($remaining)) {
                $mobileGroups = $this->collectNormalizedMatches(
                    $whatsAppService,
                    'mobile',
                    $this->buildTailList($remaining),
                    $inputSet
                );

                foreach ($mobileGroups as $number => $registrations) {
                    if (count($registrations) > 1) {
                        $duplicateDbNumbers[] = [
                            'number' => $number,
                            'reason' => 'duplicate_mobile_in_db',
                            'count' => count($registrations),
                            'registration_ids' => collect($registrations)->pluck('id')->implode('|'),
                            'row_numbers' => implode('|', $numberMeta[$number]['rows'] ?? []),
                        ];
                        $duplicateNumbers[] = $number;
                        continue;
                    }
                    if (in_array($number, $matchedNumbers, true)) {
                        continue;
                    }
                    $matches->push($registrations[0]);
                    $matchedNumbers[] = $number;
                }
            }
        }

        $duplicateRows = array_merge($duplicateRows, $duplicateDbNumbers);

        $notFoundCount = max(0, count($uniqueNumbers) - count($matchedNumbers) - count($duplicateDbNumbers));

        $reportRows = $matches->unique('id')->values()->map(function ($registration) {
            $gateName = $registration->gate?->name ?? '';
            $sessionName = $registration->gateSession?->name ?? '';
            return [
                'registration_code' => $registration->registration_code ?? '',
                'full_name' => $registration->full_name ?? '',
                'mobile' => $registration->mobile ?? '',
                'whatsapp_number' => $registration->whatsapp_number ?? '',
                'email' => $registration->email ?? '',
                'gate' => $gateName,
                'gate_session' => $sessionName,
                'participation_type' => $registration->participation_type ?? '',
                'organization' => $registration->organization ?? '',
                'id_num' => $registration->id ?? '',
                'id' => $registration->id ?? '',
            ];
        })->all();

        usort($reportRows, function ($a, $b) {
            $sessionA = $a['gate_session'] ?? '';
            $sessionB = $b['gate_session'] ?? '';
            if ($sessionA === $sessionB) {
                return ($a['registration_code'] ?? '') <=> ($b['registration_code'] ?? '');
            }
            return $sessionA <=> $sessionB;
        });

        $timestamp = now()->format('Ymd_His');
        $reportsDir = 'reports';

        $reportFile = $reportsDir . '/undelivered-report-' . $timestamp . '.csv';
        $reportCsv = $this->buildCsvContent($reportRows, [
            'Registration Code',
            'Full Name',
            'Mobile',
            'WhatsApp Number',
            'Email',
            'Gate',
            'Gate Session',
            'Participation Type',
            'Organization',
            'ID Num',
            'ID',
        ]);
        Storage::disk('public')->put($reportFile, $reportCsv);

        $duplicateUrl = null;
        if (!empty($duplicateRows)) {
            $duplicateFile = $reportsDir . '/undelivered-duplicates-' . $timestamp . '.csv';
            $duplicateCsv = $this->buildCsvContent($duplicateRows, [
                'Number',
                'Reason',
                'Count',
                'Registration IDs',
                'Row Numbers',
            ]);
            Storage::disk('public')->put($duplicateFile, $duplicateCsv);
            $duplicateUrl = asset('storage/' . $duplicateFile);
        }

        return redirect()
            ->route('reports.undelivered.index')
            ->with('undelivered_report_url', asset('storage/' . $reportFile))
            ->with('undelivered_duplicate_url', $duplicateUrl)
            ->with('undelivered_stats', [
                'total_numbers' => count($numberMeta),
                'unique_numbers' => count($uniqueNumbers),
                'matched' => count($reportRows),
                'duplicates' => count($duplicateRows),
                'not_found' => $notFoundCount,
            ]);
    }

    public function publicInterestShow(PublicInterest $publicInterest)
    {
        $participationTypes = ParticipationType::orderBy('sort_order')->get();
        $organizationTypes = OrganizationType::orderBy('sort_order')->get();

        return view('reports.public-interest-approve', compact('publicInterest', 'participationTypes', 'organizationTypes'));
    }

    public function publicInterestApprove(Request $request, PublicInterest $publicInterest)
    {
        $validated = $this->validatePublicInterestApproval($request);
        $plainPassword = Str::random(10);
        $validated['password'] = $plainPassword;

        // Validate that gate_session_id belongs to gate_id if both are provided
        if (!empty($validated['gate_session_id'])) {
            $session = GateSession::find($validated['gate_session_id']);
            if ($session) {
                $validated['gate_id'] = $session->gate_id;
            }
        }

        if (Registration::where('mobile', $validated['mobile'])->exists()) {
            return back()
                ->withInput()
                ->withErrors(['mobile' => 'An attendee is already registered with this mobile number.']);
        }

        if ($response = $this->ensureSessionRegistrationLimit($validated['gate_session_id'] ?? null)) {
            return $response;
        }

        $registration = $this->createPublicInterestRegistration($validated, $request->user()?->id);
        if ($registration->email) {
            Mail::to($registration->email)->send(new PublicInterestApproved($registration, $plainPassword));
        }

        return redirect()
            ->route('reports.public-interest.index')
            ->with('status', 'Public interest approved and registration created.');
    }

    private function normalizePhone(string $value): string
    {
        $normalized = preg_replace('/[^0-9]/', '', $value);
        if (!$normalized) {
            return '';
        }
        return $normalized;
    }

    private function normalizePhoneSql(string $column): string
    {
        $expr = $column;
        $expr = "REPLACE({$expr}, '+', '')";
        $expr = "REPLACE({$expr}, '-', '')";
        $expr = "REPLACE({$expr}, ' ', '')";
        $expr = "REPLACE({$expr}, '(', '')";
        $expr = "REPLACE({$expr}, ')', '')";
        return $expr;
    }

    private function buildTailList(array $normalizedNumbers): array
    {
        $tails = [];
        foreach ($normalizedNumbers as $number) {
            $digits = preg_replace('/\\D+/', '', (string) $number);
            if (strlen($digits) < 10) {
                continue;
            }
            $tails[] = substr($digits, -10);
        }
        return array_values(array_unique($tails));
    }

    private function collectNormalizedMatches(
        WhatsAppService $service,
        string $column,
        array $tails,
        array $inputSet
    ): array {
        if (empty($tails)) {
            return [];
        }

        $rawExpr = "RIGHT(" . $this->normalizePhoneSql($column) . ", 10)";
        $rows = Registration::with(['gate', 'gateSession'])
            ->select('registrations.*')
            ->whereNotNull($column)
            ->whereIn(DB::raw($rawExpr), $tails)
            ->get();

        $groups = [];
        foreach ($rows as $registration) {
            $rawValue = (string) ($registration->{$column} ?? '');
            $normalized = $service->normalizePhoneNumber($rawValue);
            if ($normalized === '' || !isset($inputSet[$normalized])) {
                continue;
            }
            if (!isset($groups[$normalized])) {
                $groups[$normalized] = [];
            }
            $groups[$normalized][] = $registration;
        }

        return $groups;
    }

    private function buildUndeliveredHeaderMap(array $row): array
    {
        $map = [];
        foreach ($row as $index => $value) {
            $label = strtolower(trim((string) $value));
            if ($label === 'mobile' || $label === 'phone' || $label === 'mobile number' || $label === 'mobile_no') {
                $map['mobile'] = $index;
            }
            if ($label === 'status' || $label === 'delivery status' || $label === 'delivery_status') {
                $map['status'] = $index;
            }
        }
        return $map;
    }

    private function isUndeliveredStatus(string $value): bool
    {
        $normalized = strtolower(trim($value));
        $normalized = preg_replace('/\s+/', '', $normalized);
        return $normalized === 'undelivered';
    }

    private function buildCsvContent(array $rows, array $headers): string
    {
        $handle = fopen('php://temp', 'w+');
        fputcsv($handle, $headers);
        foreach ($rows as $row) {
            fputcsv($handle, $row);
        }
        rewind($handle);
        $csv = stream_get_contents($handle);
        fclose($handle);

        return $csv ?: '';
    }

    public function registrationKeysStore(Request $request)
    {
        $participationOptions = ParticipationType::pluck('slug')->toArray() ?: ['delegate', 'speaker', 'official', 'partner', 'sponsor'];
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1', 'max:200'],
            'prefix' => ['nullable', 'string', 'max:10'],
            'participation_type' => ['required', 'in:' . implode(',', $participationOptions)],
        ]);

        $prefix = strtoupper(trim($validated['prefix'] ?? 'SR'));
        $quantity = (int) $validated['quantity'];
        $now = now();
        $createdBy = $request->user()?->id;
        $rows = [];
        $generated = [];

        for ($i = 0; $i < $quantity; $i++) {
            do {
                $code = $prefix . '-' . strtoupper(Str::random(8));
            } while (isset($generated[$code]) || RegistrationKey::where('code', $code)->exists());

            $generated[$code] = true;
            $rows[] = [
                'code' => $code,
                'participation_type' => $validated['participation_type'],
                'status' => 'active',
                'created_by' => $createdBy,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        }

        RegistrationKey::insert($rows);

        return back()->with('status', 'Registration keys generated successfully.');
    }

    public function registrationKeysDeactivate(Request $request, RegistrationKey $registrationKey)
    {
        if ($registrationKey->status === 'used') {
            return back()->with('status', 'Used keys cannot be deactivated.');
        }

        if ($registrationKey->status === 'inactive') {
            return back()->with('status', 'Key is already inactive.');
        }

        $registrationKey->update([
            'status' => 'inactive',
        ]);

        return back()->with('status', 'Registration key deactivated.');
    }

    public function registrationKeysDestroy(RegistrationKey $registrationKey)
    {
        if ($registrationKey->status === 'used') {
            return back()->with('status', 'Used keys cannot be deleted.');
        }

        $registrationKey->delete();

        return back()->with('status', 'Registration key deleted.');
    }

    /**
     * Data endpoint for registration keys status.
     */
    public function registrationKeysData(Request $request)
    {
        $columns = [
            'code',
            'participation_type',
            'status',
            'used_by_registration_id',
            'used_at',
            'created_by',
            'created_at',
            'actions',
        ];

        $draw = (int) $request->input('draw', 1);
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 25);

        $query = RegistrationKey::with(['createdBy', 'usedRegistration']);

        $search = $request->input('search.value');
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('code', 'like', "%{$search}%")
                    ->orWhere('participation_type', 'like', "%{$search}%")
                    ->orWhere('status', 'like', "%{$search}%")
                    ->orWhereHas('usedRegistration', function ($used) use ($search) {
                        $used->where('full_name', 'like', "%{$search}%")
                            ->orWhere('mobile', 'like', "%{$search}%")
                            ->orWhere('registration_code', 'like', "%{$search}%");
                    });
            });
        }

        $recordsTotal = RegistrationKey::count();
        $recordsFiltered = $query->count();

        $orderColIndex = $request->input('order.0.column');
        $orderDir = $request->input('order.0.dir', 'desc');
        $orderColumn = $columns[$orderColIndex] ?? 'created_at';

        $rows = $query->orderBy($orderColumn, $orderDir)
            ->skip($start)
            ->take($length)
            ->get();

        $participationTypeMap = ParticipationType::pluck('name', 'slug');

        $data = $rows->map(function ($key) use ($participationTypeMap) {
            if ($key->status === 'used') {
                $status = '<span class="badge text-bg-success">Used</span>';
            } elseif ($key->status === 'inactive') {
                $status = '<span class="badge text-bg-secondary">Inactive</span>';
            } else {
                $status = '<span class="badge text-bg-warning">Active</span>';
            }
            $participationType = $key->participation_type
                ? ($participationTypeMap[$key->participation_type] ?? $key->participation_type)
                : '-';
            $usedReg = $key->usedRegistration;
            $usedBy = $usedReg
                ? '<strong>' . e($usedReg->registration_code) . '</strong><br>' . e($usedReg->full_name)
                    . '<br><small class="text-muted">' . e($usedReg->mobile) . '</small>'
                : '<span class="text-muted">-</span>';
            $registeredAt = $usedReg?->created_at?->format('Y-m-d H:i') ?? '-';
            $createdBy = $key->createdBy?->name ?? '-';
            $actions = '';
            $actions = '';
            if ($key->status !== 'used' && $key->status !== 'inactive') {
                $actions .= '<form method="POST" action="' . e(route('reports.keys.deactivate', $key)) . '" class="mb-2">'
                    . '<input type="hidden" name="_token" value="' . csrf_token() . '">'
                    . '<input type="hidden" name="_method" value="PUT">'
                    . '<button type="submit" class="btn btn-sm btn-outline-danger w-100" onclick="return confirm(\'Deactivate this key?\')">Deactivate</button>'
                    . '</form>';
            }
            if ($key->status !== 'used') {
                $actions .= '<form method="POST" action="' . e(route('reports.keys.destroy', $key)) . '">'
                    . '<input type="hidden" name="_token" value="' . csrf_token() . '">'
                    . '<input type="hidden" name="_method" value="DELETE">'
                    . '<button type="submit" class="btn btn-sm btn-danger w-100" onclick="return confirm(\'Delete this key?\')">Delete</button>'
                    . '</form>';
            }

            return [
                'code' => '<strong>' . e($key->code) . '</strong>'
                    . '<button type="button" class="btn btn-sm btn-outline-secondary ms-2 js-copy-key" data-key="' . e($key->code) . '"'
                    . ' title="Copy key" aria-label="Copy key">'
                    . '<i class="bi bi-clipboard"></i>'
                    . '</button>',
                'participation_type' => e($participationType),
                'status' => $status,
                'used_by' => $usedBy,
                'registered_at' => $registeredAt,
                'created_by' => e($createdBy),
                'created_at' => $key->created_at?->format('Y-m-d H:i') ?? '',
                'actions' => $actions,
            ];
        });

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    public function registrationKeysExport()
    {
        $fileName = 'registration-keys-' . now()->format('Ymd_His') . '.csv';
        $participationTypeMap = ParticipationType::pluck('name', 'slug');

        $keys = RegistrationKey::with(['createdBy', 'usedRegistration'])
            ->orderByDesc('created_at')
            ->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        $callback = function () use ($keys, $participationTypeMap) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Key',
                'Participation Type',
                'Status',
                'Used Registration Code',
                'Used Name',
                'Used Mobile',
                'Registered At',
                'Created By',
                'Created At',
            ]);

            foreach ($keys as $key) {
                $usedReg = $key->usedRegistration;
                $participationType = $key->participation_type
                    ? ($participationTypeMap[$key->participation_type] ?? $key->participation_type)
                    : '';

                fputcsv($handle, [
                    $key->code,
                    $participationType,
                    $key->status,
                    $usedReg?->registration_code ?? '',
                    $usedReg?->full_name ?? '',
                    $usedReg?->mobile ?? '',
                    $usedReg?->created_at?->format('Y-m-d H:i') ?? '',
                    $key->createdBy?->name ?? '',
                    $key->created_at?->format('Y-m-d H:i') ?? '',
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Data endpoint for DataTables server-side processing.
     */
    public function data(Request $request)
    {
        $columns = [
            'registration_code',
            'participation_type',
            'full_name',
            'mobile',
            'email',
            'organization',
            'organization_type',
            'designation',
            'city',
            'checked_in_at',
            'created_at',
            'additional_info',
            'gate',
            'session',
            'actions',
        ];

        $draw = (int) $request->input('draw', 1);
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 25);

        $query = Registration::with(['invitation', 'category', 'createdBy', 'speakerDetail', 'gate', 'gateSession']);

        $this->applyReportFilters($query, $request);

        $recordsTotal = Registration::count();
        $recordsFiltered = $query->count();

        // Ordering
        $orderColIndex = $request->input('order.0.column');
        $orderDir = $request->input('order.0.dir', 'desc');
        $orderColumn = $columns[$orderColIndex] ?? 'created_at';

        $rows = $query->orderBy($orderColumn, $orderDir)
            ->skip($start)
            ->take($length)
            ->get();

        $participationTypeMap = ParticipationType::pluck('name', 'slug');
        $organizationTypeMap = OrganizationType::pluck('name', 'slug');

        $data = $rows->map(function ($r) use ($participationTypeMap, $organizationTypeMap) {
            $createdBy = $r->createdBy?->name;
            $registrationType = $r->registration_type ? str_replace('_', ' ', $r->registration_type) : null;
            $approvalStatus = $r->approval_status ?? 'approved';
            $approvalBadge = $approvalStatus === 'approved'
                ? '<span class="badge text-bg-success">Approved</span>'
                : '<span class="badge text-bg-warning">Pending approval</span>';
            $participationType = $r->participation_type ? ($participationTypeMap[$r->participation_type] ?? $r->participation_type) : null;
            $organizationType = $r->organization_type ? ($organizationTypeMap[$r->organization_type] ?? $r->organization_type) : null;
            $hasAdditionalInfo = $r->participation_type === 'speaker' && $r->speakerDetail;
            $actionButtons = '<a class="btn btn-sm btn-outline-secondary w-100 me-1 mb-2" href="' . e(route('reports.registrations.edit', $r)) . '">Edit details</a>';
            if ($approvalStatus === 'approved') {
                $printUrl = route('reports.registrations.print', $r);
                $actionButtons .= '<a class="btn btn-sm btn-outline-primary w-100 me-1 mb-2 print-link" data-print-base="'
                    . e($printUrl) . '" target="_blank" href="' . e($printUrl) . '">Print ID</a>';
            } else {
                $actionButtons .= '<button class="btn btn-sm btn-outline-secondary w-100 me-1 mb-2" disabled>Print ID</button>';
            }

            if ($r->participation_type === 'speaker') {
                $actionButtons .= '<a class="btn btn-sm btn-outline-primary w-100" href="' . e(route('reports.speaker-details.edit', $r)) . '">Additional info</a>';
            }
            if ($r->registration_type === 'self' && $approvalStatus !== 'approved') {
                $actionButtons .= '<form method="POST" action="' . e(route('reports.registrations.approve', $r)) . '" class="mt-2">'
                    . '<input type="hidden" name="_token" value="' . csrf_token() . '">'
                    . '<input type="hidden" name="_method" value="PUT">'
                    . '<button type="submit" class="btn btn-sm btn-success w-100" onclick="return confirm(\'Approve this registration?\')">Approve</button>'
                    . '</form>';
            }

            $gateName = $r->gate?->name ?? 'NA';
            $sessionName = $r->gateSession?->name ?? 'NA';

            return [
                'registration' => '<strong>' . e($r->registration_code) . '</strong><br><span class="text-muted">' . e($r->full_name) . '</span>'
                    . ($registrationType ? '<br><small class="text-muted text-uppercase">' . e($registrationType) . '</small>' : '')
                    . '<br>' . $approvalBadge
                    . ($createdBy ? '<br><small class="text-muted">Created by: ' . e($createdBy) . '</small>' : ''),
                'participation_type' => e($participationType ?? '-'),
                'contact' => e($r->mobile) . '<br><small class="text-muted">' . e($r->email ?? '-') . '</small>',
                'organization' => e($r->organization ?? '-') . '<br><small class="text-muted">' . e($r->designation ?? '') . '</small>',
                'organization_type' => e($organizationType ?? '-'),
                'city' => e($r->city ?? '-'),
                'status' => $r->checked_in_at ? '<span class="badge text-bg-success">Checked in</span>' : '<span class="badge text-bg-secondary">Awaiting</span>',
                'created_at' => $r->created_at?->format('Y-m-d H:i') ?? '',
                'additional_info' => $r->participation_type === 'speaker'
                    ? ($hasAdditionalInfo ? '<span class="badge text-bg-success">Updated</span>' : '<span class="badge text-bg-warning">Pending</span>')
                    : '<span class="text-muted">-</span>',
                'gate' => e($gateName),
                'session' => e($sessionName),
                'actions' => $actionButtons,
            ];
        });

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    public function sessionStats(Request $request)
    {
        $sessionsQuery = GateSession::query()->select('gate_sessions.id', 'gate_sessions.name');

        if ($request->filled('gate_id')) {
            $sessionsQuery->where('gate_sessions.gate_id', $request->gate_id);
        }

        if ($request->filled('gate_session_id')) {
            $sessionsQuery->where('gate_sessions.id', $request->gate_session_id);
        }

        $sessionsQuery->leftJoin('registrations', function ($join) use ($request) {
            $join->on('registrations.gate_session_id', '=', 'gate_sessions.id');

            if ($request->filled('registration_code')) {
                $join->where('registrations.registration_code', 'like', '%' . $request->registration_code . '%');
            }

            if ($request->filled('full_name')) {
                $join->where('registrations.full_name', 'like', '%' . $request->full_name . '%');
            }

            if ($request->filled('mobile')) {
                $join->where('registrations.mobile', 'like', '%' . $request->mobile . '%');
            }

            if ($request->filled('email')) {
                $join->where('registrations.email', 'like', '%' . $request->email . '%');
            }

            if ($request->filled('organization')) {
                $join->where('registrations.organization', 'like', '%' . $request->organization . '%');
            }

            if ($request->filled('designation')) {
                $join->where('registrations.designation', 'like', '%' . $request->designation . '%');
            }

            if ($request->filled('city')) {
                $join->where('registrations.city', 'like', '%' . $request->city . '%');
            }

            if ($request->filled('category_id')) {
                $join->where('registrations.category_id', $request->category_id);
            }

            if ($request->filled('registration_type')) {
                $join->where('registrations.registration_type', $request->registration_type);
            }

            if ($request->filled('participation_type')) {
                $join->where('registrations.participation_type', $request->participation_type);
            }

            if ($request->filled('organization_type')) {
                $join->where('registrations.organization_type', $request->organization_type);
            }

            if ($request->filled('checked_in')) {
                if ($request->checked_in === 'yes') {
                    $join->whereNotNull('registrations.checked_in_at');
                } elseif ($request->checked_in === 'no') {
                    $join->whereNull('registrations.checked_in_at');
                }
            }

            if ($request->filled('date_from')) {
                $join->whereDate('registrations.created_at', '>=', $request->date_from);
            }

            if ($request->filled('date_to')) {
                $join->whereDate('registrations.created_at', '<=', $request->date_to);
            }

            if ($request->filled('gate_id')) {
                $join->where('registrations.gate_id', $request->gate_id);
            }

            $search = $request->input('search.value') ?? $request->input('search');
            if (is_array($search)) {
                $search = $search['value'] ?? null;
            }
            if ($search) {
                $join->where(function ($q) use ($search) {
                    $q->where('registrations.full_name', 'like', "%{$search}%")
                        ->orWhere('registrations.mobile', 'like', "%{$search}%")
                        ->orWhere('registrations.registration_code', 'like', "%{$search}%")
                        ->orWhere('registrations.email', 'like', "%{$search}%")
                        ->orWhere('registrations.organization', 'like', "%{$search}%")
                        ->orWhere('registrations.participation_type', 'like', "%{$search}%");
                });
            }
        });

        $stats = $sessionsQuery
            ->selectRaw('gate_sessions.id as session_id, gate_sessions.name as session_name')
            ->selectRaw('COUNT(registrations.id) as participants')
            ->selectRaw('SUM(CASE WHEN registrations.checked_in_at IS NOT NULL THEN 1 ELSE 0 END) as admitted')
            ->groupBy('gate_sessions.id', 'gate_sessions.name')
            ->orderBy('gate_sessions.name')
            ->get()
            ->map(function ($row) {
                return [
                    'session_id' => $row->session_id,
                    'session_name' => $row->session_name,
                    'participants' => (int) $row->participants,
                    'admitted' => (int) $row->admitted,
                ];
            });

        if (!$request->filled('gate_session_id')) {
            $unassignedQuery = Registration::query();
            $this->applyReportFilters($unassignedQuery, $request);
            $unassigned = $unassignedQuery->whereNull('gate_session_id')
                ->selectRaw('COUNT(*) as participants')
                ->selectRaw('SUM(CASE WHEN checked_in_at IS NOT NULL THEN 1 ELSE 0 END) as admitted')
                ->first();

            $unassignedParticipants = (int) ($unassigned?->participants ?? 0);
            $unassignedAdmitted = (int) ($unassigned?->admitted ?? 0);

            if ($unassignedParticipants > 0 || $unassignedAdmitted > 0) {
                $stats->push([
                    'session_id' => null,
                    'session_name' => 'Unassigned',
                    'participants' => $unassignedParticipants,
                    'admitted' => $unassignedAdmitted,
                ]);
            }
        }

        return response()->json([
            'data' => $stats,
        ]);
    }

    private function applyReportFilters($query, Request $request): void
    {
        if ($request->filled('registration_code')) {
            $query->where('registration_code', 'like', '%' . $request->registration_code . '%');
        }

        if ($request->filled('full_name')) {
            $query->where('full_name', 'like', '%' . $request->full_name . '%');
        }

        if ($request->filled('mobile')) {
            $query->where('mobile', 'like', '%' . $request->mobile . '%');
        }

        if ($request->filled('email')) {
            $query->where('email', 'like', '%' . $request->email . '%');
        }

        if ($request->filled('organization')) {
            $query->where('organization', 'like', '%' . $request->organization . '%');
        }

        if ($request->filled('designation')) {
            $query->where('designation', 'like', '%' . $request->designation . '%');
        }

        if ($request->filled('city')) {
            $query->where('city', 'like', '%' . $request->city . '%');
        }

        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        if ($request->filled('registration_type')) {
            $query->where('registration_type', $request->registration_type);
        }

        if ($request->filled('participation_type')) {
            $query->where('participation_type', $request->participation_type);
        }

        if ($request->filled('organization_type')) {
            $query->where('organization_type', $request->organization_type);
        }

        if ($request->filled('checked_in')) {
            if ($request->checked_in === 'yes') {
                $query->whereNotNull('checked_in_at');
            } elseif ($request->checked_in === 'no') {
                $query->whereNull('checked_in_at');
            }
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        if ($request->filled('gate_id')) {
            $query->where('gate_id', $request->gate_id);
        }

        if ($request->filled('gate_session_id')) {
            $query->where('gate_session_id', $request->gate_session_id);
        }

        $search = $request->input('search.value') ?? $request->input('search');
        if (is_array($search)) {
            $search = $search['value'] ?? null;
        }
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%")
                    ->orWhere('registration_code', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('organization', 'like', "%{$search}%")
                    ->orWhere('participation_type', 'like', "%{$search}%");
            });
        }
    }

    /**
     * Data endpoint for pending self-registrations approval table.
     */
    public function approvalsData(Request $request)
    {
        $columns = [
            'registration_code',
            'mobile',
            'organization',
            'created_at',
            'gate',
            'session',
            'actions',
        ];

        $draw = (int) $request->input('draw', 1);
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 25);

        $query = Registration::with(['createdBy', 'gate', 'gateSession'])
            ->where('registration_type', 'self')
            ->where(function ($q) {
                $q->whereNull('approval_status')
                    ->orWhere('approval_status', '!=', 'approved');
            });

        // Apply gate and session filters
        if ($request->filled('gate_id')) {
            $query->where('gate_id', $request->gate_id);
        }

        if ($request->filled('gate_session_id')) {
            $query->where('gate_session_id', $request->gate_session_id);
        }

        // Global search
        $search = $request->input('search.value');
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%")
                    ->orWhere('registration_code', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('organization', 'like', "%{$search}%");
            });
        }

        $recordsTotal = Registration::where('registration_type', 'self')
            ->where(function ($q) {
                $q->whereNull('approval_status')
                    ->orWhere('approval_status', '!=', 'approved');
            })
            ->count();
        $recordsFiltered = $query->count();

        // Ordering
        $orderColIndex = $request->input('order.0.column');
        $orderDir = $request->input('order.0.dir', 'desc');
        $orderColumn = $columns[$orderColIndex] ?? 'created_at';

        $rows = $query->orderBy($orderColumn, $orderDir)
            ->skip($start)
            ->take($length)
            ->get();

        $data = $rows->map(function ($r) {
            $actionButtons = '<a class="btn btn-sm btn-outline-secondary w-100 mb-2" href="' . e(route('reports.registrations.edit', $r)) . '">Edit details</a>'
                . '<form method="POST" action="' . e(route('reports.registrations.approve', $r)) . '">'
                . '<input type="hidden" name="_token" value="' . csrf_token() . '">'
                . '<input type="hidden" name="_method" value="PUT">'
                . '<button type="submit" class="btn btn-sm btn-success w-100" onclick="return confirm(\'Approve this registration?\')">Approve</button>'
                . '</form>';

            $gateName = $r->gate?->name ?? 'NA';
            $sessionName = $r->gateSession?->name ?? 'NA';

            return [
                'registration_id' => $r->id,
                'registration' => '<strong data-registration-id="' . e($r->id) . '">' . e($r->registration_code) . '</strong><br><span class="text-muted">' . e($r->full_name) . '</span>',
                'contact' => e($r->mobile) . '<br><small class="text-muted">' . e($r->email ?? '-') . '</small>',
                'organization' => e($r->organization ?? '-') . '<br><small class="text-muted">' . e($r->designation ?? '') . '</small>',
                'created_at' => $r->created_at?->format('Y-m-d H:i') ?? '',
                'gate' => e($gateName),
                'session' => e($sessionName),
                'actions' => $actionButtons,
            ];
        });

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    /**
     * Data endpoint for approved self-registrations table.
     */
    public function approvedData(Request $request)
    {
        $this->validateApprovedFilters($request);

        $participationTypeMap = ParticipationType::pluck('name', 'slug')->toArray();

        $columns = [
            'registration_code',
            'mobile',
            'organization',
            'participation_type',
            'approved_at',
            'id_card_status',
            'whatsapp_status',
            'gate',
            'session',
            'actions',
        ];

        $draw = (int) $request->input('draw', 1);
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 25);

        $query = Registration::with(['createdBy', 'idCard', 'latestWhatsappLog', 'gate', 'gateSession'])
            ->withCount('whatsappLogs')
            ->with(['latestInvitationWhatsappLog'])
            ->withCount('invitationWhatsappLogs')
            ->where('approval_status', 'approved');

        $this->applyApprovedFilters($query, $request);

        $search = $request->input('search.value');
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('full_name', 'like', "%{$search}%")
                    ->orWhere('mobile', 'like', "%{$search}%")
                    ->orWhere('registration_code', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('organization', 'like', "%{$search}%");
            });
        }

        $recordsTotal = Registration::where('approval_status', 'approved')->count();
        $recordsFiltered = $query->count();

        $orderColIndex = $request->input('order.0.column');
        $orderDir = $request->input('order.0.dir', 'desc');
        $orderColumn = $columns[$orderColIndex] ?? 'approved_at';

        $rows = $query->orderBy($orderColumn, $orderDir)
            ->skip($start)
            ->take($length)
            ->get();

        $data = $rows->map(function ($r) {
            $participationType = $r->participation_type
                ? ($participationTypeMap[$r->participation_type] ?? $r->participation_type)
                : '-';
            $priorityBadge = $r->is_priority
                ? '<span class="badge text-bg-warning ms-1">Priority</span>'
                : '';
            $priorityActionLabel = $r->is_priority ? 'Remove priority' : 'Mark priority';
            $priorityActionClass = $r->is_priority ? 'btn-outline-warning' : 'btn-outline-dark';
            $priorityActionIcon = $r->is_priority ? 'bi-star-fill' : 'bi-star';

            $actionButtons = '<a class="btn btn-sm btn-outline-secondary mb-2" title="Edit details" aria-label="Edit details" href="' . e(route('reports.registrations.edit', $r)) . '">'
                . '<i class="bi bi-pencil-square"></i>'
                . '</a>'
                . '<a class="btn btn-sm btn-outline-primary mb-2" title="Print ID" aria-label="Print ID" target="_blank" href="' . e(route('reports.registrations.print', $r)) . '">'
                . '<i class="bi bi-printer"></i>'
                . '</a>'
                . '<form method="POST" action="' . e(route('reports.registrations.priority', $r)) . '" class="d-inline">'
                . '<input type="hidden" name="_token" value="' . csrf_token() . '">'
                . '<input type="hidden" name="_method" value="PUT">'
                . '<button type="submit" class="btn btn-sm ' . $priorityActionClass . ' mb-2" title="' . e($priorityActionLabel) . '" aria-label="' . e($priorityActionLabel) . '">'
                . '<i class="bi ' . $priorityActionIcon . '"></i>'
                . '</button>'
                . '</form>';
            $idCardStatus = $r->idCard
                ? '<span class="badge text-bg-success">Generated</span>'
                : '<span class="badge text-bg-secondary">Pending</span>';
            $whatsappCount = $r->whatsapp_logs_count ?? 0;
            $whatsappStatus = $r->latestWhatsappLog?->status === 'sent'
                ? '<span class="badge text-bg-success">Sent</span>'
                : ($r->latestWhatsappLog?->status === 'failed'
                    ? '<span class="badge text-bg-danger">Failed</span>'
                    : '<span class="badge text-bg-secondary">Not sent</span>');
            $invitationWhatsappStatus = $r->latestInvitationWhatsappLog?->status === 'sent'
                ? '<span class="badge text-bg-primary">Sent</span>'
                : ($r->latestInvitationWhatsappLog?->status === 'failed'
                    ? '<span class="badge text-bg-danger">Failed</span>'
                    : '<span class="badge text-bg-secondary">Not sent</span>');
            $invitationWhatsappCount = $r->invitation_whatsapp_logs_count ?? 0;

            $gateName = $r->gate?->name ?? 'NA';
            $sessionName = $r->gateSession?->name ?? 'NA';

            return [
                'registration_id' => $r->id,
                'registration' => '<strong data-registration-id="' . e($r->id) . '">' . e($r->registration_code) . '</strong>' . $priorityBadge . '<br><span class="text-muted">' . e($r->full_name) . '</span>',
                'contact' => e($r->mobile) . '<br><small class="text-muted">' . e($r->email ?? '-') . '</small>',
                'organization' => e($r->organization ?? '-') . '<br><small class="text-muted">' . e($r->designation ?? '') . '</small>',
                'participation_type' => e($participationType),
                'approved_at' => $r->approved_at?->format('Y-m-d H:i') ?? '',
                'id_card_status' => $idCardStatus,
                'whatsapp_status' => $whatsappStatus,
                'whatsapp_count' => $whatsappCount,
                'invitation_whatsapp_status' => $invitationWhatsappStatus,
                'invitation_whatsapp_count' => $invitationWhatsappCount,
                'gate' => e($gateName),
                'session' => e($sessionName),
                'actions' => $actionButtons,
            ];
        });

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    public function approvedExport(Request $request)
    {
        $this->validateApprovedFilters($request);

        $participationTypeMap = ParticipationType::pluck('name', 'slug')->toArray();

        $query = Registration::with(['idCard'])
            ->where('approval_status', 'approved');

        $this->applyApprovedFilters($query, $request);

        $rows = $query->orderBy('approved_at', 'desc')->get();
        $fileName = 'approved_registrations-' . now()->format('Ymd_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        $callback = function () use ($rows, $participationTypeMap) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Registration Code',
                'Name',
                'Mobile',
                'Email',
                'Participation Type',
                'Organization',
                'Designation',
                'Registration Type',
                'Approved At',
                'Checked In At',
                'ID Card Status',
            ]);

            foreach ($rows as $r) {
                $participationType = $r->participation_type
                    ? ($participationTypeMap[$r->participation_type] ?? $r->participation_type)
                    : '';

                fputcsv($handle, [
                    $r->registration_code,
                    $r->full_name,
                    $r->mobile,
                    $r->email,
                    $participationType,
                    $r->organization,
                    $r->designation,
                    $r->registration_type,
                    optional($r->approved_at)->format('Y-m-d H:i'),
                    optional($r->checked_in_at)->format('Y-m-d H:i'),
                    $r->idCard ? 'Generated' : 'Pending',
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function approvedStats(Request $request)
    {
        $this->validateApprovedFilters($request);

        $query = Registration::query()->where('approval_status', 'approved');
        $this->applyApprovedFilters($query, $request);

        return response()->json($this->buildApprovedStats($query));
    }

    public function approvedInvitationBulk(Request $request)
    {
        $this->validateApprovedFilters($request);

        $validated = $request->validate([
            'limit' => ['nullable', 'integer', 'min:1', 'max:100'],
            'last_id' => ['nullable', 'integer', 'min:0'],
        ]);

        $templateName = env('INVITATION_WHATSAPP_TEMPLATE_NAME');
        $documentPath = env('INVITATION_WHATSAPP_PDF_PATH');
        if (!$templateName) {
            return response()->json([
                'message' => 'Invitation WhatsApp template is not configured.',
            ], 422);
        }
        if (!$documentPath) {
            return response()->json([
                'message' => 'Invitation WhatsApp PDF path is not configured.',
            ], 422);
        }

        $documentUrl = $documentPath;
        $fileName = basename($documentPath);
        if (!preg_match('/^https?:\\/\\//i', $documentPath)) {
            $localPath = public_path(ltrim($documentPath, '/'));
            if (!is_file($localPath)) {
                return response()->json([
                    'message' => 'Invitation WhatsApp PDF file not found.',
                ], 422);
            }
            $documentUrl = url(ltrim($documentPath, '/'));
            $fileName = basename($localPath);
        }

        $limit = (int) ($validated['limit'] ?? 25);
        $lastId = (int) ($validated['last_id'] ?? 0);

        $query = Registration::with(['gate', 'gateSession'])
            ->where('approval_status', 'approved');
        $this->applyApprovedFilters($query, $request);

        $query->whereNotExists(function ($q) {
            $q->selectRaw(1)
                ->from('registration_invitation_whatsapp_logs')
                ->whereColumn('registration_invitation_whatsapp_logs.registration_id', 'registrations.id');
        });

        if ($lastId > 0) {
            $query->where('registrations.id', '>', $lastId);
        }

        $registrations = $query
            ->orderBy('registrations.id')
            ->take($limit)
            ->get();

        $service = app(WhatsAppService::class);
        $processed = 0;
        $sent = 0;
        $failed = 0;
        $nextLastId = $lastId;

        foreach ($registrations as $registration) {
            $processed++;
            $nextLastId = $registration->id;

            try {
                $gateName = $registration->gate?->name ?? 'NA';
                $sessionName = $registration->gateSession?->name ?? 'NA';
                $sessionTime = $this->formatSessionTime($registration->gateSession) ?? 'NA';
                $phone = $registration->whatsapp_number ?? $registration->mobile;

                $response = $service->sendDocumentTemplate(
                    $phone,
                    $templateName,
                    $documentUrl,
                    $fileName,
                    [
                        $gateName,
                        $sessionName,
                        $sessionTime,
                        $registration->registration_code ?? 'NA',
                        $registration->id ?? 'NA',
                    ]
                );

                $status = $response['ok'] ? 'sent' : 'failed';
                $responsePayload = $response;

                RegistrationInvitationWhatsAppLog::create([
                    'registration_id' => $registration->id,
                    'phone' => $phone,
                    'status' => $status,
                    'response' => $responsePayload,
                    'sent_by' => $request->user()?->id,
                    'sent_at' => now(),
                ]);

                if ($response['ok']) {
                    $sent++;
                } else {
                    $failed++;
                    Log::warning('Invitation WhatsApp send failed.', [
                        'registration_id' => $registration->id,
                        'mobile' => $registration->mobile,
                        'status' => $response['status'] ?? null,
                        'response' => $response['body'] ?? null,
                    ]);
                }
            } catch (\Throwable $e) {
                $failed++;
                Log::error('Invitation WhatsApp send error.', [
                    'registration_id' => $registration->id,
                    'mobile' => $registration->mobile,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $remainingQuery = Registration::query()
            ->where('approval_status', 'approved');
        $this->applyApprovedFilters($remainingQuery, $request);
        $remainingQuery->whereNotExists(function ($q) {
            $q->selectRaw(1)
                ->from('registration_invitation_whatsapp_logs')
                ->whereColumn('registration_invitation_whatsapp_logs.registration_id', 'registrations.id');
        });
        if ($nextLastId > 0) {
            $remainingQuery->where('registrations.id', '>', $nextLastId);
        }

        $remaining = $remainingQuery->count();

        return response()->json([
            'processed' => $processed,
            'sent' => $sent,
            'failed' => $failed,
            'last_id' => $nextLastId,
            'remaining' => $remaining,
        ]);
    }

    public function approvedInvitationSend(Request $request, Registration $registration)
    {
        if ($registration->approval_status !== 'approved') {
            return response()->json(['message' => 'Registration is not approved.'], 403);
        }

        $templateName = env('INVITATION_WHATSAPP_TEMPLATE_NAME');
        $documentPath = env('INVITATION_WHATSAPP_PDF_PATH');
        if (!$templateName) {
            return response()->json([
                'message' => 'Invitation WhatsApp template is not configured.',
            ], 422);
        }
        if (!$documentPath) {
            return response()->json([
                'message' => 'Invitation WhatsApp PDF path is not configured.',
            ], 422);
        }

        $documentUrl = $documentPath;
        $fileName = basename($documentPath);
        if (!preg_match('/^https?:\\/\\//i', $documentPath)) {
            $localPath = public_path(ltrim($documentPath, '/'));
            if (!is_file($localPath)) {
                return response()->json([
                    'message' => 'Invitation WhatsApp PDF file not found.',
                ], 422);
            }
            $documentUrl = url(ltrim($documentPath, '/'));
            $fileName = basename($localPath);
        }

        $service = app(WhatsAppService::class);
        $gateName = $registration->gate?->name ?? 'NA';
        $sessionName = $registration->gateSession?->name ?? 'NA';
        $sessionTime = $this->formatSessionTime($registration->gateSession) ?? 'NA';
        $phone = $registration->whatsapp_number ?? $registration->mobile;

        try {
            $response = $service->sendDocumentTemplate(
                $phone,
                $templateName,
                $documentUrl,
                $fileName,
                [
                    $gateName,
                    $sessionName,
                    $sessionTime,
                    $registration->registration_code ?? 'NA',
                    $registration->id ?? 'NA',
                ]
            );

            $status = $response['ok'] ? 'sent' : 'failed';
            RegistrationInvitationWhatsAppLog::create([
                'registration_id' => $registration->id,
                'phone' => $phone,
                'status' => $status,
                'response' => $response,
                'sent_by' => $request->user()?->id,
                'sent_at' => now(),
            ]);

            if (!$response['ok']) {
                Log::warning('Invitation WhatsApp send failed.', [
                    'registration_id' => $registration->id,
                    'mobile' => $registration->mobile,
                    'status' => $response['status'] ?? null,
                    'response' => $response['body'] ?? null,
                ]);
                return response()->json(['message' => 'Failed to send invitation WhatsApp message.'], 500);
            }
        } catch (\Throwable $e) {
            Log::error('Invitation WhatsApp send error.', [
                'registration_id' => $registration->id,
                'mobile' => $registration->mobile,
                'error' => $e->getMessage(),
            ]);
            return response()->json(['message' => 'Failed to send invitation WhatsApp message.'], 500);
        }

        return response()->json(['message' => 'Invitation WhatsApp message sent.']);
    }

    private function validateApprovedFilters(Request $request): void
    {
        $request->validate([
            'registration_code' => ['nullable', 'string'],
            'full_name' => ['nullable', 'string'],
            'mobile' => ['nullable', 'string'],
            'email' => ['nullable', 'string'],
            'participation_type' => ['nullable', 'string'],
            'checkin_status' => ['nullable', 'in:checked_in,awaiting'],
            'gate_id' => ['nullable', 'integer'],
            'gate_session_id' => ['nullable', 'integer'],
        ]);
    }

    private function applyApprovedFilters($query, Request $request): void
    {
        if ($request->filled('registration_code')) {
            $query->where('registration_code', 'like', '%' . $request->registration_code . '%');
        }

        if ($request->filled('full_name')) {
            $query->where('full_name', 'like', '%' . $request->full_name . '%');
        }

        if ($request->filled('mobile')) {
            $query->where('mobile', 'like', '%' . $request->mobile . '%');
        }

        if ($request->filled('email')) {
            $query->where('email', 'like', '%' . $request->email . '%');
        }

        if ($request->filled('participation_type')) {
            $query->where('participation_type', $request->participation_type);
        }

        if ($request->filled('checkin_status')) {
            if ($request->checkin_status === 'checked_in') {
                $query->whereNotNull('checked_in_at');
            } elseif ($request->checkin_status === 'awaiting') {
                $query->whereNull('checked_in_at');
            }
        }

        if ($request->filled('gate_id')) {
            $query->where('gate_id', $request->gate_id);
        }

        if ($request->filled('gate_session_id')) {
            $query->where('gate_session_id', $request->gate_session_id);
        }
    }

    private function formatSessionTime(?GateSession $session): ?string
    {
        if (!$session || (!$session->start_at && !$session->end_at)) {
            return null;
        }

        $start = $session->start_at;
        $end = $session->end_at;

        if ($start && $end) {
            if ($start->isSameDay($end)) {
                return $start->format('d M Y, h:i A') . ' - ' . $end->format('h:i A');
            }

            return $start->format('d M Y, h:i A') . ' - ' . $end->format('d M Y, h:i A');
        }

        $single = $start ?? $end;

        return $single ? $single->format('d M Y, h:i A') : null;
    }

    private function buildApprovedStats($query): array
    {
        $total = (clone $query)->count();
        $totalRegistrations = Registration::count();
        $checkedIn = (clone $query)->whereNotNull('checked_in_at')->count();
        $awaiting = (clone $query)->whereNull('checked_in_at')->count();
        $idCards = (clone $query)->whereHas('idCard')->count();
        $whatsappCount = (clone $query)->withCount('whatsappLogs')->get()->sum('whatsapp_logs_count');

        return [
            'total' => $total,
            'total_registrations' => $totalRegistrations,
            'checked_in' => $checkedIn,
            'awaiting' => $awaiting,
            'id_cards' => $idCards,
            'whatsapp_count' => $whatsappCount,
        ];
    }

    /**
     * Data endpoint for public interest submissions.
     */
    public function publicInterestData(Request $request)
    {
        $columns = [
            'first_name',
            'last_name',
            'email',
            'phone',
            'participation_type',
            'organization',
            'designation',
            'created_at',
            'actions',
        ];

        $draw = (int) $request->input('draw', 1);
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 25);

        $query = PublicInterest::query();

        if ($request->filled('first_name')) {
            $query->where('first_name', 'like', '%' . $request->first_name . '%');
        }

        if ($request->filled('last_name')) {
            $query->where('last_name', 'like', '%' . $request->last_name . '%');
        }

        if ($request->filled('email')) {
            $query->where('email', 'like', '%' . $request->email . '%');
        }

        if ($request->filled('phone')) {
            $query->where('phone', 'like', '%' . $request->phone . '%');
        }

        if ($request->filled('participation_type')) {
            $query->where('participation_type', $request->participation_type);
        }

        if ($request->filled('organization')) {
            $query->where('organization', 'like', '%' . $request->organization . '%');
        }

        if ($request->filled('designation')) {
            $query->where('designation', 'like', '%' . $request->designation . '%');
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $search = $request->input('search.value');
        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('organization', 'like', "%{$search}%")
                    ->orWhere('designation', 'like', "%{$search}%");
            });
        }

        $recordsTotal = PublicInterest::count();
        $recordsFiltered = $query->count();

        $orderColIndex = $request->input('order.0.column');
        $orderDir = $request->input('order.0.dir', 'desc');
        $orderColumn = $columns[$orderColIndex] ?? 'created_at';

        $rows = $query->orderBy($orderColumn, $orderDir)
            ->skip($start)
            ->take($length)
            ->get();

        $typeLabels = [
            'delegate' => 'Delegate',
            'exhibitor' => 'Exhibitor',
            'partner' => 'Partner',
        ];

        $approvedMobiles = Registration::where('registration_type', 'public_interest')
            ->whereIn('mobile', $rows->pluck('phone'))
            ->pluck('mobile')
            ->all();
        $approvedEmails = Registration::where('registration_type', 'public_interest')
            ->whereIn('email', $rows->pluck('email'))
            ->pluck('email')
            ->all();
        $approvedLookup = array_fill_keys($approvedMobiles, true);
        foreach ($approvedEmails as $email) {
            $approvedLookup[$email] = true;
        }

        $data = $rows->map(function ($row) use ($typeLabels, $approvedLookup) {
            $name = trim($row->first_name . ' ' . $row->last_name);
            $participationType = $typeLabels[$row->participation_type] ?? $row->participation_type;
            $isApproved = isset($approvedLookup[$row->phone]) || isset($approvedLookup[$row->email]);

            return [
                'name' => e($name),
                'email' => e($row->email),
                'phone' => e($row->phone),
                'participation_type' => e($participationType),
                'organization' => e($row->organization ?? '-') . '<br><small class="text-muted">' . e($row->designation ?? '') . '</small>',
                'created_at' => $row->created_at?->format('Y-m-d H:i') ?? '',
                'status' => $isApproved
                    ? '<span class="badge text-bg-success">Approved</span>'
                    : '<span class="badge text-bg-warning">Pending</span>',
                'actions' => $isApproved
                    ? '<span class="text-muted">Approved</span>'
                    : '<a class="btn btn-sm btn-outline-primary" href="' . e(route('reports.public-interest.show', $row)) . '">Review</a>',
            ];
        });

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    public function publicInterestExport(Request $request)
    {
        $fileName = 'public-interest-' . now()->format('Ymd_His') . '.csv';

        $interests = PublicInterest::query()
            ->when($request->filled('first_name'), function ($query) use ($request) {
                $query->where('first_name', 'like', '%' . $request->first_name . '%');
            })
            ->when($request->filled('last_name'), function ($query) use ($request) {
                $query->where('last_name', 'like', '%' . $request->last_name . '%');
            })
            ->when($request->filled('email'), function ($query) use ($request) {
                $query->where('email', 'like', '%' . $request->email . '%');
            })
            ->when($request->filled('phone'), function ($query) use ($request) {
                $query->where('phone', 'like', '%' . $request->phone . '%');
            })
            ->when($request->filled('participation_type'), function ($query) use ($request) {
                $query->where('participation_type', $request->participation_type);
            })
            ->when($request->filled('organization'), function ($query) use ($request) {
                $query->where('organization', 'like', '%' . $request->organization . '%');
            })
            ->when($request->filled('designation'), function ($query) use ($request) {
                $query->where('designation', 'like', '%' . $request->designation . '%');
            })
            ->when($request->filled('date_from'), function ($query) use ($request) {
                $query->whereDate('created_at', '>=', $request->date_from);
            })
            ->when($request->filled('date_to'), function ($query) use ($request) {
                $query->whereDate('created_at', '<=', $request->date_to);
            })
            ->orderByDesc('created_at')
            ->get();

        $typeLabels = [
            'delegate' => 'Delegate',
            'exhibitor' => 'Exhibitor',
            'partner' => 'Partner',
        ];

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        $callback = static function () use ($interests, $typeLabels) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'First Name',
                'Last Name',
                'Email',
                'Phone',
                'Category',
                'Organization',
                'Designation',
                'Submitted At',
            ]);

            foreach ($interests as $interest) {
                $participationType = $typeLabels[$interest->participation_type] ?? $interest->participation_type;

                fputcsv($handle, [
                    $interest->first_name,
                    $interest->last_name,
                    $interest->email,
                    $interest->phone,
                    $participationType,
                    $interest->organization,
                    $interest->designation,
                    $interest->created_at?->format('Y-m-d H:i'),
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    protected function validatePublicInterestApproval(Request $request): array
    {
        $englishRule = 'regex:/^[A-Za-z0-9\\s\\.\\-\\\'\\,\\&\\(\\)\\/]+$/';
        $participationOptions = ParticipationType::pluck('slug')->toArray() ?: ['delegate', 'speaker', 'official', 'partner', 'sponsor'];
        $organizationTypes = OrganizationType::pluck('slug')->toArray() ?: ['government', 'psu', 'industry', 'startup', 'academia', 'other'];

        return $request->validate([
            'participation_type' => ['required', 'in:' . implode(',', $participationOptions)],
            'first_name' => ['required', 'string', 'max:255', $englishRule],
            'last_name' => ['nullable', 'string', 'max:255', $englishRule],
            'gender' => ['nullable', 'in:male,female,other'],
            'date_of_birth' => ['nullable', 'date'],
            'email' => ['nullable', 'email', 'max:255'],
            'mobile' => ['required', 'string', 'max:20', 'regex:/^[0-9+\\-\\s]{4,20}$/'],
            'whatsapp_number' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\\-\\s]{4,20}$/'],
            'accomp_no' => ['nullable', 'integer', 'min:0', 'max:99'],
            'state' => ['nullable', 'string', 'max:255', $englishRule],
            'city' => ['nullable', 'string', 'max:255', $englishRule],
            'pincode' => ['nullable', 'string', 'max:20', 'regex:/^[0-9]{4,10}$/'],
            'organization' => ['required', 'string', 'max:255', $englishRule],
            'organization_type' => ['nullable', 'in:' . implode(',', $organizationTypes)],
            'designation' => ['required', 'string', 'max:255', $englishRule],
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

    protected function createPublicInterestRegistration(array $validated, ?int $createdByUserId = null): Registration
    {
        return DB::transaction(function () use ($validated, $createdByUserId) {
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

            return Registration::create([
                'invitation_id' => null,
                'category_id' => null,
                'registration_type' => 'public_interest',
                'approval_status' => 'approved',
                'approved_at' => now(),
                'approved_by' => $createdByUserId,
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
                'date_of_birth' => $validated['date_of_birth'],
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

    protected function buildRegistrationCode(?string $participationType = null): string
    {
        $code = null;
        if ($participationType) {
            $code = ParticipationType::where('slug', $participationType)->value('code');
        }

        $prefix = $code ? strtoupper($code) : 'ID';

        return $prefix . '-' . now()->format('ymd') . '-' . strtoupper(Str::random(4));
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

    protected function buildQrPayload(string $mobile): string
    {
        return hash('sha256', $mobile . '|' . now()->timestamp . '|' . Str::random());
    }

    public function export(Request $request)
    {
        $fileName = 'registrations-' . now()->format('Ymd_His') . '.csv';
        $participationTypeMap = ParticipationType::pluck('name', 'slug');
        $organizationTypeMap = OrganizationType::pluck('name', 'slug');
        $registrations = Registration::with([
            'createdBy',
            'speakerDetail.topicSelection',
            'speakerDetail.slotAllottedOption',
            'speakerDetail.sessionDuration',
            'speakerDetail.panelRole',
            'speakerDetail.travelMode',
        ])
            ->when($request->filled('registration_code'), function ($query) use ($request) {
                $query->where('registration_code', 'like', '%' . $request->registration_code . '%');
            })
            ->when($request->filled('full_name'), function ($query) use ($request) {
                $query->where('full_name', 'like', '%' . $request->full_name . '%');
            })
            ->when($request->filled('mobile'), function ($query) use ($request) {
                $query->where('mobile', 'like', '%' . $request->mobile . '%');
            })
            ->when($request->filled('email'), function ($query) use ($request) {
                $query->where('email', 'like', '%' . $request->email . '%');
            })
            ->when($request->filled('organization'), function ($query) use ($request) {
                $query->where('organization', 'like', '%' . $request->organization . '%');
            })
            ->when($request->filled('designation'), function ($query) use ($request) {
                $query->where('designation', 'like', '%' . $request->designation . '%');
            })
            ->when($request->filled('city'), function ($query) use ($request) {
                $query->where('city', 'like', '%' . $request->city . '%');
            })
            ->when($request->filled('category_id'), function ($query) use ($request) {
                $query->where('category_id', $request->category_id);
            })
            ->when($request->filled('registration_type'), function ($query) use ($request) {
                $query->where('registration_type', $request->registration_type);
            })
            ->when($request->filled('participation_type'), function ($query) use ($request) {
                $query->where('participation_type', $request->participation_type);
            })
            ->when($request->filled('organization_type'), function ($query) use ($request) {
                $query->where('organization_type', $request->organization_type);
            })
            ->when($request->filled('checked_in'), function ($query) use ($request) {
                if ($request->checked_in === 'yes') {
                    $query->whereNotNull('checked_in_at');
                } elseif ($request->checked_in === 'no') {
                    $query->whereNull('checked_in_at');
                }
            })
            ->when($request->filled('date_from'), function ($query) use ($request) {
                $query->whereDate('created_at', '>=', $request->date_from);
            })
            ->when($request->filled('date_to'), function ($query) use ($request) {
                $query->whereDate('created_at', '<=', $request->date_to);
            })
            ->orderBy('full_name')
            ->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        $callback = static function () use ($registrations) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, [
                'Registration Code',
                'Name',
                'Participation Type',
                'Registration Type',
                'Created By',
                'Mobile',
                'Email',
                'Organization',
                'Designation',
                'Organization Type',
                'City',
                'Checked In At',
                'Speaker Category',
                'Topic Selection',
                'Topic Title',
                'Brief Topic Description',
                'Slot Allotted',
                'Session Duration',
                'Panel Role',
                'Mode of Travel',
                'Travel Confirmation Status',
                'Flight / Train Details',
                'Accommodation Required',
                'Accommodation Confirmation',
                'Room Number',
                'Local Conveyance Required',
                'Pickup / Drop Details',
                'Additional Information',
            ]);

            foreach ($registrations as $registration) {
                $speakerDetail = $registration->speakerDetail;
                $accommodationRequired = $speakerDetail ? ($speakerDetail->accommodation_required ? 'Yes' : 'No') : '';
                $localConveyanceRequired = $speakerDetail ? ($speakerDetail->local_conveyance_required ? 'Yes' : 'No') : '';
                $participationType = $registration->participation_type ? ($participationTypeMap[$registration->participation_type] ?? $registration->participation_type) : '';
                $organizationType = $registration->organization_type ? ($organizationTypeMap[$registration->organization_type] ?? $registration->organization_type) : '';

                fputcsv($handle, [
                    $registration->registration_code,
                    $registration->full_name,
                    $participationType,
                    $registration->registration_type,
                    $registration->createdBy?->name,
                    $registration->mobile,
                    $registration->email,
                    $registration->organization,
                    $registration->designation,
                    $organizationType,
                    $registration->city,
                    optional($registration->checked_in_at)->format('Y-m-d H:i'),
                    $speakerDetail?->speaker_category,
                    $speakerDetail?->topicSelection?->name,
                    $speakerDetail?->topic_title,
                    $speakerDetail?->topic_description,
                    $speakerDetail?->slotAllottedOption?->name,
                    $speakerDetail?->sessionDuration?->name,
                    $speakerDetail?->panelRole?->name,
                    $speakerDetail?->travelMode?->name,
                    $speakerDetail?->travel_confirmation_status,
                    $speakerDetail?->travel_details,
                    $accommodationRequired,
                    $speakerDetail?->accommodation_confirmation_status,
                    $speakerDetail?->room_number,
                    $localConveyanceRequired,
                    $speakerDetail?->pickup_drop_details,
                    $speakerDetail?->additional_information,
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function editSpeakerDetails(Registration $registration)
    {
        if ($registration->participation_type !== 'speaker') {
            return redirect()
                ->route('reports.index')
                ->with('error', 'Additional speaker details are only available for speaker registrations.');
        }

        $speakerDetail = $registration->speakerDetail;
        $topicSelections = TopicSelection::orderBy('sort_order')->get();
        $slotAllottedOptions = SlotAllottedOption::orderBy('sort_order')->get();
        $sessionDurations = SessionDuration::orderBy('sort_order')->get();
        $panelRoles = PanelRole::orderBy('sort_order')->get();
        $travelModes = TravelMode::orderBy('sort_order')->get();

        $participationTypeLabel = $registration->participation_type
            ? ParticipationType::where('slug', $registration->participation_type)->value('name')
            : null;
        $organizationTypeLabel = $registration->organization_type
            ? OrganizationType::where('slug', $registration->organization_type)->value('name')
            : null;

        $speakerCategories = [
            'Guest',
            'Panel Discussion',
            'Solo Presentation',
        ];
        $confirmationOptions = [
            'Confirmed',
            'Not Confirmed',
        ];

        return view('reports.speaker-details', compact(
            'registration',
            'speakerDetail',
            'topicSelections',
            'slotAllottedOptions',
            'sessionDurations',
            'panelRoles',
            'travelModes',
            'participationTypeLabel',
            'organizationTypeLabel',
            'speakerCategories',
            'confirmationOptions'
        ));
    }

    public function updateSpeakerDetails(Request $request, Registration $registration)
    {
        if ($registration->participation_type !== 'speaker') {
            return redirect()
                ->route('reports.index')
                ->with('error', 'Additional speaker details are only available for speaker registrations.');
        }

        $speakerCategories = [
            'Guest',
            'Panel Discussion',
            'Solo Presentation',
        ];
        $confirmationOptions = [
            'Confirmed',
            'Not Confirmed',
        ];

        $validated = $request->validate([
            'speaker_category' => ['required', Rule::in($speakerCategories)],
            'topic_selection_id' => ['required', 'exists:topic_selections,id'],
            'topic_title' => ['required', 'string', 'max:255'],
            'topic_description' => ['nullable', 'string', 'max:1000'],
            'slot_allotted_option_id' => ['required', 'exists:slot_allotted_options,id'],
            'session_duration_id' => ['required', 'exists:session_durations,id'],
            'panel_role_id' => ['nullable', 'exists:panel_roles,id'],
            'travel_mode_id' => ['required', 'exists:travel_modes,id'],
            'travel_confirmation_status' => ['required', Rule::in($confirmationOptions)],
            'travel_details' => ['nullable', 'string', 'max:2000'],
            'accommodation_required' => ['required', 'boolean'],
            'accommodation_confirmation_status' => ['nullable', Rule::in($confirmationOptions)],
            'room_number' => ['nullable', 'string', 'max:255'],
            'local_conveyance_required' => ['required', 'boolean'],
            'pickup_drop_details' => ['nullable', 'string', 'max:2000'],
            'additional_information' => ['nullable', 'string', 'max:2000'],
        ]);

        if ($validated['speaker_category'] === 'Panel Discussion' && empty($validated['panel_role_id'])) {
            return back()
                ->withInput()
                ->withErrors(['panel_role_id' => 'Panel role is required for panel discussions.']);
        }

        if (!empty($validated['accommodation_confirmation_status']) && !$validated['accommodation_required']) {
            return back()
                ->withInput()
                ->withErrors(['accommodation_confirmation_status' => 'Accommodation confirmation requires accommodation to be set to Yes.']);
        }

        $speakerDetail = $registration->speakerDetail ?? new SpeakerDetail(['registration_id' => $registration->id]);
        $speakerDetail->fill($validated);
        $speakerDetail->save();

        return redirect()
            ->route('reports.speaker-details.edit', $registration)
            ->with('status', 'Additional speaker details saved.');
    }

    public function editRegistration(Registration $registration)
    {
        $participationTypes = ParticipationType::orderBy('sort_order')->get();
        $organizationTypes = OrganizationType::orderBy('sort_order')->get();
        $gates = Gate::orderBy('name')->get();

        return view('reports.registration-edit', compact('registration', 'participationTypes', 'organizationTypes', 'gates'));
    }

    public function approveRegistration(Request $request, Registration $registration)
    {
        if ($registration->registration_type !== 'self') {
            return back()->with('status', 'Only self registrations require approval.');
        }

        if (($registration->approval_status ?? 'approved') === 'approved') {
            return back()->with('status', 'Registration is already approved.');
        }

        $registration->update([
            'approval_status' => 'approved',
            'approved_at' => now(),
            'approved_by' => $request->user()->id,
        ]);

        return back()->with('status', 'Registration approved.');
    }

    public function printRegistration(Request $request, Registration $registration)
    {
        $template = $this->resolveTemplate($request);
        $cards = $this->buildCards(collect([$registration]));
        $useCategoryTemplateImage = (bool) env('PRINT_TEMPLATE_IMAGE', false);
        $templateImageExtension = env('PRINT_TEMPLATE_IMAGE_EXT', 'png');

        $pdf = Pdf::loadView('print-manager/bulk-pdf', [
            'cards' => $cards,
            'eventName' => config('app.name'),
            'template' => $template,
            'useCategoryTemplateImage' => $useCategoryTemplateImage,
            'templateImageExtension' => $templateImageExtension,
        ])->setPaper($template->paperSize(), $template->orientation ?? 'portrait');

        $timestamp = now()->format('Y-m-d_H-i-s');

        return $pdf->stream($registration->registration_code . '-id-card-' . $timestamp . '.pdf');
    }

    protected function buildCards($registrations)
    {
        $participationTypeMap = ParticipationType::pluck('name', 'slug');

        return $registrations->map(function ($registration) use ($participationTypeMap) {
            $qrPng = QrCode::format('png')
                ->size(140)
                ->margin(1)
                ->generate($registration->qr_payload);

            return [
                'registration' => $registration,
                'participation' => $participationTypeMap[$registration->participation_type] ?? $registration->participation_type,
                'qr_base64' => base64_encode($qrPng),
            ];
        });
    }

    protected function resolveTemplate(Request $request): PrintTemplate
    {
        $templateId = $request->input('template_id');
        if ($templateId) {
            $template = PrintTemplate::find($templateId);
            if ($template) {
                return $template;
            }
        }

        return PrintTemplate::where('is_default', true)->first()
            ?? PrintTemplate::orderBy('id')->firstOrFail();
    }

    public function updateRegistration(Request $request, Registration $registration)
    {
        $englishRule = 'regex:/^[A-Za-z0-9\\s\\.\\-\\\'\\,\\&\\(\\)\\/]+$/';
        $participationOptions = ParticipationType::pluck('slug')->toArray() ?: ['delegate', 'speaker', 'official', 'partner', 'sponsor'];
        $organizationTypes = OrganizationType::pluck('slug')->toArray() ?: ['government', 'psu', 'industry', 'startup', 'academia', 'other'];

        $validated = $request->validate([
            'participation_type' => ['required', 'in:' . implode(',', $participationOptions)],
            'first_name' => ['required', 'string', 'max:255', $englishRule],
            'last_name' => ['nullable', 'string', 'max:255', $englishRule],
            'gender' => ['nullable', 'in:male,female,other'],
            'email' => ['required', 'email', 'max:255'],
            'mobile' => ['required', 'string', 'max:20', 'regex:/^[0-9+\\-\\s]{4,20}$/', 'unique:registrations,mobile,' . $registration->id],
            'whatsapp_number' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\\-\\s]{4,20}$/'],
            'accomp_no' => ['nullable', 'integer', 'min:0', 'max:99'],
            'state' => ['nullable', 'string', 'max:255', $englishRule],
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
            'organization.regex' => 'Organization may only contain English letters, numbers and basic punctuation (. , - " \' & ( ) /).',
            'organization_type.in' => 'Select a valid organization type.',
            'designation.regex' => 'Designation may only contain English letters, numbers and basic punctuation (. , - " \' & ( ) /).',
            'state.regex' => 'State may only contain English letters, numbers and basic punctuation (. , - " \' & ( ) /).',
        ]);

        // Validate that gate_session_id belongs to gate_id if both are provided
        if (!empty($validated['gate_id']) && !empty($validated['gate_session_id'])) {
            $session = GateSession::where('id', $validated['gate_session_id'])->where('gate_id', $validated['gate_id'])->first();
            if (!$session) {
                return back()
                    ->withInput()
                    ->withErrors(['gate_session_id' => 'The selected session does not belong to the selected gate.']);
            }
        }

        if ($response = $this->ensureSessionRegistrationLimit($validated['gate_session_id'] ?? null, $registration->id)) {
            return $response;
        }

        $fullName = trim($validated['first_name'] . ' ' . $validated['last_name']);

        $registration->update([
            'participation_type' => $validated['participation_type'],
            'first_name' => $validated['first_name'],
            'last_name' => $validated['last_name'],
            'gender' => $validated['gender'],
            'date_of_birth' => $validated['date_of_birth'] ?? $registration->date_of_birth,
            'full_name' => $fullName,
            'email' => $validated['email'],
            'mobile' => $validated['mobile'],
            'whatsapp_number' => $validated['whatsapp_number'] ?? null,
            'accomp_no' => $validated['accomp_no'] ?? null,
            'organization' => $validated['organization'],
            'organization_type' => $validated['organization_type'],
            'designation' => $validated['designation'],
            'city' => $validated['city'] ?? $registration->city,
            'state' => $validated['state'],
            'pincode' => $validated['pincode'] ?? $registration->pincode,
            'gate_id' => $validated['gate_id'],
            'gate_session_id' => $validated['gate_session_id'],
        ]);

        if ($registration->user) {
            $registration->user->update([
                'name' => $fullName,
                'email' => $validated['email'],
                'mobile' => $validated['mobile'],
            ]);
        }

        return redirect()
            ->route('reports.registrations.edit', $registration)
            ->with('status', 'Registration details updated.');
    }

    public function togglePriority(Request $request, Registration $registration)
    {
        $registration->update([
            'is_priority' => !$registration->is_priority,
        ]);

        return back()->with('status', $registration->is_priority ? 'Marked as priority.' : 'Priority removed.');
    }
}
