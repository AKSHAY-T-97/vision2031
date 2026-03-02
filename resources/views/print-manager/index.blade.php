@extends('layouts.app')

@section('title', 'Print Manager')

@section('content')
    <div class="d-flex flex-wrap gap-3 align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">Print Manager</h3>
            <p class="text-muted mb-0">Search approved registrations and print ID cards in bulk.</p>
        </div>
        <div class="ms-auto d-flex align-items-center gap-2">
            <div class="d-flex align-items-center gap-2">
                <label for="template-id" class="text-muted small mb-0">Print template</label>
                <select id="template-id" class="form-select form-select-sm" style="width:180px;">
                    @foreach($templates as $template)
                        <option value="{{ $template->id }}" {{ ($defaultTemplate?->id === $template->id) ? 'selected' : '' }}>
                            {{ $template->name }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="d-flex align-items-center gap-2">
                <label for="chunk-size" class="text-muted small mb-0">PDF chunk size</label>
                <input id="chunk-size" type="number" class="form-control form-control-sm" style="width:120px;"
                    min="20" max="200" value="50">
            </div>
            <span class="text-muted small">Selected: <span id="selected-count">0</span></span>
            <form id="bulk-print-form" method="POST" action="{{ route('print-manager.registrations.print.bulk') }}" target="_blank">
                @csrf
                <div id="selected-inputs"></div>
                <button type="submit" class="btn btn-primary">Print Selected PDF</button>
            </form>
            <form id="print-filtered-form" method="POST" action="{{ route('print-manager.registrations.print.filtered') }}" target="_blank">
                @csrf
                <div id="filter-inputs"></div>
                <button type="submit" class="btn btn-warning">Print Filtered PDF</button>
            </form>
        </div>
    </div>
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    <div class="d-flex justify-content-end mb-4">
        <button class="btn btn-info btn-sm" data-bs-toggle="modal" data-bs-target="#printHelpModal">
            Printing help
        </button>
    </div>

    <div class="modal fade" id="printHelpModal" tabindex="-1" aria-labelledby="printHelpModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="printHelpModalLabel">How printing works</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <ul class="mb-0">
                        <li>Chunk size = number of ID cards per PDF file.</li>
                        <li>Print Selected PDF = only the checked rows.</li>
                        <li>Print Filtered PDF = all rows that match filters (across pages).</li>
                    </ul>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h4>Approved Registrations</h4>
            <hr>
            <form id="print-filters" class="row g-3 mb-3">
                <div class="col-12 d-flex justify-content-between align-items-center">
                    <small class="text-muted">Gate/session selection is required for filtering.</small>
                    <button type="button" id="change-print-gate-session" class="btn btn-outline-primary btn-sm">
                        Change Gate/Session
                    </button>
                </div>
                <div class="col-md-3">
                    <input type="text" name="registration_code" value="" class="form-control" placeholder="Registration code">
                </div>
                <div class="col-md-3">
                    <input type="text" name="registration_id" value="" class="form-control" placeholder="Registration ID">
                </div>
                <div class="col-md-3">
                    <input type="text" name="full_name" value="" class="form-control" placeholder="Full name">
                </div>
                <div class="col-md-3">
                    <input type="text" name="mobile" value="" class="form-control" placeholder="Mobile">
                </div>
                <div class="col-md-3">
                    <input type="text" name="organization" value="" class="form-control" placeholder="Organization">
                </div>
                <div class="col-md-3">
                    <select name="participation_type" class="form-select">
                        <option value="">All participation types</option>
                        @foreach($participationTypes as $type)
                            <option value="{{ $type->slug }}">{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="organization_type" class="form-select">
                        <option value="">All organization types</option>
                        @foreach($organizationTypes as $type)
                            <option value="{{ $type->slug }}">{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="gate_id" id="print-gate" class="form-select">
                        <option value="">All gates</option>
                        @foreach($gates as $gate)
                            <option value="{{ $gate->id }}">{{ $gate->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="gate_session_id" id="print-session" class="form-select">
                        <option value="">All sessions</option>
                        @foreach($gateSessions as $session)
                            <option value="{{ $session->id }}" data-gate-id="{{ $session->gate_id }}">{{ $session->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <select name="printed" class="form-select">
                        <option value="no" selected>Not printed</option>
                        <option value="yes">Printed</option>
                        <option value="all">All print statuses</option>
                    </select>
                </div>
                <div class="col-12 text-end">
                    <button id="apply-filters" class="btn btn-primary">Apply filters</button>
                    <button id="reset-filters" type="button" class="btn btn-outline-secondary">Reset</button>
                </div>
            </form>

            <div class="table-responsive">
                <table id="print-table" class="table table-striped" style="width:100%">
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="select-all" class="form-check-input"></th>
                            <th>Registration</th>
                            <th>Participation</th>
                            <th>Contact</th>
                            <th>Organization</th>
                            <th>Gate/Session</th>
                            <th>Printed</th>
                            <th>Last Printed</th>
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
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert2/11.10.8/sweetalert2.all.min.js" integrity="sha512-9L5q6X0H9z7+gG9sQm2z+2Xy0f9f0p2i1dYc0b7Cq8o5Qn9sYx1+0F1o5e7d4g0s6b0k7y1m8gq0w7yq7fGv5w==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <script src="{{ asset('sweetalert2.all.min.js') }}"></script>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <script>
        (function() {
            if (typeof Swal === 'undefined') {
                window.Swal = {
                    fire: ({ title, text }) => {
                        alert([title, text].filter(Boolean).join('\n'));
                        return Promise.resolve({ isConfirmed: true });
                    }
                };
            }

            const gates = @json($gates ?? []);
            const sessions = @json($gateSessions ?? []);
            const selected = new Set();
            const selectedCount = document.getElementById('selected-count');
            const selectedInputs = document.getElementById('selected-inputs');
            const selectAll = document.getElementById('select-all');

            function syncSelectedInputs() {
                selectedInputs.innerHTML = '';
                selected.forEach(function(id) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'registration_ids[]';
                    input.value = id;
                    selectedInputs.appendChild(input);
                });
                selectedCount.textContent = selected.size;
            }

            function rebuildSelectedFromVisible() {
                selected.clear();
                document.querySelectorAll('.js-select-registration:checked').forEach(function(el) {
                    selected.add(el.value);
                });
                syncSelectedInputs();
            }

            function updateSelectAllState() {
                const visible = document.querySelectorAll('.js-select-registration');
                if (!visible.length) {
                    selectAll.checked = false;
                    selectAll.indeterminate = false;
                    return;
                }
                const checked = Array.from(visible).filter((el) => el.checked).length;
                selectAll.checked = checked === visible.length;
                selectAll.indeterminate = checked > 0 && checked < visible.length;
            }

            const table = $('#print-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route('print-manager.data') }}',
                    data: function(d) {
                        $('#print-filters').serializeArray().forEach(function(item){
                            d[item.name] = item.value;
                        });
                        const templateId = document.getElementById('template-id');
                        if (templateId && templateId.value) {
                            d.template_id = templateId.value;
                        }
                    }
                },
                columns: [
                    { data: 'select', orderable: false, searchable: false },
                    { data: 'registration', orderable: true, searchable: true },
                    { data: 'participation_type', orderable: true, searchable: false },
                    { data: 'contact', orderable: false, searchable: false },
                    { data: 'organization', orderable: true, searchable: true },
                    { data: 'gate_session', orderable: true, searchable: false },
                    { data: 'print_status', orderable: true, searchable: false },
                    { data: 'last_printed_at', orderable: true, searchable: false },
                    { data: 'created_at', orderable: true, searchable: false },
                    { data: 'actions', orderable: false, searchable: false },
                ],
                order: [[8, 'desc']],
                drawCallback: function() {
                    document.querySelectorAll('.js-select-registration').forEach(function(el) {
                        el.addEventListener('change', function() {
                            if (el.checked) {
                                selected.add(el.value);
                            } else {
                                selected.delete(el.value);
                            }
                            syncSelectedInputs();
                            updateSelectAllState();
                        });
                    });
                    rebuildSelectedFromVisible();
                    updateSelectAllState();
                },
                createdRow: function(row, data, dataIndex) {
                    $('td', row).eq(0).html(data.select);
                    $('td', row).eq(1).html(data.registration);
                    $('td', row).eq(3).html(data.contact);
                    $('td', row).eq(4).html(data.organization);
                    $('td', row).eq(5).html(data.gate_session);
                    $('td', row).eq(6).html(data.print_status);
                    $('td', row).eq(9).html(data.actions);
                }
            });

            $('#apply-filters').on('click', function(e){
                e.preventDefault();
                table.ajax.reload();
            });

            $('#reset-filters').on('click', function(){
                $('#print-filters')[0].reset();
                $('[name="printed"]').val('no');
                sessionStorage.removeItem('print_manager_gate_id');
                sessionStorage.removeItem('print_manager_session_id');
                const gateSelect = document.getElementById('print-gate');
                const sessionSelect = document.getElementById('print-session');
                if (gateSelect) gateSelect.value = '';
                if (sessionSelect) sessionSelect.value = '';
                syncPrintSessions();
                table.ajax.reload();
            });

            function syncPrintSessions() {
                const gateId = document.getElementById('print-gate')?.value || '';
                const sessionSelect = document.getElementById('print-session');
                if (!sessionSelect) return;
                Array.from(sessionSelect.options).forEach((option) => {
                    if (!option.value) return;
                    const optionGate = option.dataset.gateId;
                    const visible = !gateId || optionGate === gateId;
                    option.hidden = !visible;
                    if (!visible && option.selected) {
                        option.selected = false;
                    }
                });
            }

            function showPrintGateSessionSelector() {
                if (!gates.length) {
                    Swal.fire({
                        icon: 'error',
                        title: 'No gates configured',
                        text: 'Please contact administrator to configure gates and sessions.',
                    });
                    return Promise.resolve();
                }

                const savedGate = sessionStorage.getItem('print_manager_gate_id') || '';
                const savedSession = sessionStorage.getItem('print_manager_session_id') || '';

                return new Promise((resolve) => {
                    const gateOptions = gates.map(g => `<option value="${g.id}" ${savedGate == g.id ? 'selected' : ''}>${g.name}</option>`).join('');
                    const html = `
                        <div class="mb-3">
                            <label for="pm-gate-select" class="form-label">Select Gate</label>
                            <select id="pm-gate-select" class="form-select">
                                <option value="">Choose a gate...</option>
                                ${gateOptions}
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="pm-session-select" class="form-label">Select Session</label>
                            <select id="pm-session-select" class="form-select" ${!savedGate ? 'disabled' : ''}>
                                <option value="">Choose a session...</option>
                            </select>
                        </div>
                    `;

                    (Swal?.fire ? Swal.fire({
                        title: 'Select Gate & Session',
                        html,
                        showCancelButton: true,
                        confirmButtonText: 'Confirm',
                        cancelButtonText: 'Cancel',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        didOpen: () => {
                            const gateSelect = document.getElementById('pm-gate-select');
                            const sessionSelect = document.getElementById('pm-session-select');

                            function fillSessions(gateId) {
                                sessionSelect.innerHTML = '<option value="">Choose a session...</option>';
                                if (!gateId) {
                                    sessionSelect.disabled = true;
                                    return;
                                }
                                sessions.filter(s => String(s.gate_id) === String(gateId)).forEach((s) => {
                                    const option = document.createElement('option');
                                    option.value = s.id;
                                    option.textContent = s.name || `Session ${s.id}`;
                                    if (savedSession == s.id) option.selected = true;
                                    sessionSelect.appendChild(option);
                                });
                                sessionSelect.disabled = false;
                            }

                            gateSelect.addEventListener('change', function() {
                                fillSessions(this.value);
                            });

                            if (savedGate) {
                                fillSessions(savedGate);
                            }
                        },
                        preConfirm: () => {
                            const gateId = document.getElementById('pm-gate-select').value;
                            const sessionId = document.getElementById('pm-session-select').value;
                            if (!gateId || !sessionId) {
                                Swal.showValidationMessage('Please select both gate and session');
                                return false;
                            }
                            return { gateId, sessionId };
                        }
                    }) : Promise.resolve({ isConfirmed: true, value: { gateId: savedGate, sessionId: savedSession } })).then((result) => {
                        if (result.isConfirmed && result.value) {
                            const gateSelect = document.getElementById('print-gate');
                            const sessionSelect = document.getElementById('print-session');
                            if (gateSelect) gateSelect.value = result.value.gateId;
                            syncPrintSessions();
                            if (sessionSelect) sessionSelect.value = result.value.sessionId;
                            sessionStorage.setItem('print_manager_gate_id', result.value.gateId);
                            sessionStorage.setItem('print_manager_session_id', result.value.sessionId);
                            table.ajax.reload();
                        }
                        resolve();
                    });
                });
            }

            function restorePrintGateSession() {
                const gateSelect = document.getElementById('print-gate');
                const sessionSelect = document.getElementById('print-session');
                if (!gateSelect || !sessionSelect) return;
                const savedGate = sessionStorage.getItem('print_manager_gate_id');
                const savedSession = sessionStorage.getItem('print_manager_session_id');
                if (savedGate) {
                    gateSelect.value = savedGate;
                }
                syncPrintSessions();
                if (savedSession) {
                    const option = sessionSelect.querySelector(`option[value="${savedSession}"]`);
                    if (option && !option.hidden) {
                        sessionSelect.value = savedSession;
                    }
                }
            }

            document.getElementById('print-gate')?.addEventListener('change', function() {
                sessionStorage.setItem('print_manager_gate_id', this.value || '');
                sessionStorage.removeItem('print_manager_session_id');
                syncPrintSessions();
            });
            document.getElementById('print-session')?.addEventListener('change', function() {
                sessionStorage.setItem('print_manager_session_id', this.value || '');
            });
            restorePrintGateSession();

            if (!sessionStorage.getItem('print_manager_gate_id') || !sessionStorage.getItem('print_manager_session_id')) {
                showPrintGateSessionSelector();
            }

            document.getElementById('change-print-gate-session')?.addEventListener('click', function() {
                showPrintGateSessionSelector();
            });

            $('#template-id').on('change', function(){
                table.ajax.reload();
            });

            $(document).on('change', '#select-all', function() {
                const checked = this.checked;
                document.querySelectorAll('.js-select-registration').forEach(function(el) {
                    el.checked = checked;
                    if (checked) {
                        selected.add(el.value);
                    } else {
                        selected.delete(el.value);
                    }
                });
                syncSelectedInputs();
                updateSelectAllState();
            });

            document.getElementById('bulk-print-form').addEventListener('submit', function(e) {
                rebuildSelectedFromVisible();
                if (!selected.size) {
                    e.preventDefault();
                    alert('Select at least one registration to print.');
                } else {
                    injectChunkSize(this, 'bulk');
                    injectTemplateId(this);
                }
            });

            document.getElementById('print-filtered-form').addEventListener('submit', function() {
                const container = document.getElementById('filter-inputs');
                container.innerHTML = '';
                const fields = document.querySelectorAll('#print-filters [name]');
                fields.forEach(function(field) {
                    if (!field.value) {
                        return;
                    }
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = field.name;
                    input.value = field.value;
                    container.appendChild(input);
                });
                injectChunkSize(this, 'filtered');
                injectTemplateId(this);
            });

            syncSelectedInputs();

            function injectChunkSize(form, suffix) {
                const existing = form.querySelector('input[name="chunk_size"]');
                if (existing) {
                    existing.remove();
                }
                const chunk = document.getElementById('chunk-size');
                if (!chunk || !chunk.value) {
                    return;
                }
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'chunk_size';
                input.value = chunk.value;
                form.appendChild(input);
            }

            function injectTemplateId(form) {
                const existing = form.querySelector('input[name="template_id"]');
                if (existing) {
                    existing.remove();
                }
                const template = document.getElementById('template-id');
                if (!template || !template.value) {
                    return;
                }
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'template_id';
                input.value = template.value;
                form.appendChild(input);
            }
        })();
    </script>
@endpush
@endsection
