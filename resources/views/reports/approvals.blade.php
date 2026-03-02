@extends('layouts.app')

@section('title', 'Self Registration Approvals')

@section('content')
    <div class="d-flex flex-wrap gap-3 align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">Self Registration Approvals</h3>
            <p class="text-muted mb-0">Pending self registrations waiting for approval.</p>
        </div>
        <div class="ms-auto">
            <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to reports
            </a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form id="approvals-filters" class="row g-2 mb-3">
                <div class="col-md-3">
                    <select name="gate_id" class="form-select">
                        <option value="">-- All gates --</option>
                        @foreach($gates as $gate)
                            <option value="{{ $gate->id }}">{{ $gate->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="gate_session_id" class="form-select">
                        <option value="">-- All sessions --</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <button id="apply-approvals-filters" type="button" class="btn btn-primary w-100">Apply</button>
                </div>
                <div class="col-md-3">
                    <button id="reset-approvals-filters" type="button" class="btn btn-outline-secondary w-100">Reset</button>
                </div>
            </form>

            <div class="table-responsive">
                <table id="approvals-table" class="table table-striped" style="width:100%">
                    <thead>
                        <tr>
                            <th>Registration</th>
                            <th>Contact</th>
                            <th>Organization</th>
                            <th>Gate</th>
                            <th>Session</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

@push('scripts')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <script>
        (function() {
            const approvalsTable = $('#approvals-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route('reports.approvals.data') }}',
                    data: function(d) {
                        $('#approvals-filters').serializeArray().forEach(function(item) {
                            d[item.name] = item.value;
                        });
                    }
                },
                columns: [
                    { data: 'registration', orderable: true, searchable: true },
                    { data: 'contact', orderable: false, searchable: false },
                    { data: 'organization', orderable: true, searchable: true },
                    { data: 'gate', orderable: true, searchable: true },
                    { data: 'session', orderable: true, searchable: true },
                    { data: 'created_at', orderable: true, searchable: false },
                    { data: 'actions', orderable: false, searchable: false },
                ],
                order: [[5, 'desc']],
                createdRow: function(row, data, dataIndex) {
                    $('td', row).eq(0).html(data.registration);
                    $('td', row).eq(1).html(data.contact);
                    $('td', row).eq(2).html(data.organization);
                    $('td', row).eq(6).html(data.actions);
                }
            });

            // Handle gate selection to update sessions
            $('select[name="gate_id"]').on('change', function() {
                const gateId = $(this).val();
                const sessionSelect = $('select[name="gate_session_id"]');
                
                if (!gateId) {
                    sessionSelect.html('<option value="">-- All sessions --</option>').prop('disabled', true);
                    return;
                }
                
                sessionSelect.prop('disabled', true);
                
                fetch(`/api/gates/${gateId}/sessions`, {
                    headers: { 'Accept': 'application/json' }
                })
                .then(r => r.json())
                .then(data => {
                    let html = '<option value="">-- All sessions --</option>';
                    if (data.sessions && Array.isArray(data.sessions)) {
                        data.sessions.forEach(session => {
                            html += `<option value="${session.id}">${session.name}</option>`;
                        });
                    }
                    sessionSelect.html(html).prop('disabled', false);
                })
                .catch(() => {
                    sessionSelect.html('<option value="">-- All sessions --</option>').prop('disabled', false);
                });
            });

            $('#apply-approvals-filters').on('click', function(e) {
                e.preventDefault();
                approvalsTable.ajax.reload();
            });

            $('#reset-approvals-filters').on('click', function(e) {
                e.preventDefault();
                $('#approvals-filters')[0].reset();
                approvalsTable.ajax.reload();
            });

            $(document).on('submit', '#approvals-table form', function() {
                setTimeout(function() {
                    approvalsTable.ajax.reload();
                }, 400);
            });
        })();
    </script>
@endpush
@endsection
