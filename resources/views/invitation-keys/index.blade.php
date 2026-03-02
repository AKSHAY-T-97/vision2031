@extends('layouts.app')

@section('title', 'Invitation Keys')

@section('content')
    <div class="d-flex flex-wrap gap-3 align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">Invitation Keys</h3>
            <p class="text-muted mb-0">Upload Excel to generate keys for delegates without personal details.</p>
        </div>
        <div class="ms-auto">
            @if($scope === 'report')
                <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Back to reports
                </a>
            @else
                <a href="{{ route('invitations.index') }}" class="btn btn-outline-secondary">
                    <i class="bi bi-arrow-left me-1"></i> Back to invitations
                </a>
            @endif
        </div>
    </div>

    @if(session('status'))
        <div class="alert alert-info">{{ session('status') }}</div>
    @endif

    <div class="card mb-4">
        <div class="card-body">
            <h5 class="fw-semibold mb-3">Import invitation keys (Excel)</h5>
            <form method="POST" action="{{ route('invitation-keys.import') }}" enctype="multipart/form-data" class="row g-3">
                @csrf
                <div class="col-md-6">
                    <input class="form-control @error('import_file') is-invalid @enderror" type="file" name="import_file" accept=".xlsx,.xls,.csv" required>
                    @error('import_file')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                    <div class="form-text">Headers: name, mobile, email, participation_type, count.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Send via</label>
                    <div class="d-flex flex-wrap gap-3">
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="send_email" id="send_email" value="1" checked>
                            <label class="form-check-label" for="send_email">Email</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="send_sms" id="send_sms" value="1" disabled>
                            <label class="form-check-label" for="send_sms">SMS</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="send_whatsapp" id="send_whatsapp" value="1" disabled>
                            <label class="form-check-label" for="send_whatsapp">WhatsApp</label>
                        </div>
                    </div>
                </div>
                <div class="col-md-6 d-flex align-items-end gap-2">
                    <button class="btn btn-primary">Upload & Generate</button>
                    <a class="btn btn-outline-secondary" href="{{ route('invitation-keys.sample') }}">
                        Download sample
                    </a>
                </div>
            </form>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <h5 class="fw-semibold mb-3">Recent invitation batches</h5>
            <div class="table-responsive">
                <table class="table table-striped mb-0">
                    <thead>
                        <tr>
                            <th>Batch</th>
                            <th>Total</th>
                            <th>Used</th>
                            <th>Inactive</th>
                            <th>Created</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($batches as $batch)
                            <tr>
                                <td>{{ $batch['batch_code'] }}</td>
                                <td>{{ $batch['total'] }}</td>
                                <td>{{ $batch['used'] }}</td>
                                <td>{{ $batch['inactive'] }}</td>
                                <td>{{ optional($batch['created_at'])->format('Y-m-d H:i') }}</td>
                                <td>
                                    <button type="button" class="btn btn-sm btn-outline-primary js-batch-details"
                                        data-batch="{{ $batch['batch_code'] }}">
                                        View details
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-muted text-center">No batches yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
                <label for="status-filter" class="text-muted small mb-0">Status</label>
                <select id="status-filter" class="form-select form-select-sm" style="width:160px;">
                    <option value="">All</option>
                    <option value="active">Active</option>
                    <option value="used">Used</option>
                </select>
                <button id="apply-status-filter" class="btn btn-sm btn-outline-primary">Apply</button>
                <button id="reset-status-filter" class="btn btn-sm btn-outline-secondary">Reset</button>
                <a class="btn btn-sm btn-outline-primary" id="export-csv" href="{{ route('invitation-keys.export') }}">
                    Export CSV
                </a>
            </div>
            <div class="table-responsive">
                <table id="invitation-keys-table" class="table table-striped" style="width:100%">
                    <thead>
                        <tr>
                            <th>Key</th>
                            <th>Participation</th>
                            <th>Status</th>
                            <th>Issued To</th>
                            <th>Batch</th>
                            <th>Registered</th>
                            <th>Created</th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="modal fade" id="batchDetailsModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Batch details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <strong>Batch:</strong> <span id="batch-code-label">-</span>
                        <span class="ms-3 text-muted">Total: <span id="batch-count-label">0</span></span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-striped">
                            <thead>
                                <tr>
                                    <th>Key</th>
                                    <th>Status</th>
                                    <th>Participation</th>
                                    <th>Name</th>
                                    <th>Mobile</th>
                                    <th>Email</th>
                                    <th>Registered</th>
                                    <th>Created</th>
                                </tr>
                            </thead>
                            <tbody id="batch-details-body">
                                <tr>
                                    <td colspan="8" class="text-muted text-center">Select a batch to load details.</td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                </div>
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
            const table = $('#invitation-keys-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route('invitation-keys.data') }}',
                    data: function(d) {
                        d.status = document.getElementById('status-filter')?.value || '';
                    }
                },
                columns: [
                    { data: 'code', orderable: true, searchable: true },
                    { data: 'participation_type', orderable: true, searchable: true },
                    { data: 'status', orderable: true, searchable: true },
                    { data: 'issued_to', orderable: false, searchable: false },
                    { data: 'batch_code', orderable: true, searchable: true },
                    { data: 'registered', orderable: false, searchable: false },
                    { data: 'created_at', orderable: true, searchable: false },
                ],
                order: [[6, 'desc']],
                createdRow: function(row, data, dataIndex) {
                    $('td', row).eq(0).html(data.code);
                    $('td', row).eq(2).html(data.status);
                    $('td', row).eq(3).html(data.issued_to);
                    $('td', row).eq(5).html(data.registered);
                }
            });

            $('#apply-status-filter').on('click', function(e) {
                e.preventDefault();
                table.ajax.reload();
            });

            $('#reset-status-filter').on('click', function() {
                $('#status-filter').val('');
                table.ajax.reload();
            });

            $(document).on('click', '.js-copy-key', async function() {
                const key = this.getAttribute('data-key') || '';
                if (!key) return;
                const originalHtml = this.innerHTML;
                const originalTitle = this.getAttribute('title') || '';
                try {
                    await navigator.clipboard.writeText(key);
                    this.innerHTML = '<i class="bi bi-check2"></i>';
                    this.setAttribute('title', 'Copied');
                    this.setAttribute('aria-label', 'Copied');
                    setTimeout(() => {
                        this.innerHTML = originalHtml;
                        this.setAttribute('title', originalTitle || 'Copy key');
                        this.setAttribute('aria-label', originalTitle || 'Copy key');
                    }, 1200);
                } catch (err) {
                    alert('Copy failed. Please copy manually: ' + key);
                }
            });

            function updateExportLink() {
                const status = document.getElementById('status-filter')?.value || '';
                const base = '{{ route('invitation-keys.export') }}';
                const url = status ? `${base}?status=${encodeURIComponent(status)}` : base;
                $('#export-csv').attr('href', url);
            }

            $(document).on('submit', 'form[action="{{ route('invitation-keys.import') }}"]', function() {
                setTimeout(function() {
                    table.ajax.reload();
                }, 400);
            });

            const modalEl = document.getElementById('batchDetailsModal');
            const modal = modalEl ? new bootstrap.Modal(modalEl) : null;
            const batchBody = document.getElementById('batch-details-body');
            const batchCodeLabel = document.getElementById('batch-code-label');
            const batchCountLabel = document.getElementById('batch-count-label');

            $(document).on('click', '.js-batch-details', function() {
                const batchCode = this.getAttribute('data-batch') || '';
                if (!batchCode || !batchBody) return;
                batchCodeLabel.textContent = batchCode;
                batchCountLabel.textContent = '...';
                batchBody.innerHTML = '<tr><td colspan="8" class="text-muted text-center">Loading...</td></tr>';

                fetch('{{ route('invitation-keys.batch', 'BATCH_CODE') }}'.replace('BATCH_CODE', encodeURIComponent(batchCode)))
                    .then(resp => resp.json())
                    .then(data => {
                        batchCountLabel.textContent = String(data.count || 0);
                        if (!data.keys || data.keys.length === 0) {
                            batchBody.innerHTML = '<tr><td colspan="8" class="text-muted text-center">No keys found.</td></tr>';
                            return;
                        }
                        batchBody.innerHTML = data.keys.map(function(row) {
                            return '<tr>'
                                + '<td>' + row.code + '</td>'
                                + '<td>' + row.status + '</td>'
                                + '<td>' + row.participation_type + '</td>'
                                + '<td>' + row.issued_to_name + '</td>'
                                + '<td>' + row.issued_to_mobile + '</td>'
                                + '<td>' + row.issued_to_email + '</td>'
                                + '<td>' + row.registered + '</td>'
                                + '<td>' + row.created_at + '</td>'
                                + '</tr>';
                        }).join('');
                    })
                    .catch(() => {
                        batchCountLabel.textContent = '0';
                        batchBody.innerHTML = '<tr><td colspan="8" class="text-muted text-center">Failed to load details.</td></tr>';
                    });

                if (modal) {
                    modal.show();
                }
            });

            updateExportLink();
            $('#status-filter').on('change', updateExportLink);
        })();
    </script>
@endpush
@endsection
