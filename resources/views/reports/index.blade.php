@extends('layouts.app')

@section('title', 'Registration intelligence')

@section('content')
    <div class="d-flex flex-wrap gap-3 align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">Registration Intelligence</h3>
            <p class="text-muted mb-0">Live status.</p>
        </div>
        <div class="ms-auto d-flex flex-wrap align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
                {{-- <label for="template-id" class="text-muted small mb-0">Print template</label> --}}
                <select id="template-id" class="form-select form-select" style="width:200px;">
                    @foreach($templates as $template)
                        <option value="{{ $template->id }}" {{ ($defaultTemplate?->id === $template->id) ? 'selected' : '' }}>
                            {{ $template->name }}
                        </option>
                    @endforeach
                </select>
                <a href="{{ route('print-manager.templates.index') }}" class="btn btn-secondary ">Manage templates</a>
            </div>
            {{-- <a href="{{ route('reports.export', request()->query()) }}" class="btn btn-primary">
                <i class="bi bi-download me-1"></i> Export CSV
            </a> --}}
            <a href="{{ route('reports.approvals.index') }}" class="btn btn-primary ms-2">
                <i class="bi bi-check2-square me-1"></i> Registration Approvals
            </a>
            <a href="{{ route('reports.approved.index') }}" class="btn btn-primary ms-2">
                <i class="bi bi-check-circle me-1"></i> Approved Registrations
            </a>
            <a href="{{ route('reports.keys.index') }}" class="btn btn-primary ms-2">
                <i class="bi bi-key me-1"></i> Registration Keys
            </a>
            <a href="{{ route('reports.undelivered.index') }}" class="btn btn-primary ms-2">
                <i class="bi bi-file-earmark-text me-1"></i> Undelivered Numbers
            </a>
            <a href="{{ route('reports.public-interest.index') }}" class="btn btn-primary ms-2">
                <i class="bi bi-person-lines-fill me-1"></i> Public Interest
            </a>
            <a href="{{ route('invitation-keys.index') }}" class="btn btn-primary ms-2">
                <i class="bi bi-envelope-plus me-1"></i>Invitations by Key
            </a>
            {{-- <a href="{{ route('invitations.all') }}" class="btn btn-outline-primary ms-2">
                <i class="bi bi-people me-1"></i>invitations by link
            </a> --}}
        </div>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card text-bg-primary">
                <div class="card-body">
                    <p class="mb-1 text-uppercase small">Total registrations</p>
                    <h3 class="mb-0">{{ $stats['total'] }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-bg-success">
                <div class="card-body">
                    <p class="mb-1 text-uppercase small">Checked in</p>
                    <h3 class="mb-0">{{ $stats['checked_in'] }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card text-bg-warning">
                <div class="card-body">
                    <p class="mb-1 text-uppercase small">Awaiting arrival</p>
                    <h3 class="mb-0">{{ $stats['pending'] }}</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h3>Confirmed Registrations</h3>
            <hr>
            <form id="report-filters" class="row g-3 mb-3">
                <div class="col-md-3">
                    <input type="text" name="registration_code" value="" class="form-control" placeholder="Registration code">
                </div>
                <div class="col-md-3">
                    <input type="text" name="full_name" value="" class="form-control" placeholder="Full name">
                </div>
                <div class="col-md-3">
                    <input type="text" name="mobile" value="" class="form-control" placeholder="Mobile">
                </div>
                <div class="col-md-3">
                    <input type="text" name="email" value="" class="form-control" placeholder="Email">
                </div>

                <div class="col-md-3">
                    <input type="text" name="organization" value="" class="form-control" placeholder="Organization">
                </div>
                <div class="col-md-3">
                    <input type="text" name="designation" value="" class="form-control" placeholder="Designation">
                </div>
                <div class="col-md-2">
                    <input type="text" name="city" value="" class="form-control" placeholder="City">
                </div>
                <div class="col-md-2">
                    <select name="checked_in" class="form-select">
                        <option value="">Any status</option>
                        <option value="yes">Checked in</option>
                        <option value="no">Awaiting</option>
                    </select>
                </div>
                {{-- <div class="col-md-2">
                    <select name="category_id" class="form-select">
                        <option value="">All categories</option>
                        @foreach($categories as $c)
                            <option value="{{ $c->id }}">{{ $c->name }}</option>
                        @endforeach
                    </select>
                </div> --}}
                <div class="col-md-2">
                    <select name="registration_type" class="form-select">
                        <option value="">All registration types</option>
                        <option value="invitation">Invitation</option>
                        <option value="invitation_manual">Invitation Manual</option>
                        <option value="self">Self</option>
                        <option value="manual">Manual</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="participation_type" class="form-select">
                        <option value="">All participation types</option>
                        @foreach($participationTypes as $type)
                            <option value="{{ $type->slug }}">{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="organization_type" class="form-select">
                        <option value="">All organization types</option>
                        @foreach($organizationTypes as $type)
                            <option value="{{ $type->slug }}">{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <input type="date" name="date_from" class="form-control" placeholder="From">
                </div>
                <div class="col-md-2">
                    <input type="date" name="date_to" class="form-control" placeholder="To">
                </div>
                <div class="col-md-2">
                    <select name="gate_id" class="form-select">
                        <option value="">-- All gates --</option>
                        @foreach($gates as $gate)
                            <option value="{{ $gate->id }}">{{ $gate->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="gate_session_id" class="form-select">
                        <option value="">-- All sessions --</option>
                    </select>
                </div>

                <div class="col-12 text-end">
                    <button id="apply-filters" class="btn btn-primary">Apply filters</button>
                    <button id="reset-filters" type="button" class="btn btn-outline-secondary">Reset</button>
                    <a id="export-csv" href="{{ route('reports.export') }}" class="btn btn-outline-primary ms-2">Export CSV</a>
                </div>
            </form>

            <div class="table-responsive">
                <table id="reports-table" class="table table-striped" style="width:100%">
                    <thead>
                        <tr>
                            <th>Registration</th>
                            <th>Participation</th>
                            <th>Contact</th>
                            <th>Organization</th>
                            <th>Organization</th>
                            <th>City</th>
                            <th>Gate</th>
                            <th>Session</th>
                            <th>CheckedIn</th>
                            <th>Created</th>
                            <th>Info</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>

            <div class="mt-4">
                <h5 class="mb-2">Session summary</h5>
                <div id="session-stats" class="row g-3"></div>
                <div id="session-stats-empty" class="text-muted small d-none">No sessions found for the current filters.</div>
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
            const templateSelect = document.getElementById('template-id');
            const sessionStatsUrl = '{{ route('reports.session-stats') }}';
            const sessionStatsContainer = document.getElementById('session-stats');
            const sessionStatsEmpty = document.getElementById('session-stats-empty');
            const table = $('#reports-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route('reports.data') }}',
                    data: function(d) {
                        // append filter form values
                        $('#report-filters').serializeArray().forEach(function(item){
                            d[item.name] = item.value;
                        });
                    }
                },
                columns: [
                    { data: 'registration', orderable: true, searchable: true },
                    { data: 'participation_type', orderable: true, searchable: false },
                    { data: 'contact', orderable: false, searchable: false },
                    { data: 'organization', orderable: true, searchable: true },
                    { data: 'organization_type', orderable: true, searchable: false },
                    { data: 'city', orderable: true, searchable: true },
                    { data: 'gate', orderable: true, searchable: true },
                    { data: 'session', orderable: true, searchable: true },
                    { data: 'status', orderable: false, searchable: false },
                    { data: 'created_at', orderable: true, searchable: false },
                    { data: 'additional_info', orderable: false, searchable: false },
                    { data: 'actions', orderable: false, searchable: false },
                ],
                order: [[9, 'desc']],
                drawCallback: function() {
                    // update export link with current filters
                    const params = $('#report-filters').serialize();
                    $('#export-csv').attr('href', '{{ route('reports.export') }}' + (params ? ('?' + params) : ''));
                    updatePrintLinks();
                    updateSessionStats();
                },
                createdRow: function(row, data, dataIndex) {
                    // allow HTML in columns
                    $('td', row).eq(0).html(data.registration);
                    $('td', row).eq(2).html(data.contact);
                    $('td', row).eq(3).html(data.organization);
                    $('td', row).eq(8).html(data.status);
                    $('td', row).eq(10).html(data.additional_info);
                    $('td', row).eq(11).html(data.actions);
                }
            });

            function renderSessionStats(items) {
                if (!sessionStatsContainer || !sessionStatsEmpty) return;
                sessionStatsContainer.innerHTML = '';

                if (!items || !items.length) {
                    sessionStatsEmpty.classList.remove('d-none');
                    return;
                }

                sessionStatsEmpty.classList.add('d-none');
                items.forEach((item) => {
                    const col = document.createElement('div');
                    col.className = 'col-md-4 col-lg-3';

                    const card = document.createElement('div');
                    card.className = 'card border-0 shadow-sm h-100';

                    const body = document.createElement('div');
                    body.className = 'card-body';

                    const title = document.createElement('div');
                    title.className = 'fw-semibold';
                    title.textContent = item.session_name || 'Unassigned';

                    const row = document.createElement('div');
                    row.className = 'd-flex justify-content-between mt-2';

                    const participantsWrap = document.createElement('div');
                    const participantsLabel = document.createElement('div');
                    participantsLabel.className = 'text-muted small';
                    participantsLabel.textContent = 'Participants';
                    const participantsValue = document.createElement('div');
                    participantsValue.className = 'h5 mb-0';
                    participantsValue.textContent = item.participants ?? 0;
                    participantsWrap.appendChild(participantsLabel);
                    participantsWrap.appendChild(participantsValue);

                    const admittedWrap = document.createElement('div');
                    admittedWrap.className = 'text-end';
                    const admittedLabel = document.createElement('div');
                    admittedLabel.className = 'text-muted small';
                    admittedLabel.textContent = 'Admitted';
                    const admittedValue = document.createElement('div');
                    admittedValue.className = 'h5 mb-0';
                    admittedValue.textContent = item.admitted ?? 0;
                    admittedWrap.appendChild(admittedLabel);
                    admittedWrap.appendChild(admittedValue);

                    row.appendChild(participantsWrap);
                    row.appendChild(admittedWrap);
                    body.appendChild(title);
                    body.appendChild(row);
                    card.appendChild(body);
                    col.appendChild(card);
                    sessionStatsContainer.appendChild(col);
                });
            }

            function buildSessionStatsQuery() {
                const params = new URLSearchParams($('#report-filters').serialize());
                const search = table.search();
                if (search) {
                    params.set('search', search);
                }
                return params.toString();
            }

            function updateSessionStats() {
                if (!sessionStatsUrl || !sessionStatsContainer) return;
                const query = buildSessionStatsQuery();
                const url = query ? `${sessionStatsUrl}?${query}` : sessionStatsUrl;

                fetch(url, { headers: { 'Accept': 'application/json' } })
                    .then(r => r.json())
                    .then(data => {
                        renderSessionStats(data.data || []);
                    })
                    .catch(() => {
                        renderSessionStats([]);
                    });
            }

            function updatePrintLinks() {
                const templateId = templateSelect?.value;
                document.querySelectorAll('.print-link[data-print-base]').forEach((link) => {
                    const base = link.getAttribute('data-print-base') || link.getAttribute('href');
                    if (!base) return;
                    link.setAttribute('href', templateId ? `${base}?template_id=${encodeURIComponent(templateId)}` : base);
                });
            }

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

            $('#apply-filters').on('click', function(e){
                e.preventDefault();
                table.ajax.reload();
            });

            $('#reset-filters').on('click', function(){
                $('#report-filters')[0].reset();
                table.ajax.reload();
            });

            if (templateSelect) {
                templateSelect.addEventListener('change', updatePrintLinks);
                updatePrintLinks();
            }
        })();
    </script>
@endpush
@endsection
