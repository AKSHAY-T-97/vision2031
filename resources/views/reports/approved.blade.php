@extends('layouts.app')

@section('title', 'Approved Registrations')

@section('content')
    <div class="d-flex flex-wrap gap-3 align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">Approved Registrations</h3>
            <p class="text-muted mb-0">Registrations that have been approved.</p>
        </div>
        <div class="ms-auto d-flex gap-2">
            <button type="button" id="bulk-idcards" class="btn btn-primary">
                <i class="bi bi-qr-code me-1"></i> Generate All ID Cards
            </button>
            <button type="button" id="bulk-invites" class="btn btn-success">
                <i class="bi bi-whatsapp me-1"></i> Send Invitation WhatsApp
            </button>
            <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to reports
            </a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form id="approved-filters" class="row g-2 mb-3">
                <div class="col-md-2">
                    <input type="text" name="registration_code" class="form-control" placeholder="Registration code">
                </div>
                <div class="col-md-2">
                    <input type="text" name="full_name" class="form-control" placeholder="Name">
                </div>
                <div class="col-md-2">
                    <input type="text" name="mobile" class="form-control" placeholder="Mobile">
                </div>
                <div class="col-md-2">
                    <input type="text" name="email" class="form-control" placeholder="Email">
                </div>
                <div class="col-md-2">
                    <select name="participation_type" class="form-select">
                        <option value="">All participation</option>
                        @foreach($participationTypes as $type)
                            <option value="{{ $type->slug }}">{{ $type->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <select name="checkin_status" class="form-select">
                        <option value="">All check-in</option>
                        <option value="checked_in">Checked in</option>
                        <option value="awaiting">Awaiting</option>
                    </select>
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
                <div class="col-12 col-md-2 text-end d-grid gap-2 d-md-flex justify-content-md-end">
                    <button id="apply-approved-filters" type="button" class="btn btn-primary w-100">Apply</button>
                    <button id="reset-approved-filters" type="button" class="btn btn-outline-secondary w-100">Reset</button>
                </div>
            </form>

            <div class="row g-2 mb-3">
                <div class="col-md-3">
                    <div class="border rounded p-3 h-100">
                        <div class="text-muted small">Total approved</div>
                        <div class="fs-5 fw-semibold">
                            <span id="stat-total">{{ $stats['total'] ?? 0 }}</span>
                            <span class="text-muted">/</span>
                            <span class="text-muted" id="stat-total-registrations">{{ $stats['total_registrations'] ?? 0 }}</span>
                        </div>
                        <div class="small text-muted">Approved / Total registrations</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="border rounded p-3 h-100">
                        <div class="text-muted small">Check-in status</div>
                        <div class="fs-5 fw-semibold">
                            <span class="text-success" id="stat-checked-in">{{ $stats['checked_in'] ?? 0 }}</span>
                            <span class="text-muted">/</span>
                            <span class="text-warning" id="stat-awaiting">{{ $stats['awaiting'] ?? 0 }}</span>
                        </div>
                        <div class="small text-muted">Checked in / Awaiting</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="border rounded p-3 h-100">
                        <div class="text-muted small">ID cards</div>
                        <div class="fs-5 fw-semibold">
                            <span id="stat-id-cards">{{ $stats['id_cards'] ?? 0 }}</span>
                            <span class="text-muted">/</span>
                            <span class="text-muted" id="stat-total-id-cards">{{ $stats['total'] ?? 0 }}</span>
                        </div>
                        <div class="small text-muted">Generated / Total</div>
                    </div>
                </div>
                <div class="col-md-3">
                    <div class="border rounded p-3 h-100">
                        <div class="text-muted small">WhatsApp sent</div>
                        <div class="fs-5 fw-semibold">
                            <span id="stat-whatsapp">{{ $stats['whatsapp_count'] ?? 0 }}</span>
                            <span class="text-muted">/</span>
                            <span class="text-muted" id="stat-total-whatsapp">{{ $stats['total'] ?? 0 }}</span>
                        </div>
                        <div class="small text-muted">Messages / Total</div>
                    </div>
                </div>
            </div>

            <div class="d-flex justify-content-end mb-2">
                <a id="export-approved-csv" href="{{ route('reports.approved.export') }}" class="btn btn-outline-primary btn-sm">Export CSV</a>
            </div>

            <div class="table-responsive">
                <table id="approved-table" class="table table-striped" style="width:100%">
                    <thead>
                        <tr>
                            <th>Registration</th>
                            <th>Contact</th>
                            <th>Organization</th>
                            <th>Participation</th>
                            <th>Approved</th>
                            <th>ID Card</th>
                            <th>WhatsApp</th>
                            <th>Invitation</th>
                            <th>Gate</th>
                            <th>Session</th>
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
            const idCardUrlTemplate = "{{ route('id-cards.generate.by-code', 'REG_CODE') }}";
            const whatsappUrlTemplate = "{{ route('id-cards.whatsapp', 'REG_ID') }}";
            const invitationWhatsappUrlTemplate = "{{ route('reports.approved.whatsapp-invitations.send', 'REG_ID') }}";
            const bulkButton = document.getElementById('bulk-idcards');
            const bulkInviteButton = document.getElementById('bulk-invites');
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
            const approvedTable = $('#approved-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route('reports.approved.data') }}',
                    data: function(d) {
                        $('#approved-filters').serializeArray().forEach(function(item) {
                            d[item.name] = item.value;
                        });
                    }
                },
                columns: [
                    { data: 'registration', orderable: true, searchable: true },
                    { data: 'contact', orderable: false, searchable: false },
                    { data: 'organization', orderable: true, searchable: true },
                    { data: 'participation_type', orderable: true, searchable: true },
                    { data: 'approved_at', orderable: true, searchable: false },
                    { data: 'id_card_status', orderable: false, searchable: false },
                    { data: 'whatsapp_status', orderable: false, searchable: false },
                    { data: 'invitation_whatsapp_status', orderable: false, searchable: false },
                    { data: 'gate', orderable: true, searchable: true },
                    { data: 'session', orderable: true, searchable: true },
                    { data: 'actions', orderable: false, searchable: false },
                ],
                order: [[4, 'desc']],
                createdRow: function(row, data, dataIndex) {
                    $('td', row).eq(0).html(data.registration);
                    $('td', row).eq(1).html(data.contact);
                    $('td', row).eq(2).html(data.organization);
                    $('td', row).eq(5).html(data.id_card_status);
                    $('td', row).eq(6).html(data.whatsapp_status + '<br><small class="text-muted">Count: ' + data.whatsapp_count + '</small>');
                    $('td', row).eq(7).html(data.invitation_whatsapp_status + '<br><small class="text-muted">Count: ' + data.invitation_whatsapp_count + '</small>');
                    const registrationStrong = $('td', row).eq(0).find('strong');
                    const registrationCode = registrationStrong.text().trim();
                    const registrationId = registrationStrong.attr('data-registration-id') || data.registration_id;
                    const idCardUrl = idCardUrlTemplate.replace('REG_CODE', encodeURIComponent(registrationCode));
                    const idCardButton = '<a class="btn btn-sm btn-outline-dark mb-2" title="ID Card PDF" aria-label="ID Card PDF" target="_blank" href="' + idCardUrl + '">'
                        + '<i class="bi bi-qr-code"></i>'
                        + '</a>';
                    let whatsappButton = '';
                    let invitationButton = '';
                    if (registrationId) {
                        const whatsappUrl = whatsappUrlTemplate.replace('REG_ID', encodeURIComponent(registrationId));
                        whatsappButton = '<button type="button" class="btn btn-sm btn-outline-success mb-2 js-send-whatsapp"'
                            + ' data-url="' + whatsappUrl + '" title="Send WhatsApp" aria-label="Send WhatsApp">'
                            + '<i class="bi bi-whatsapp"></i>'
                            + '</button>';
                        const inviteUrl = invitationWhatsappUrlTemplate.replace('REG_ID', encodeURIComponent(registrationId));
                        invitationButton = '<button type="button" class="btn btn-sm btn-outline-primary mb-2 js-send-invite-whatsapp"'
                            + ' data-url="' + inviteUrl + '" title="Send Invitation WhatsApp" aria-label="Send Invitation WhatsApp">'
                            + '<i class="bi bi-chat-left-text"></i>'
                            + '</button>';
                    } else {
                        whatsappButton = '<button type="button" class="btn btn-sm btn-outline-secondary mb-2" title="Missing registration id" aria-label="Missing registration id" disabled>'
                            + '<i class="bi bi-whatsapp"></i>'
                            + '</button>';
                        invitationButton = '<button type="button" class="btn btn-sm btn-outline-secondary mb-2" title="Missing registration id" aria-label="Missing registration id" disabled>'
                            + '<i class="bi bi-chat-left-text"></i>'
                            + '</button>';
                    }
                    $('td', row).eq(10).html('<div class="d-inline-flex gap-2">' + data.actions + idCardButton + whatsappButton + invitationButton + '</div>');
                }
            });

            const updateExportLink = function() {
                const params = $('#approved-filters').serialize();
                $('#export-approved-csv').attr('href', '{{ route('reports.approved.export') }}' + (params ? ('?' + params) : ''));
            };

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

            const updateStats = function() {
                const params = $('#approved-filters').serialize();
                fetch('{{ route('reports.approved.stats') }}' + (params ? ('?' + params) : ''), {
                    headers: { 'Accept': 'application/json' }
                })
                .then(r => r.json())
                .then(data => {
                    $('#stat-total').text(data.total ?? 0);
                    $('#stat-total-registrations').text(data.total_registrations ?? 0);
                    $('#stat-checked-in').text(data.checked_in ?? 0);
                    $('#stat-awaiting').text(data.awaiting ?? 0);
                    $('#stat-id-cards').text(data.id_cards ?? 0);
                    $('#stat-whatsapp').text(data.whatsapp_count ?? 0);
                    $('#stat-total-id-cards').text(data.total ?? 0);
                    $('#stat-total-whatsapp').text(data.total ?? 0);
                })
                .catch(() => {});
            };

            $('#apply-approved-filters').on('click', function(e) {
                e.preventDefault();
                approvedTable.ajax.reload();
                updateExportLink();
                updateStats();
            });

            $('#reset-approved-filters').on('click', function(e) {
                e.preventDefault();
                $('#approved-filters')[0].reset();
                approvedTable.ajax.reload();
                updateExportLink();
                updateStats();
            });

            updateExportLink();
            updateStats();

            async function generateBatch(lastId) {
                const response = await fetch("{{ route('id-cards.bulk-generate') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        limit: 25,
                        last_id: lastId || 0
                    })
                });

                if (!response.ok) {
                    throw new Error('Failed to generate ID cards.');
                }

                return response.json();
            }

            async function runBulkGeneration() {
                if (!bulkButton) return;
                bulkButton.disabled = true;
                bulkButton.textContent = 'Generating...';

                let lastId = 0;
                let remaining = 1;
                let safety = 0;

                try {
                    while (remaining > 0 && safety < 500) {
                        const data = await generateBatch(lastId);
                        lastId = data.last_id || lastId;
                        remaining = data.remaining || 0;
                        safety++;

                        await new Promise(resolve => setTimeout(resolve, 300));
                    }
                } catch (err) {
                    alert('Failed to generate ID cards. Please try again.');
                } finally {
                    bulkButton.disabled = false;
                    bulkButton.textContent = 'Generate All ID Cards';
                    approvedTable.ajax.reload();
                }
            }

            if (bulkButton) {
                bulkButton.addEventListener('click', function() {
                    if (!confirm('Generate ID cards for all approved registrations without cards?')) {
                        return;
                    }
                    runBulkGeneration();
                });
            }

            async function sendInvitationBatch(lastId) {
                const response = await fetch("{{ route('reports.approved.whatsapp-invitations.bulk') }}", {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': csrfToken
                    },
                    body: JSON.stringify({
                        limit: 50,
                        last_id: lastId || 0,
                        ...Object.fromEntries(new URLSearchParams($('#approved-filters').serialize()))
                    })
                });

                const payload = await response.json().catch(() => ({}));
                if (!response.ok) {
                    const message = payload.message || 'Failed to send invitation WhatsApp messages.';
                    throw new Error(message);
                }

                return payload;
            }

            async function runBulkInvitations() {
                if (!bulkInviteButton) return;
                bulkInviteButton.disabled = true;
                const originalHtml = bulkInviteButton.innerHTML;
                bulkInviteButton.textContent = 'Sending...';

                let lastId = 0;
                let remaining = 1;
                let safety = 0;
                let totalSent = 0;
                let totalFailed = 0;

                try {
                    while (remaining > 0 && safety < 1000) {
                        const data = await sendInvitationBatch(lastId);
                        lastId = data.last_id || lastId;
                        remaining = data.remaining || 0;
                        totalSent += data.sent || 0;
                        totalFailed += data.failed || 0;
                        safety++;

                        bulkInviteButton.textContent = `Sending... (${totalSent} sent, ${totalFailed} failed)`;
                        await new Promise(resolve => setTimeout(resolve, 500));
                    }
                    alert(`Invitation WhatsApp complete. Sent: ${totalSent}, Failed: ${totalFailed}.`);
                } catch (err) {
                    alert(err.message || 'Failed to send invitation WhatsApp messages.');
                } finally {
                    bulkInviteButton.disabled = false;
                    bulkInviteButton.innerHTML = originalHtml;
                    approvedTable.ajax.reload(null, false);
                    updateStats();
                }
            }

            if (bulkInviteButton) {
                bulkInviteButton.addEventListener('click', function() {
                    if (!confirm('Send invitation WhatsApp messages to all filtered approved registrations (skipping already sent)?')) {
                        return;
                    }
                    runBulkInvitations();
                });
            }

            document.addEventListener('click', async function(event) {
                const button = event.target.closest('.js-send-whatsapp');
                if (!button) return;
                if (!confirm('Send WhatsApp message with the ID card?')) return;

                button.disabled = true;
                try {
                    const response = await fetch(button.dataset.url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({})
                    });
                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        const message = payload.message || 'Failed to send WhatsApp message.';
                        throw new Error(message);
                    }
                    alert(payload.message || 'WhatsApp message queued.');
                    approvedTable.ajax.reload(null, false);
                } catch (err) {
                    alert(err.message || 'Failed to send WhatsApp message.');
                } finally {
                    button.disabled = false;
                }
            });

            document.addEventListener('click', async function(event) {
                const button = event.target.closest('.js-send-invite-whatsapp');
                if (!button) return;
                if (!confirm('Send invitation WhatsApp message?')) return;

                button.disabled = true;
                try {
                    const response = await fetch(button.dataset.url, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken
                        },
                        body: JSON.stringify({})
                    });
                    const payload = await response.json().catch(() => ({}));
                    if (!response.ok) {
                        const message = payload.message || 'Failed to send invitation WhatsApp message.';
                        throw new Error(message);
                    }
                    alert(payload.message || 'Invitation WhatsApp message queued.');
                    approvedTable.ajax.reload(null, false);
                } catch (err) {
                    alert(err.message || 'Failed to send invitation WhatsApp message.');
                } finally {
                    button.disabled = false;
                }
            });
        })();
    </script>
@endpush
@endsection
