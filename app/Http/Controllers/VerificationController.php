<?php

namespace App\Http\Controllers;

use App\Models\QrVerification;
use App\Models\Registration;
use App\Models\ParticipationType;
use App\Models\PrintTemplate;
use App\Models\User;
use App\Models\Gate;
use App\Models\GateSession;
use App\Services\WelcomeWhatsAppService;
use Barryvdh\DomPDF\Facade\Pdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class VerificationController extends Controller
{
    public function index()
    {
        $recent = QrVerification::with(['registration', 'verifier'])
            ->latest()
            ->take(20)
            ->get();

        $templates = PrintTemplate::orderByDesc('is_default')->orderBy('name')->get();
        $defaultTemplate = $templates->firstWhere('is_default', true) ?? $templates->first();

        $gates = Gate::orderBy('name')->get();
        $gateSessions = collect(); // Will be loaded via AJAX

        return view('verification.index', compact('recent', 'templates', 'defaultTemplate', 'gates', 'gateSessions'));
    }

    public function mobileIndex(Request $request)
    {
        $query = trim((string) $request->input('q', ''));
        $registrationId = trim((string) $request->input('registration_id', ''));
        $results = collect();
        $gates = Gate::orderBy('name')->get();
        $allSessionAccessMap = ParticipationType::pluck('all_session_access', 'slug');

        if ($registrationId !== '') {
            $results = Registration::where('id', $registrationId)
                ->limit(50)
                ->get();
        } elseif ($query !== '') {
            $results = Registration::where('mobile', 'like', "%{$query}%")
                ->orWhere('full_name', 'like', "%{$query}%")
                ->orWhere('registration_code', 'like', "%{$query}%")
                ->orderBy('full_name')
                ->limit(50)
                ->get();
        }

        return view('verification.mobile', compact('results', 'query', 'registrationId', 'gates', 'allSessionAccessMap'));
    }

    public function verifyRegistration(Request $request, Registration $registration)
    {
        $validated = $request->validate([
            'payload' => ['nullable', 'string', 'max:255'],
        ]);

        if (($registration->approval_status ?? 'approved') !== 'approved') {
            return back()->with('error', 'Registration not approved yet.');
        }

        $payload = $validated['payload'] ?: ($registration->mobile ?? $registration->registration_code);

        $result = 'success';
        if (!is_null($registration->checked_in_at)) {
            $result = 'already_verified';
        }

        $verification = QrVerification::create([
            'registration_id' => $registration->id,
            'verifier_id' => $request->user()->id,
            'qr_payload' => $payload,
            'result' => $result,
            'verified_at' => now(),
            'notes' => null,
        ]);

        if (is_null($registration->checked_in_at) && $result === 'success') {
            $registration->update(['checked_in_at' => now()]);
        }

        if ($result === 'success') {
            $message = "Verified {$registration->full_name} (ID No: {$registration->id}).";
        } else {
            $first = QrVerification::where('registration_id', $registration->id)
                ->where('result', 'success')
                ->orderBy('verified_at')
                ->with('verifier')
                ->first();

            if ($first) {
                $when = $first->verified_at?->format('d M H:i') ?? 'earlier';
                $by = $first->verifier?->name ?? 'unknown';
                $message = "Already verified on {$when} by {$by}.";
            } else {
                $message = 'This attendee was already verified earlier.';
            }

            try {
                event(new \App\Events\AlreadyVerifiedAttempted($registration, $verification, $request->user()));
            } catch (\Throwable $e) {
                // ignore
            }
        }

        if ($result === 'success') {
            $welcomeResponse = app(WelcomeWhatsAppService::class)->sendWelcomeDocument($registration);
            if (!$welcomeResponse['ok']) {
                Log::warning('WhatsApp welcome send failed.', [
                    'registration_id' => $registration->id,
                    'mobile' => $registration->mobile,
                    'status' => $welcomeResponse['status'] ?? null,
                    'response' => $welcomeResponse['body'] ?? $welcomeResponse['message'] ?? null,
                ]);
            }
        }

        return back()->with($result === 'success' ? 'status' : 'error', $message);
    }

    /**
     * Show all verifications with filters and pagination for advanced access.
     */
    public function all(Request $request)
    {
        $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'verifier_id' => ['nullable', 'exists:users,id'],
            // include 'already_verified' status in allowed filter values
            'result' => ['nullable', 'in:pending,success,failed,already_verified'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
            'gate_id' => ['nullable', 'exists:gates,id'],
            'gate_session_id' => ['nullable', 'exists:gate_sessions,id'],
        ]);

        $q = $request->input('q');

        $query = QrVerification::with(['registration', 'verifier'])->latest();

        if ($q) {
            $query->where(function ($sub) use ($q) {
                $sub->where('qr_payload', 'like', "%{$q}%")
                    ->orWhereHas('registration', function ($r) use ($q) {
                        $r->where('registration_code', 'like', "%{$q}%")
                        ->orWhere('full_name', 'like', "%{$q}%")
                        ->orWhere('mobile', 'like', "%{$q}%");
                    });
            });
        }

        if ($request->filled('verifier_id')) {
            $query->where('verifier_id', $request->verifier_id);
        }

        if ($request->filled('result')) {
            $query->where('result', $request->result);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('verified_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('verified_at', '<=', $request->date_to);
        }

        if ($request->filled('gate_id')) {
            $query->whereHas('registration', function ($r) use ($request) {
                $r->where('gate_id', $request->gate_id);
            });
        }

        if ($request->filled('gate_session_id')) {
            $query->whereHas('registration', function ($r) use ($request) {
                $r->where('gate_session_id', $request->gate_session_id);
            });
        }

        $verifiers = User::where('user_type', 'verifier')
            ->where('status', User::STATUS_ACTIVE)
            ->orderBy('name')
            ->get();

        $verifications = $query->paginate(25)->withQueryString();

        $gates = Gate::orderBy('name')->get();
        $gateSessions = GateSession::orderBy('name')->get();

        $templates = PrintTemplate::orderByDesc('is_default')->orderBy('name')->get();
        $defaultTemplate = $templates->firstWhere('is_default', true) ?? $templates->first();

        return view('verification.all', compact('verifications', 'verifiers', 'templates', 'defaultTemplate', 'gates', 'gateSessions'));
    }

    public function lookup(Request $request)
    {
        $validated = $request->validate([
            'payload' => ['required', 'string'],
        ]);

        $registration = Registration::where('qr_payload', $validated['payload'])
            ->orWhere('registration_code', $validated['payload'])
            ->orWhere('mobile', $validated['payload'])
            ->first();

        if (!$registration) {
            return response()->json([
                'result' => 'failed',
                'message' => 'No registration matched the scanned code. Please double-check and try again.',
                'registration' => null,
            ], 200);
        }

        $allSessionAccess = false;
        if ($registration->participation_type) {
            $allSessionAccess = (bool) ParticipationType::where('slug', $registration->participation_type)
                ->value('all_session_access');
        }
        $priorityAccess = (bool) ($registration->is_priority ?? false);

        if (($registration->approval_status ?? 'approved') !== 'approved') {
            return response()->json([
                'result' => 'not_approved',
                'message' => 'Registration not approved yet.',
                'registration' => [
                    'id' => $registration->id,
                    'full_name' => $registration->full_name,
                    'registration_code' => $registration->registration_code,
                    'mobile' => $registration->mobile,
                    'approval_status' => $registration->approval_status ?? 'approved',
                    'gate_session_id' => $registration->gate_session_id,
                    'all_session_access' => $allSessionAccess,
                    'priority_access' => $priorityAccess,
                ],
            ], 200);
        }

        return response()->json([
            'result' => 'found',
            'message' => 'Registration found.',
            'registration' => [
                'id' => $registration->id,
                'full_name' => $registration->full_name,
                'registration_code' => $registration->registration_code,
                'mobile' => $registration->mobile,
                'approval_status' => $registration->approval_status ?? 'approved',
                'gate_session_id' => $registration->gate_session_id,
                'all_session_access' => $allSessionAccess,
                'priority_access' => $priorityAccess,
            ],
        ], 200);
    }

    public function verify(Request $request)
    {
        $validated = $request->validate([
            'payload' => ['required', 'string'],
            'template_id' => ['nullable', 'exists:print_templates,id'],
        ]);

        $registration = Registration::where('qr_payload', $validated['payload'])
            ->orWhere('registration_code', $validated['payload'])
            ->orWhere('mobile', $validated['payload'])
            ->first();

        // If no registration found, do not insert a QR verification (registration_id is non-nullable)
        if (!$registration) {
            $message = 'No registration matched the scanned code. Please double-check and try again.';

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'result' => 'failed',
                    'message' => $message,
                    'verification_id' => null,
                    'registration' => null,
                ], 200);
            }

            return back()->with('error', $message);
        }

        if (($registration->approval_status ?? 'approved') !== 'approved') {
            $message = 'Registration not approved yet.';

            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'result' => 'failed',
                    'message' => $message,
                    'verification_id' => null,
                    'registration' => [
                        'id' => $registration->id,
                        'full_name' => $registration->full_name,
                        'registration_code' => $registration->registration_code,
                    ],
                ], 200);
            }

            return back()->with('error', $message);
        }

        // Default to success when registration exists
        $result = 'success';

        // If registration exists and was already checked in, mark as already_verified
        if (!is_null($registration->checked_in_at)) {
            $result = 'already_verified';
        }

        $verification = QrVerification::create([
            'registration_id' => $registration->id,
            'verifier_id' => $request->user()->id,
            'qr_payload' => $validated['payload'],
            'result' => $result,
            'verified_at' => now(),
            'notes' => null,
        ]);

        // If first-time (success) verification, set checked_in_at
        if (is_null($registration->checked_in_at) && $result === 'success') {
            $registration->update(['checked_in_at' => now()]);
        }

        // Build messages and additional info
        if ($result === 'success') {
            $message = "Verified {$registration->full_name} (ID No: {$registration->id}).";
        } elseif ($result === 'already_verified') {
            // find first successful verification to show when/who
            $first = QrVerification::where('registration_id', $registration->id)
                ->where('result', 'success')
                ->orderBy('verified_at')
                ->with('verifier')
                ->first();

            if ($first) {
                $when = $first->verified_at?->format('d M H:i') ?? 'earlier';
                $by = $first->verifier?->name ?? 'unknown';
                $message = "Already verified on {$when} by {$by}.";
            } else {
                $message = 'This attendee was already verified earlier.';
            }

            // Dispatch an event so listeners can react to repeated scans (optional hooks)
            try {
                event(new \App\Events\AlreadyVerifiedAttempted($registration, $verification, $request->user()));
            } catch (\Throwable $e) {
                // don't break verification flow if event listeners fail
            }
        } else {
            $message = 'No registration matched the scanned code. Please double-check and try again.';
        }

        if ($result === 'success') {
            $welcomeResponse = app(WelcomeWhatsAppService::class)->sendWelcomeDocument($registration);
            if (!$welcomeResponse['ok']) {
                Log::warning('WhatsApp welcome send failed.', [
                    'registration_id' => $registration->id,
                    'mobile' => $registration->mobile,
                    'status' => $welcomeResponse['status'] ?? null,
                    'response' => $welcomeResponse['body'] ?? $welcomeResponse['message'] ?? null,
                ]);
            }
        }

        // Return JSON when requested (AJAX/mobile scanner) for inline feedback.
        if ($request->wantsJson() || $request->ajax()) {
            $payload = [
                'result' => $result,
                'message' => $message,
                'verification_id' => $verification->id,
                'registration' => $registration ? [
                    'id' => $registration->id,
                    'full_name' => $registration->full_name,
                    'registration_code' => $registration->registration_code,
                ] : null,
                'already_verified' => $result === 'already_verified',
            ];

            // Include a direct print URL for successful verifications so the frontend SweetAlert can use it
            if ($result === 'success') {
                $printParams = ['verification' => $verification->id];
                if (!empty($validated['template_id'])) {
                    $printParams['template_id'] = $validated['template_id'];
                }
                $payload['print_url'] = route('verification.print', $printParams);
            }

            return response()->json($payload);
        }

        return back()->with(
            $result === 'success' ? 'status' : 'error',
            $message
        )->with('verification_id', $verification->id)
            ->with('template_id', $validated['template_id'] ?? null);
    }

    public function print(Request $request, QrVerification $verification)
    {
        // update printing counters and status
        $verification->increment('prints_count');
        $verification->print_status = 'printed';
        $verification->last_printed_at = now();
        $verification->printed_by_id = Auth::id();
        $verification->save();

        $registration = $verification->registration;
        if (!$registration) {
            return back()->with('error', 'Registration not found for this verification.');
        }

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

        return $pdf->stream($registration->registration_code . '-id-card.pdf');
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
}
