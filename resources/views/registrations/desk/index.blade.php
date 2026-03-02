@extends('layouts.app')

@section('title', 'Registration Desk')

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h3 class="fw-semibold mb-1">My registrations</h3>
            <p class="text-muted mb-0">Registrations created from the desk module.</p>
        </div>
        <div>
            <a class="btn btn-primary" href="{{ route('registration.desk.create') }}">
                <i class="bi bi-plus-lg me-1"></i> Create registration
            </a>
            <a class="btn btn-outline-secondary ms-2" href="{{ route('registration.desk.import.index') }}">
                <i class="bi bi-upload me-1"></i> Import CSV
            </a>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <form method="GET" class="row g-2 align-items-end">
                <div class="col-md-3">
                    <label class="form-label">Registration code</label>
                    <input type="text" name="registration_code" value="{{ request('registration_code') }}" class="form-control" placeholder="ID-...">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Full name</label>
                    <input type="text" name="full_name" value="{{ request('full_name') }}" class="form-control" placeholder="Full name">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Mobile</label>
                    <input type="text" name="mobile" value="{{ request('mobile') }}" class="form-control" placeholder="Mobile">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Email</label>
                    <input type="text" name="email" value="{{ request('email') }}" class="form-control" placeholder="Email">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Gate</label>
                    <select name="gate_id" id="filter-gate" class="form-select">
                        <option value="">All gates</option>
                        @foreach($gates ?? [] as $gate)
                            <option value="{{ $gate->id }}" {{ (string) request('gate_id') === (string) $gate->id ? 'selected' : '' }}>
                                {{ $gate->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Session</label>
                    <select name="gate_session_id" id="filter-session" class="form-select">
                        <option value="">All sessions</option>
                        @foreach($gateSessions ?? [] as $session)
                            <option value="{{ $session->id }}"
                                data-gate-id="{{ $session->gate_id }}"
                                {{ (string) request('gate_session_id') === (string) $session->id ? 'selected' : '' }}>
                                {{ $session->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 text-end">
                    <button class="btn btn-primary">Filter</button>
                    <a class="btn btn-outline-secondary" href="{{ route('registration.desk.index') }}">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-end mb-2">
                <a class="btn btn-outline-primary btn-sm" href="{{ route('registration.desk.export', request()->query()) }}">
                    <i class="bi bi-download me-1"></i> Export CSV
                </a>
            </div>
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Registration</th>
                            <th>User</th>
                            <th>Contact</th>
                            <th>Participation</th>
                            <th>Type</th>
                            <th>Gate</th>
                            <th>Session</th>
                            <th>Created</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($registrations as $registration)
                            <tr>
                                <td>
                                    <strong>{{ $registration->registration_code }}</strong><br>
                                    <small class="text-muted">{{ $registration->full_name }}</small>
                                </td>
                                <td>
                                    {{ $registration->createdBy?->name ?? '—' }}<br>
                                    <small class="text-muted">{{ $registration->createdBy?->email ?? '—' }}</small>
                                </td>
                                <td>
                                    {{ $registration->mobile }}<br>
                                    <small class="text-muted">{{ $registration->email ?? '—' }}</small>
                                </td>
                                <td>
                                    {{ $registration->participation_type ?? '—' }}
                                </td>
                                <td>
                                    <span class="badge text-bg-secondary text-uppercase">
                                        {{ str_replace('_', ' ', $registration->registration_type ?? 'manual') }}
                                    </span>
                                </td>
                                <td>
                                    {{ $registration->gate?->name ?? '—' }}
                                </td>
                                <td>
                                    {{ $registration->gateSession?->name ?? '—' }}
                                </td>
                                <td>
                                    <small class="text-muted">{{ $registration->created_at?->format('d M Y H:i') ?? '—' }}</small>
                                </td>
                                <td class="text-end">
                                    <a class="btn btn-sm btn-outline-secondary me-1" href="{{ route('registration.desk.edit', $registration) }}">
                                        Edit
                                    </a>
                                    @if(!$registration->checked_in_at && !$registration->gateScans()->exists())
                                        <form method="POST" action="{{ route('registration.desk.delete', $registration) }}" style="display:inline;" class="delete-form">
                                            @csrf
                                            @method('DELETE')
                                            <button type="button" class="btn btn-sm btn-outline-danger me-1 delete-btn" data-registration-id="{{ $registration->id }}" data-registration-name="{{ $registration->full_name }}">
                                                Delete
                                            </button>
                                        </form>
                                    @else
                                        <button class="btn btn-sm btn-danger" disabled title="{{ $registration->checked_in_at ? 'Cannot delete: Already checked in' : 'Cannot delete: Has gate scan records' }}">
                                            Delete
                                        </button>
                                    @endif
                                    <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#registration-details-{{ $registration->id }}">
                                        View
                                    </button>
                                </td>
                            </tr>

                            <div class="modal fade" id="registration-details-{{ $registration->id }}" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-lg modal-dialog-centered">
                                    <div class="modal-content">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Registration details</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="row g-3">
                                                <div class="col-md-6">
                                                    <div class="text-muted small">Registration code</div>
                                                    <div class="fw-semibold">{{ $registration->registration_code }}</div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="text-muted small">Registration type</div>
                                                    <div class="fw-semibold text-uppercase">{{ str_replace('_', ' ', $registration->registration_type ?? 'manual') }}</div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="text-muted small">Participation type</div>
                                                    <div class="fw-semibold text-uppercase">{{ $registration->participation_type ?? '—' }}</div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="text-muted small">Attending type</div>
                                                    <div class="fw-semibold text-uppercase">{{ $registration->attending_type ?? 'self' }}</div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="text-muted small">Full name</div>
                                                    <div class="fw-semibold">{{ $registration->full_name }}</div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="text-muted small">Gender</div>
                                                    <div class="fw-semibold text-uppercase">{{ $registration->gender ?? '—' }}</div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="text-muted small">Email</div>
                                                    <div class="fw-semibold">{{ $registration->email ?? '—' }}</div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="text-muted small">Mobile</div>
                                                    <div class="fw-semibold">{{ $registration->mobile }}</div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="text-muted small">City</div>
                                                    <div class="fw-semibold">{{ $registration->city ?? '—' }}</div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="text-muted small">State</div>
                                                    <div class="fw-semibold">{{ $registration->state ?? '—' }}</div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="text-muted small">Organization</div>
                                                    <div class="fw-semibold">{{ $registration->organization ?? '—' }}</div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="text-muted small">Organization type</div>
                                                    <div class="fw-semibold text-uppercase">{{ $registration->organization_type ?? '—' }}</div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="text-muted small">Participation type</div>
                                                    <div class="fw-semibold text-uppercase">{{ $registration->participation_type ?? '—' }}</div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="text-muted small">Gate</div>
                                                    <div class="fw-semibold">{{ $registration->gate?->name ?? '—' }}</div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="text-muted small">Session</div>
                                                    <div class="fw-semibold">{{ $registration->gateSession?->name ?? '—' }}</div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="text-muted small">Designation</div>
                                                    <div class="fw-semibold">{{ $registration->designation ?? '—' }}</div>
                                                </div>
                                                <div class="col-md-6">
                                                    <div class="text-muted small">Created at</div>
                                                    <div class="fw-semibold">{{ $registration->created_at?->format('d M Y H:i') ?? '—' }}</div>
                                                </div>
                                                <div class="col-12">
                                                    <hr>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="text-muted small">Invited name</div>
                                                    <div class="fw-semibold">{{ $registration->invited_name ?? '—' }}</div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="text-muted small">Invited mobile</div>
                                                    <div class="fw-semibold">{{ $registration->invited_mobile ?? '—' }}</div>
                                                </div>
                                                <div class="col-md-4">
                                                    <div class="text-muted small">Invited email</div>
                                                    <div class="fw-semibold">{{ $registration->invited_email ?? '—' }}</div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <a href="{{ route('registration.desk.registrations.print', $registration) }}" class="btn btn-outline-primary" target="_blank">Print ID</a>
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted">No registrations found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-2">
                {{ $registrations->links() }}
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function(){
            document.addEventListener('DOMContentLoaded', function(){
                const gateSelect = document.getElementById('filter-gate');
                const sessionSelect = document.getElementById('filter-session');

                function syncSessions() {
                    if (!gateSelect || !sessionSelect) return;
                    const gateId = gateSelect.value;
                    let hasSelected = false;
                    Array.from(sessionSelect.options).forEach(option => {
                        if (!option.value) return;
                        const optionGate = option.dataset.gateId;
                        const visible = !gateId || optionGate === gateId;
                        option.hidden = !visible;
                        if (!visible && option.selected) {
                            option.selected = false;
                        }
                        if (option.selected) {
                            hasSelected = true;
                        }
                    });
                    if (!hasSelected && sessionSelect.value) {
                        sessionSelect.value = '';
                    }
                }

                if (gateSelect) {
                    gateSelect.addEventListener('change', syncSessions);
                }
                syncSessions();
            });
        })();

        // SweetAlert for delete confirmation
        document.querySelectorAll('.delete-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const form = this.closest('.delete-form');
                const registrationName = this.getAttribute('data-registration-name');

                swal({
                    title: 'Confirm Delete',
                    text: `Are you sure you want to delete the registration for ${registrationName}? This action cannot be undone.`,
                    icon: 'warning',
                    buttons: {
                        cancel: {
                            text: 'Cancel',
                            value: null,
                            visible: true,
                            className: 'btn btn-secondary'
                        },
                        confirm: {
                            text: 'Delete',
                            value: true,
                            visible: true,
                            className: 'btn btn-danger'
                        }
                    },
                    dangerMode: true
                }).then(function(isConfirm) {
                    if (isConfirm) {
                        form.submit();
                    }
                });
            });
        });
    </script>
@endpush
