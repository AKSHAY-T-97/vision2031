<?php

namespace App\Http\Controllers;

use App\Models\Gate;
use App\Models\GateSession;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class GateController extends Controller
{
    public function __construct()
    {
    }
    public function index()
    {
        $gates = Gate::orderBy('created_at', 'desc')->get();
        return view('gates.index', compact('gates'));
    }

    public function edit(Gate $gate)
    {
        $sessions = $gate->sessions()->orderBy('start_at')->get();
        $statusOptions = GateSession::statusOptions();

        return view('gates.edit', compact('gate', 'sessions', 'statusOptions'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'unique:gates,code'],
            'description' => ['nullable', 'string'],
            'scan_from' => ['nullable', 'date'],
            'scan_to' => ['nullable', 'date'],
            'once_per_qr' => ['nullable', 'boolean'],
            'sessions' => ['nullable', 'array'],
            'sessions.*.name' => ['nullable', 'string', 'max:255'],
            'sessions.*.start_at' => ['nullable', 'date'],
            'sessions.*.end_at' => ['nullable', 'date'],
            'sessions.*.status' => ['nullable', Rule::in(GateSession::STATUSES)],
            'sessions.*.registration_limit' => ['nullable', 'integer', 'min:0'],
            'sessions.*.entry_limit' => ['nullable', 'integer', 'min:0'],
        ]);

        // Normalize once_per_qr to a boolean (true/false)
        $validated['once_per_qr'] = $request->boolean('once_per_qr');

        $sessions = $validated['sessions'] ?? [];
        unset($validated['sessions']);

        $gate = Gate::create($validated);

        // Create sessions if provided
        foreach ($sessions as $s) {
            if (empty($s) || (empty($s['start_at']) && empty($s['end_at']) && empty($s['name']))) {
                continue;
            }
            $gate->sessions()->create([
                'name' => $s['name'] ?? null,
                'start_at' => $s['start_at'] ?? null,
                'end_at' => $s['end_at'] ?? null,
                'status' => $s['status'] ?? GateSession::STATUS_SCHEDULED,
                'registration_limit' => $s['registration_limit'] ?? null,
                'entry_limit' => $s['entry_limit'] ?? null,
            ]);
        }

        return back()->with('status', 'Gate created successfully.');
    }

    public function update(Request $request, Gate $gate)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'unique:gates,code,' . $gate->id],
            'description' => ['nullable', 'string'],
            'scan_from' => ['nullable', 'date'],
            'scan_to' => ['nullable', 'date'],
            'once_per_qr' => ['nullable', 'boolean'],
        ]);

        $validated['once_per_qr'] = $request->boolean('once_per_qr');

        $gate->update($validated);

        return redirect()->route('gates.index')->with('status', 'Gate updated.');
    }

    public function destroy(Gate $gate)
    {
        $gate->delete();
        return back()->with('status', 'Gate deleted (soft).');
    }

    // Sessions CRUD
    public function storeSession(Request $request, Gate $gate)
    {
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'start_at' => ['nullable', 'date'],
            'end_at' => ['nullable', 'date'],
            'status' => ['nullable', Rule::in(GateSession::STATUSES)],
            'registration_limit' => ['nullable', 'integer', 'min:0'],
            'entry_limit' => ['nullable', 'integer', 'min:0'],
        ]);

        $gate->sessions()->create([
            'name' => $validated['name'] ?? null,
            'start_at' => $validated['start_at'] ?? null,
            'end_at' => $validated['end_at'] ?? null,
            'status' => $validated['status'] ?? GateSession::STATUS_SCHEDULED,
            'registration_limit' => $validated['registration_limit'] ?? null,
            'entry_limit' => $validated['entry_limit'] ?? null,
        ]);
        return back()->with('status', 'Session added.');
    }

    public function updateSession(Request $request, Gate $gate, $sessionId)
    {
        $session = $gate->sessions()->where('id', $sessionId)->firstOrFail();
        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'start_at' => ['nullable', 'date'],
            'end_at' => ['nullable', 'date'],
            'status' => ['nullable', Rule::in(GateSession::STATUSES)],
            'registration_limit' => ['nullable', 'integer', 'min:0'],
            'entry_limit' => ['nullable', 'integer', 'min:0'],
        ]);
        $session->update([
            'name' => $validated['name'] ?? null,
            'start_at' => $validated['start_at'] ?? null,
            'end_at' => $validated['end_at'] ?? null,
            'status' => $validated['status'] ?? GateSession::STATUS_SCHEDULED,
            'registration_limit' => $validated['registration_limit'] ?? null,
            'entry_limit' => $validated['entry_limit'] ?? null,
        ]);
        return back()->with('status', 'Session updated.');
    }

    public function destroySession(Gate $gate, $sessionId)
    {
        $session = $gate->sessions()->where('id', $sessionId)->firstOrFail();
        $session->delete();
        return back()->with('status', 'Session deleted (soft).');
    }

    /**
     * API endpoint to get sessions for a gate in JSON format
     */
    public function sessionsJson(Gate $gate)
    {
        $sessions = $gate->sessions()->orderBy('name')->get(['id', 'name']);
        return response()->json(['sessions' => $sessions]);
    }

}
