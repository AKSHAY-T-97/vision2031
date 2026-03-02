@extends('layouts.app')

@section('title', 'Gate scans report')

@section('content')
    <div class="row g-4 py-3">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <h5 class="fw-semibold mb-3">Gate scans</h5>

                    <form id="gate-filters" class="row g-2 mb-3">
                        <div class="col-md-2">
                            <select name="gate_id" class="form-select">
                                <option value="">All gates</option>
                                @foreach($gates as $g)
                                    <option value="{{ $g->id }}" {{ request('gate_id') == $g->id ? 'selected' : '' }}>{{ $g->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="result" class="form-select">
                                <option value="">All results</option>
                                <option value="success" {{ request('result') == 'success' ? 'selected' : '' }}>Success</option>
                                <option value="already_scanned" {{ request('result') == 'already_scanned' ? 'selected' : '' }}>Already scanned</option>
                                <option value="failed" {{ request('result') == 'failed' ? 'selected' : '' }}>Failed</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="session_id" class="form-select">
                                <option value="">All sessions</option>
                                @foreach($sessions as $s)
                                    <option value="{{ $s->id }}" {{ request('session_id') == $s->id ? 'selected' : '' }}>{{ $s->name ? $s->name . ' — ' : '' }}{{ optional($s->start_at)->format('d M H:i') }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="activity_id" class="form-select">
                                <option value="">All activities</option>
                                @foreach($activities as $activity)
                                    <option value="{{ $activity->id }}" {{ request('activity_id') == $activity->id ? 'selected' : '' }}>{{ $activity->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="scanner_id" class="form-select">
                                <option value="">All scanners</option>
                                @foreach($scanners as $scanner)
                                    <option value="{{ $scanner->id }}" {{ request('scanner_id') == $scanner->id ? 'selected' : '' }}>{{ $scanner->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control">
                        </div>
                        <div class="col-md-2">
                            <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control">
                        </div>
                        <div class="col-12 col-md-2 text-end d-grid gap-2 d-md-flex justify-content-md-end">
                            <button id="apply-gate-filters" type="button" class="btn btn-primary w-100">Apply filters</button>
                            <button id="reset-gate-filters" type="button" class="btn btn-outline-secondary w-100">Reset</button>
                        </div>
                    </form>

                    <div class="row g-2 mb-3">
                        <div class="col-md-3">
                            <div class="border rounded p-3 h-100">
                                <div class="text-muted small">Total scans</div>
                                <div class="fs-5 fw-semibold" id="stat-total">{{ $stats['total'] ?? 0 }}</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="border rounded p-3 h-100">
                                <div class="text-muted small">Success</div>
                                <div class="fs-5 fw-semibold text-success" id="stat-success">{{ $stats['success'] ?? 0 }}</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="border rounded p-3 h-100">
                                <div class="text-muted small">Already scanned</div>
                                <div class="fs-5 fw-semibold text-info" id="stat-already">{{ $stats['already_scanned'] ?? 0 }}</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="border rounded p-3 h-100">
                                <div class="text-muted small">Failed</div>
                                <div class="fs-5 fw-semibold text-warning" id="stat-failed">{{ $stats['failed'] ?? 0 }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end mb-2">
                        <a id="export-gates-csv" href="{{ route('gates.export') }}" class="btn btn-outline-primary btn-sm">Export CSV</a>
                    </div>

                    <div class="table-responsive">
                        <table id="gates-table" class="table table-striped" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Gate</th>
                                    <th>Session</th>
                                    <th>Activity</th>
                                    <th>Registration</th>
                                    <th>Scanner</th>
                                    <th>When</th>
                                    <th>Result</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>

                    <div class="mt-3"><!-- pagination handled by DataTables --></div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <script>
        (function(){
            const table = $('#gates-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route('gates.data') }}',
                    data: function(d){
                        $('#gate-filters').serializeArray().forEach(function(item){ d[item.name] = item.value; });
                    }
                },
                columns: [
                    { data: 'gate' },
                    { data: 'session' },
                    { data: 'activity' },
                    { data: 'registration' },
                    { data: 'scanner' },
                    { data: 'scanned_at' },
                    { data: 'result' },
                ],
                order: [[5, 'desc']]
            });

            const updateExportLink = function(){
                const params = $('#gate-filters').serialize();
                $('#export-gates-csv').attr('href', '{{ route('gates.export') }}' + (params ? ('?' + params) : ''));
            };

            const updateStats = function(){
                const params = $('#gate-filters').serialize();
                fetch('{{ route('gates.stats') }}' + (params ? ('?' + params) : ''), {
                    headers: { 'Accept': 'application/json' }
                })
                .then(r => r.json())
                .then(data => {
                    $('#stat-total').text(data.total ?? 0);
                    $('#stat-success').text(data.success ?? 0);
                    $('#stat-already').text(data.already_scanned ?? 0);
                    $('#stat-failed').text(data.failed ?? 0);
                })
                .catch(() => {});
            };

            $('#apply-gate-filters').on('click', function(e){
                e.preventDefault();
                table.ajax.reload();
                updateExportLink();
                updateStats();
            });

            $('#reset-gate-filters').on('click', function(e){
                e.preventDefault();
                $('#gate-filters')[0].reset();
                table.ajax.reload();
                updateExportLink();
                updateStats();
            });

            updateExportLink();
            updateStats();
        })();
    </script>
@endpush
