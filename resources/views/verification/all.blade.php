@extends('layouts.app')

@section('title', 'All verifications')

@section('content')
    <div class="row g-4 py-3">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h5 class="fw-semibold mb-0">All verifications</h5>
                            <small class="text-muted">Advanced search and filters</small>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <label for="template-id" class="text-muted small mb-0">Print template</label>
                            <select id="template-id" class="form-select form-select-sm" style="width:180px;">
                                @foreach($templates as $template)
                                    <option value="{{ $template->id }}" {{ ($defaultTemplate?->id === $template->id) ? 'selected' : '' }}>
                                        {{ $template->name }}
                                    </option>
                                @endforeach
                            </select>
                            @if(auth()->user()?->isType('report'))
                                <a href="{{ route('print-manager.templates.index') }}" class="btn btn-outline-secondary btn-sm">Manage templates</a>
                            @endif
                            <a href="{{ route('verification.index') }}" class="btn btn-outline-secondary btn-sm">Top recent</a>
                        </div>
                    </div>

                    <form method="GET" class="row g-2 mb-3">
                        <div class="col-md-4">
                            <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search code / name / mobile / payload">
                        </div>

                        <div class="col-md-2">
                            <select name="verifier_id" class="form-select">
                                <option value="">All verifiers</option>
                                @foreach($verifiers as $v)
                                    <option value="{{ $v->id }}" {{ request('verifier_id') == $v->id ? 'selected' : '' }}>{{ $v->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2">
                            <select name="result" class="form-select">
                                <option value="">All results</option>
                                <option value="already_verified" {{ request('result') == 'already_verified' ? 'selected' : '' }}>Already verified</option>
                                <option value="success" {{ request('result') == 'success' ? 'selected' : '' }}>Success</option>
                                <option value="failed" {{ request('result') == 'failed' ? 'selected' : '' }}>Failed</option>
                                <option value="pending" {{ request('result') == 'pending' ? 'selected' : '' }}>Pending</option>
                            </select>
                        </div>

                        <div class="col-md-2">
                            <select name="gate_id" id="gate-filter" class="form-select">
                                <option value="">All gates</option>
                                @foreach($gates as $gate)
                                    <option value="{{ $gate->id }}" {{ request('gate_id') == $gate->id ? 'selected' : '' }}>{{ $gate->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2">
                            <select name="gate_session_id" id="session-filter" class="form-select" data-selected="{{ request('gate_session_id') }}">
                                <option value="">All sessions</option>
                                @foreach($gateSessions as $session)
                                    <option value="{{ $session->id }}" {{ request('gate_session_id') == $session->id ? 'selected' : '' }}>{{ $session->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-2">
                            <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control" placeholder="From">
                        </div>

                        <div class="col-md-2">
                            <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control" placeholder="To">
                        </div>

                        <div class="col-12 text-end mt-2">
                            <button class="btn btn-primary">Filter</button>
                            <a href="{{ route('verification.all') }}" class="btn btn-outline-secondary">Reset</a>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Registration</th>
                                    <th>Verifier</th>
                                    <th>When</th>
                                    <th>Result</th>
                                    <th>Prints</th>
                                    <th>Last printed</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($verifications as $log)
                                    <tr>
                                        <td>
                                            @if ($log->registration)
                                                <strong>{{ $log->registration->registration_code }}</strong><br>
                                                <small class="text-muted">{{ $log->registration->full_name }}</small>
                                            @else
                                                <span class="text-muted">{{ \Illuminate\Support\Str::limit($log->qr_payload, 18) }}</span>
                                            @endif
                                        </td>
                                        <td>{{ $log->verifier?->name ?? '—' }}</td>
                                        <td>{{ $log->verified_at?->format('d M Y H:i') ?? '—' }}</td>
                                        <td>
                                            @php
                                                $badge = 'secondary';
                                                if ($log->result === 'success') $badge = 'success';
                                                elseif ($log->result === 'failed') $badge = 'danger';
                                                elseif ($log->result === 'pending') $badge = 'secondary';
                                                elseif ($log->result === 'already_verified') $badge = 'warning';
                                            @endphp
                                            <span class="badge text-bg-{{ $badge }}">{{ ucfirst(str_replace('_', ' ', $log->result)) }}</span>
                                        </td>
                                        <td>{{ $log->prints_count ?? 0 }}</td>
                                        <td>{{ $log->last_printed_at?->format('d M Y H:i') ?? '—' }}</td>
                                        <td>
                                            @if($log->result === 'success')
                                                <a href="{{ route('verification.print', $log->id) }}" data-print-base="{{ route('verification.print', $log->id) }}" target="_blank" class="btn btn-sm btn-outline-primary print-link">Print ID</a>
                                            @else
                                                <button class="btn btn-sm btn-outline-secondary" disabled>Print ID</button>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center text-muted py-4">No records found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        {{ $verifications->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function() {
            const templateSelect = document.getElementById('template-id');
            const gateSelect = document.getElementById('gate-filter');
            const sessionSelect = document.getElementById('session-filter');

            function updatePrintLinks() {
                document.querySelectorAll('.print-link[data-print-base]').forEach((link) => {
                    const base = link.getAttribute('data-print-base') || link.getAttribute('href');
                    if (!base) return;
                    const templateId = templateSelect?.value;
                    link.setAttribute('href', templateId ? `${base}?template_id=${encodeURIComponent(templateId)}` : base);
                });
            }

            function setSessionOptions(sessions, selectedId) {
                if (!sessionSelect) return;
                sessionSelect.innerHTML = '';
                const allOption = document.createElement('option');
                allOption.value = '';
                allOption.textContent = 'All sessions';
                sessionSelect.appendChild(allOption);

                sessions.forEach((session) => {
                    const option = document.createElement('option');
                    option.value = session.id;
                    option.textContent = session.name;
                    if (String(selectedId) === String(session.id)) {
                        option.selected = true;
                    }
                    sessionSelect.appendChild(option);
                });
            }

            async function loadSessions(gateId, selectedId) {
                if (!sessionSelect) return;
                const query = gateId ? `?gate_id=${encodeURIComponent(gateId)}` : '';
                const response = await fetch(`{{ route('verification.gate.sessions') }}${query}`);
                if (!response.ok) return;
                const sessions = await response.json();
                setSessionOptions(sessions, selectedId);
            }

            if (gateSelect && sessionSelect) {
                const selectedSessionId = sessionSelect.getAttribute('data-selected') || '';
                loadSessions(gateSelect.value || '', selectedSessionId);

                gateSelect.addEventListener('change', () => {
                    loadSessions(gateSelect.value || '', '');
                });
            }

            if (templateSelect) {
                templateSelect.addEventListener('change', updatePrintLinks);
                updatePrintLinks();
            }
        })();
    </script>
@endpush
