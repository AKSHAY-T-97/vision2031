<?php

namespace App\Http\Controllers;

use App\Models\Gate;
use App\Models\GateScan;
use App\Models\GateSession;
use App\Models\Activity;
use App\Models\ParticipationType;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Http\Request;

class GateScanController extends Controller
{
    public function scanView(Request $request, Gate $gate)
    {
        $sessions = $gate->sessions()
            ->where('status', GateSession::STATUS_LIVE)
            ->orderBy('start_at')
            ->get();

        $activities = Activity::orderBy('name')->get();

        $recentScans = GateScan::with(['registration', 'session', 'activity'])
            ->where('gate_id', $gate->id)
            ->where('verifier_id', $request->user()->id)
            ->orderByDesc('scanned_at')
            ->take(20)
            ->get();

        return view('gates.scan', compact('gate', 'sessions', 'activities', 'recentScans'));
    }

    public function scan(Request $request, Gate $gate)
    {
        $validated = $request->validate([
            'payload' => ['required', 'string'],
            'session_id' => ['required', 'exists:gate_sessions,id'],
            'activity_id' => ['required', 'exists:activities,id'],
        ]);

        $payload = $validated['payload'];
        $sessionId = $validated['session_id'] ?? null;
        $activityId = $validated['activity_id'] ?? null;

        $registration = Registration::where('qr_payload', $payload)
            ->orWhere('registration_code', $payload)
            ->orWhere('mobile', $payload)
            ->first();

        if (!$registration) {
            // Optionally record failed attempts since registration_id is nullable
            GateScan::create([
                'gate_id' => $gate->id,
                'registration_id' => null,
                'verifier_id' => $request->user()->id,
                'activity_id' => $activityId,
                'qr_payload' => $payload,
                'result' => 'failed',
                'notes' => 'No registration matched this code.',
                'scanned_at' => now(),
            ]);

            return response()->json([
                'result' => 'failed',
                'message' => 'No registration matched the scanned code.',
            ], 200);
        }

        // Determine session: prefer provided session_id, otherwise find an active session
        $session = null;
        if ($sessionId) {
            $session = $gate->sessions()
                ->where('id', $sessionId)
                ->where('status', GateSession::STATUS_LIVE)
                ->first();

            if (!$session) {
                return response()->json([
                    'result' => 'no_session',
                    'message' => 'Selected session is not live anymore. Please pick an active session.',
                ], 422);
            }
        }

        if (!$session) {
            // try to auto-detect active session by time
            $session = $gate->sessions()
                ->where('status', GateSession::STATUS_LIVE)
                ->where('start_at', '<=', now())
                ->where('end_at', '>=', now())
                ->first();
        }

        if (!$session) {
            return response()->json([
                'result' => 'no_session',
                'message' => 'No session selected or active for this gate. Please choose a session to scan under.',
            ], 422);
        }

        $allSessionAccess = false;
        if ($registration->participation_type) {
            $allSessionAccess = (bool) ParticipationType::where('slug', $registration->participation_type)
                ->value('all_session_access');
        }

        $priorityAccess = (bool) ($registration->is_priority ?? false);

        if (!$allSessionAccess && !$priorityAccess && $registration->gate_session_id && (int) $registration->gate_session_id !== (int) $session->id) {
            return response()->json([
                'result' => 'session_mismatch',
                'message' => 'This registration is not valid for the selected session.',
            ], 422);
        }

        if (!empty($session->entry_limit)) {
            $entryCount = GateScan::where('gate_id', $gate->id)
                ->where('gate_session_id', $session->id)
                ->where('result', 'success')
                ->count();

            if ($entryCount >= (int) $session->entry_limit) {
                return response()->json([
                    'result' => 'entry_limit_reached',
                    'message' => 'Entry limit reached for this session.',
                ], 422);
            }
        }

        // Check if already scanned for this activity and gate.once_per_qr is true
        if ($gate->once_per_qr) {
            $exists = GateScan::where('gate_id', $gate->id)
                ->where('gate_session_id', $session->id)
                ->where('activity_id', $activityId)
                ->where('registration_id', $registration->id)
                ->where('result', 'success')
                ->exists();

            if ($exists) {
                // Log the duplicate attempt for audit purposes
            GateScan::create([
                'gate_id' => $gate->id,
                'gate_session_id' => $session->id,
                'registration_id' => $registration->id,
                'verifier_id' => $request->user()->id,
                'activity_id' => $activityId,
                'qr_payload' => $payload,
                'result' => 'already_scanned',
                'notes' => 'Duplicate scan attempt blocked by gate once_per_qr setting.',
                'scanned_at' => now(),
            ]);

                return response()->json([
                    'result' => 'already_scanned',
                    'message' => 'This QR has already been scanned for this activity.',
                    'registration' => [
                        'id' => $registration->id,
                        'full_name' => $registration->full_name,
                        'registration_code' => $registration->registration_code,
                    ],
                ], 200);
            }
        }

        $scan = GateScan::create([
            'gate_id' => $gate->id,
            'gate_session_id' => $session->id,
            'registration_id' => $registration->id,
            'verifier_id' => $request->user()->id,
            'activity_id' => $activityId,
            'qr_payload' => $payload,
            'result' => 'success',
            'scanned_at' => now(),
        ]);

        return response()->json([
            'result' => 'success',
            'message' => "Scanned {$registration->full_name} ({$registration->registration_code}).",
            'scan_id' => $scan->id,
            'registration' => [
                'id' => $registration->id,
                'full_name' => $registration->full_name,
                'registration_code' => $registration->registration_code,
            ],
        ], 200);
    }

    public function history(Request $request, Gate $gate)
    {
        $gates = Gate::orderBy('name')->get();
        $sessions = $gate->sessions()->orderByDesc('start_at')->get();
        $activities = Activity::orderBy('name')->get();

        $sessionId = $request->input('session_id');
        if ($sessionId && !$sessions->firstWhere('id', (int) $sessionId)) {
            $sessionId = null;
        }
        $activityId = $request->input('activity_id');
        if ($activityId && !$activities->firstWhere('id', (int) $activityId)) {
            $activityId = null;
        }

        $baseQuery = GateScan::where('gate_id', $gate->id)
            ->where('verifier_id', $request->user()->id);
        if ($sessionId) {
            $baseQuery->where('gate_session_id', $sessionId);
        }
        if ($activityId) {
            $baseQuery->where('activity_id', $activityId);
        }

        $stats = [
            'total' => (clone $baseQuery)->count(),
            'success' => (clone $baseQuery)->where('result', 'success')->count(),
            'already_scanned' => (clone $baseQuery)->where('result', 'already_scanned')->count(),
            'failed' => (clone $baseQuery)->where('result', 'failed')->count(),
        ];

        return view('gates.history', compact('gate', 'gates', 'sessions', 'activities', 'sessionId', 'activityId', 'stats'));
    }

    public function historyData(Request $request, Gate $gate)
    {
        $query = GateScan::with(['registration', 'session', 'activity'])
            ->where('gate_id', $gate->id)
            ->where('verifier_id', $request->user()->id);
        if ($request->filled('session_id') && $gate->sessions()->where('id', $request->session_id)->exists()) {
            $query->where('gate_session_id', $request->session_id);
        }
        if ($request->filled('activity_id') && Activity::where('id', $request->activity_id)->exists()) {
            $query->where('activity_id', $request->activity_id);
        }

        $search = $request->input('search.value');
        if ($search) {
            $query->where(function ($sub) use ($search) {
                $sub->where('qr_payload', 'like', "%{$search}%")
                    ->orWhereHas('registration', function ($r) use ($search) {
                        $r->where('registration_code', 'like', "%{$search}%")
                            ->orWhere('full_name', 'like', "%{$search}%")
                            ->orWhere('mobile', 'like', "%{$search}%");
                    })
                    ->orWhereHas('session', function ($s) use ($search) {
                        $s->where('name', 'like', "%{$search}%");
                    })
                    ->orWhereHas('activity', function ($a) use ($search) {
                        $a->where('name', 'like', "%{$search}%");
                    });
            });
        }

        $draw = (int) $request->input('draw', 1);
        $start = (int) $request->input('start', 0);
        $length = (int) $request->input('length', 25);

        $recordsTotal = GateScan::where('gate_id', $gate->id)
            ->where('verifier_id', $request->user()->id)
            ->count();
        $recordsFiltered = $query->count();

        $rows = $query->orderBy('scanned_at', 'desc')->skip($start)->take($length)->get();

        $data = $rows->map(function ($scan) {
            return [
                'registration' => $scan->registration
                    ? '<strong>' . e($scan->registration->registration_code) . '</strong><br><small class="text-muted">' . e($scan->registration->full_name) . '</small>'
                    : '<span class="text-muted">—</span>',
                'session' => e($scan->session?->name ?? '—'),
                'activity' => e($scan->activity?->name ?? '—'),
                'scanned_at' => $scan->scanned_at?->format('Y-m-d H:i') ?? '',
                'result' => e(ucfirst(str_replace('_', ' ', $scan->result))),
                'payload' => e(\Illuminate\Support\Str::limit($scan->qr_payload, 24)),
            ];
        });

        return response()->json([
            'draw' => $draw,
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $data,
        ]);
    }

    public function all(Request $request)
    {
        $request->validate([
            'q' => ['nullable', 'string'],
            'gate_id' => ['nullable', 'exists:gates,id'],
            'session_id' => ['nullable', 'exists:gate_sessions,id'],
            'activity_id' => ['nullable', 'exists:activities,id'],
            'scanner_id' => ['nullable', 'exists:users,id'],
            'result' => ['nullable', 'in:pending,success,failed,already_scanned'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        $query = GateScan::with(['registration', 'scanner', 'gate', 'session', 'activity'])->latest();
        $this->applyFilters($query, $request);

        $gates = Gate::orderBy('name')->get();
        $scanners = User::where('user_type', 'scanner')
            ->where('status', User::STATUS_ACTIVE)
            ->orderBy('name')
            ->get();
        $sessions = GateSession::orderBy('start_at')->get();
        $activities = Activity::orderBy('name')->get();

        $statsQuery = GateScan::query();
        $this->applyFilters($statsQuery, $request);
        $stats = [
            'total' => $statsQuery->count(),
            'success' => (clone $statsQuery)->where('result', 'success')->count(),
            'already_scanned' => (clone $statsQuery)->where('result', 'already_scanned')->count(),
            'failed' => (clone $statsQuery)->where('result', 'failed')->count(),
        ];

        // If requesting JSON (DataTables), return server-side response
        if ($request->wantsJson() || $request->ajax()) {
            $draw = (int) $request->input('draw', 1);
            $start = (int) $request->input('start', 0);
            $length = (int) $request->input('length', 25);

            $recordsTotal = GateScan::count();
            $recordsFiltered = $query->count();

            $rows = $query->orderBy('scanned_at', 'desc')->skip($start)->take($length)->get();

            $data = $rows->map(function ($s) {
                return [
                    'gate' => e($s->gate->name ?? '—'),
                    'session' => e($s->session?->name ?? ''),
                    'activity' => e($s->activity?->name ?? ''),
                    'registration' => $s->registration ? '<strong>' . e($s->registration->registration_code) . '</strong><br><small class="text-muted">' . e($s->registration->full_name) . '</small>' : e(\Illuminate\Support\Str::limit($s->qr_payload, 18)),
                    'scanner' => e($s->scanner?->name ?? '—'),
                    'scanned_at' => $s->scanned_at?->format('Y-m-d H:i') ?? '',
                    'result' => e($s->result),
                ];
            });

            return response()->json([
                'draw' => $draw,
                'recordsTotal' => $recordsTotal,
                'recordsFiltered' => $recordsFiltered,
                'data' => $data,
            ]);
        }

        $scans = $query->paginate(25)->withQueryString();

        return view('gates.all', compact('scans', 'gates', 'scanners', 'sessions', 'activities', 'stats'));
    }

    public function stats(Request $request)
    {
        $request->validate([
            'q' => ['nullable', 'string'],
            'gate_id' => ['nullable', 'exists:gates,id'],
            'session_id' => ['nullable', 'exists:gate_sessions,id'],
            'activity_id' => ['nullable', 'exists:activities,id'],
            'scanner_id' => ['nullable', 'exists:users,id'],
            'result' => ['nullable', 'in:pending,success,failed,already_scanned'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date'],
        ]);

        $query = GateScan::query();
        $this->applyFilters($query, $request);

        return response()->json([
            'total' => $query->count(),
            'success' => (clone $query)->where('result', 'success')->count(),
            'already_scanned' => (clone $query)->where('result', 'already_scanned')->count(),
            'failed' => (clone $query)->where('result', 'failed')->count(),
        ]);
    }

    private function applyFilters($query, Request $request)
    {
        if ($request->filled('q')) {
            $q = $request->q;
            $query->where(function ($sub) use ($q) {
                $sub->where('qr_payload', 'like', "%{$q}%")
                    ->orWhereHas('registration', function ($r) use ($q) {
                        $r->where('registration_code', 'like', "%{$q}%")
                            ->orWhere('full_name', 'like', "%{$q}%")
                            ->orWhere('mobile', 'like', "%{$q}%");
                    });
            });
        }

        if ($request->filled('gate_id')) {
            $query->where('gate_id', $request->gate_id);
        }

        if ($request->filled('session_id')) {
            $query->where('gate_session_id', $request->session_id);
        }

        if ($request->filled('activity_id')) {
            $query->where('activity_id', $request->activity_id);
        }

        if ($request->filled('scanner_id')) {
            $query->where('verifier_id', $request->scanner_id);
        }

        if ($request->filled('result')) {
            $query->where('result', $request->result);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('scanned_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('scanned_at', '<=', $request->date_to);
        }
    }

    /**
     * Export gate scans as CSV according to filters.
     */
    public function export(Request $request)
    {
        $fileName = 'gate_scans-' . now()->format('Ymd_His') . '.csv';

        $query = GateScan::with(['gate', 'registration', 'scanner', 'session', 'activity']);

        if ($request->filled('gate_id')) {
            $query->where('gate_id', $request->gate_id);
        }

        if ($request->filled('session_id')) {
            $query->where('gate_session_id', $request->session_id);
        }

        if ($request->filled('activity_id')) {
            $query->where('activity_id', $request->activity_id);
        }

        if ($request->filled('result')) {
            $query->where('result', $request->result);
        }

        if ($request->filled('scanner_id')) {
            $query->where('verifier_id', $request->scanner_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('scanned_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('scanned_at', '<=', $request->date_to);
        }

        $rows = $query->orderBy('scanned_at', 'desc')->get();

        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => "attachment; filename=\"{$fileName}\"",
        ];

        $callback = function () use ($rows) {
            $handle = fopen('php://output', 'w');
            fputcsv($handle, ['Gate', 'Session', 'Activity', 'Registration Code', 'Name', 'Scanner', 'Result', 'Scanned At', 'Payload']);

            foreach ($rows as $r) {
                fputcsv($handle, [
                    $r->gate?->name ?? '',
                    $r->session?->name ?? '',
                    $r->activity?->name ?? '',
                    $r->registration?->registration_code ?? '',
                    $r->registration?->full_name ?? '',
                    $r->scanner?->name ?? '',
                    $r->result,
                    optional($r->scanned_at)->format('Y-m-d H:i'),
                    $r->qr_payload,
                ]);
            }

            fclose($handle);
        };

        return response()->stream($callback, 200, $headers);
    }
}
