@extends('layouts.app')

@section('title', 'Advanced verification')

@section('content')
    <div class="row">
        <div class="col-lg-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h5 class="fw-semibold mb-1">Advanced verification</h5>
                            <small class="text-muted">Search by mobile, name, or registration code and verify the attendee.</small>
                            <div class="mt-2">
                                <strong>Current selection:</strong>
                                <span id="gate-session-display" class="text-muted">No gate/session selected</span>
                            </div>
                        </div>
                        <a href="{{ route('verification.index') }}" class="btn btn-outline-secondary btn-sm">Back to scanner</a>
                    </div>

                    {{-- @if(session('status'))
                        <div class="alert alert-success">{{ session('status') }}</div>
                    @endif --}}
                    {{-- @if(session('error'))
                        <div class="alert alert-danger">{{ session('error') }}</div>
                    @endif --}}

                    <form method="GET" class="row g-2 align-items-end mb-3">
                        <div class="col-md-5">
                            <label class="form-label">Mobile / Name / Registration code</label>
                            <input type="text" name="q" value="{{ $query }}" class="form-control" placeholder="Enter mobile, name, or code">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label">Registration ID</label>
                            <input type="text" name="registration_id" value="{{ $registrationId ?? '' }}" class="form-control" placeholder="Enter ID">
                        </div>
                        <div class="col-md-2">
                            <button class="btn btn-primary w-100">Search</button>
                        </div>
                        <div class="col-md-2 text-md-end">
                            <a class="btn btn-outline-secondary w-100" href="{{ route('verification.mobile') }}">Reset</a>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Registration</th>
                                    <th>Mobile</th>
                                    <th>Approval</th>
                                    <th>Checked in</th>
                                    <th>Type</th>
                                    <th>Id</th>
                                    <th>Gate/Session</th>
                                    <th class="text-end">Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($results as $registration)
                                    <tr data-gate-id="{{ $registration->gate_id }}"
                                        data-session-id="{{ $registration->gate_session_id }}"
                                        data-all-session-access="{{ ($allSessionAccessMap[$registration->participation_type] ?? false) ? '1' : '0' }}"
                                        data-priority-access="{{ $registration->is_priority ? '1' : '0' }}"
                                        data-name="{{ $registration->full_name }}"
                                        data-registration-id="{{ $registration->id }}">
                                        <td>
                                            <strong>{{ $registration->registration_code }}</strong><br>
                                            <small class="text-muted">{{ $registration->full_name }}</small>
                                        </td>
                                        <td>{{ $registration->mobile ?? '—' }}</td>
                                        <td>
                                            <span class="badge text-bg-{{ ($registration->approval_status ?? 'approved') === 'approved' ? 'success' : 'warning' }}">
                                                {{ ucfirst($registration->approval_status ?? 'approved') }}
                                            </span>
                                        </td>
                                        <td>{{ $registration->checked_in_at ? 'Yes' : 'No' }}</td>
                                        <td>
                                            {{ $registration->participation_type ?? '-' }}
                                            @if(($allSessionAccessMap[$registration->participation_type] ?? false))
                                                <span class="badge text-bg-info ms-2">All-session access</span>
                                            @endif
                                            @if($registration->is_priority)
                                                <span class="badge text-bg-warning ms-2">Priority</span>
                                            @endif
                                        </td>
                                        <td>{{ $registration->id ?? '-' }}</td>
                                        <td>
                                            {{ $registration->gate?->name ?? '—' }}
                                            <br>
                                            <small class="text-muted">{{ $registration->gateSession?->name ?? '—' }}</small>
                                            <div class="text-warning small mt-1 session-mismatch-hint d-none">
                                                Registered for a different session.
                                            </div>
                                        </td>
                                        <td class="text-end">
                                            @if(($registration->approval_status ?? 'approved') === 'approved')
                                                <div class="d-flex justify-content-end gap-2">
                                                    <a class="btn btn-sm btn-outline-secondary" target="_blank" href="{{ route('verification.registrations.print', $registration) }}">
                                                        Print ID
                                                    </a>
                                                    <form method="POST" action="{{ route('verification.verify-registration', $registration) }}" onsubmit="return confirmVerifySubmit(this);">
                                                        @csrf
                                                        <input type="hidden" name="payload" value="{{ $query }}">
                                                        <button class="btn btn-sm btn-success verify-btn" type="submit">Verify</button>
                                                    </form>
                                                </div>
                                            @else
                                                <button class="btn btn-sm btn-outline-secondary" disabled>Not approved</button>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">No registrations found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert2/11.10.8/sweetalert2.all.min.js" integrity="sha512-9L5q6X0H9z7+gG9sQm2z+2Xy0f9f0p2i1dYc0b7Cq8o5Qn9sYx1+0F1o5e7d4g0s6b0k7y1m8gq0w7yq7fGv5w==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <!-- SweetAlert2 (local, avoids CDN failures) -->
    <script src="{{ asset('sweetalert2.all.min.js') }}"></script>
    <script>
        function confirmVerifySubmit(form) {
            const btn = form?.querySelector('.verify-btn');
            if (btn?.disabled) {
                return false;
            }
            const row = form.closest('tr');
            const name = row?.getAttribute('data-name') || 'Unknown';
            const regId = row?.getAttribute('data-registration-id');
            const idText = regId ? `ID No: ${regId}` : 'ID No: —';
            const message = `${name}\n${idText}\n\nDo you want to verify this registration?`;

            if (typeof Swal !== 'undefined' && Swal?.fire) {
                Swal.fire({
                    icon: 'question',
                    title: 'Confirm verification',
                    text: message,
                    showCancelButton: true,
                    confirmButtonText: 'Verify',
                    cancelButtonText: 'Cancel',
                    reverseButtons: true,
                }).then((result) => {
                    if (result?.isConfirmed) {
                        form.submit();
                    }
                });
                return false;
            }

            return window.confirm(message);
        }

        (function(){
            function getSwal() {
                if (typeof Swal !== 'undefined' && Swal?.fire) {
                    return Swal;
                }
                return null;
            }

            function confirmVerify(name, id) {
                const displayName = name || 'Unknown';
                const idText = id ? `ID No: ${id}` : 'ID No: —';
                const swal = getSwal();
                if (swal) {
                    return swal.fire({
                        icon: 'question',
                        title: 'Confirm verification',
                        text: `${displayName}\n${idText}\n\nDo you want to verify this registration?`,
                        showCancelButton: true,
                        confirmButtonText: 'Verify',
                        cancelButtonText: 'Cancel',
                        reverseButtons: true,
                    });
                }
                const ok = window.confirm(`${displayName}\n${idText}\n\nDo you want to verify this registration?`);
                return Promise.resolve({ isConfirmed: ok });
            }

            document.addEventListener('DOMContentLoaded', function() {
                const gateSessionDisplay = document.getElementById('gate-session-display');
                let selectedGateId = sessionStorage.getItem('verification_gate_id');
                let selectedSessionId = sessionStorage.getItem('verification_session_id');
                const gates = @json($gates ?? []);

                function updateDisplay() {
                    selectedGateId = sessionStorage.getItem('verification_gate_id');
                    selectedSessionId = sessionStorage.getItem('verification_session_id');
                    if (!selectedGateId || !selectedSessionId) {
                        if (gateSessionDisplay) {
                            gateSessionDisplay.textContent = 'No gate/session selected. Please set it in the scanner.';
                        }
                        return;
                    }

                    const selectedGate = gates.find(g => g.id == selectedGateId);
                    if (!selectedGate) {
                        gateSessionDisplay.textContent = 'Selected gate not found.';
                        return;
                    }

                    gateSessionDisplay.textContent = `Gate: ${selectedGate.name} | Session: Loading...`;
                    fetch(`{{ route('verification.gate.sessions') }}?gate_id=${selectedGateId}`)
                        .then(r => r.json())
                        .then(sessions => {
                            const session = sessions.find(s => s.id == selectedSessionId);
                            if (session) {
                                gateSessionDisplay.textContent = `Gate: ${selectedGate.name} | Session: ${session.name}`;
                            } else {
                                gateSessionDisplay.textContent = `Gate: ${selectedGate.name} | Session: Not found`;
                            }
                        })
                        .catch(() => {
                            gateSessionDisplay.textContent = `Gate: ${selectedGate.name} | Session: Error`;
                        });
                }

                function applySessionGuard() {
                    selectedGateId = sessionStorage.getItem('verification_gate_id');
                    selectedSessionId = sessionStorage.getItem('verification_session_id');
                    const rows = document.querySelectorAll('tbody tr[data-session-id]');
                    rows.forEach(row => {
                        const rowGateId = row.getAttribute('data-gate-id');
                        const rowSessionId = row.getAttribute('data-session-id');
                        const allSessionAccess = row.getAttribute('data-all-session-access') === '1';
                        const priorityAccess = row.getAttribute('data-priority-access') === '1';
                        const verifyBtn = row.querySelector('.verify-btn');
                        const mismatchHint = row.querySelector('.session-mismatch-hint');

                        if (!verifyBtn) return;

                        if (!selectedSessionId || !selectedGateId) {
                            verifyBtn.disabled = true;
                            verifyBtn.title = 'Select gate/session in the scanner first.';
                            mismatchHint?.classList.remove('d-none');
                            if (mismatchHint) {
                                mismatchHint.textContent = 'Select gate/session in the scanner to verify.';
                            }
                            return;
                        }

                        if (allSessionAccess || priorityAccess || (rowGateId && rowSessionId &&
                            String(rowGateId) === String(selectedGateId) &&
                            String(rowSessionId) === String(selectedSessionId))) {
                            verifyBtn.disabled = false;
                            verifyBtn.title = '';
                            mismatchHint?.classList.add('d-none');
                        } else {
                            verifyBtn.disabled = true;
                            verifyBtn.title = 'Registered for a different session. Change gate/session to verify.';
                            mismatchHint?.classList.remove('d-none');
                            if (mismatchHint) {
                                mismatchHint.textContent = 'Registered for a different session.';
                            }
                        }
                    });
                }

                updateDisplay();
                applySessionGuard();

                window.addEventListener('storage', function(e) {
                    if (e.key === 'verification_gate_id' || e.key === 'verification_session_id') {
                        updateDisplay();
                        applySessionGuard();
                    }
                });

                // form submit handled by inline confirmVerifySubmit
            });
        })();
    </script>
@endpush
