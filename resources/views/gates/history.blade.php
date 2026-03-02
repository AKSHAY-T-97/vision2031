@extends('layouts.app')

@section('title', 'Gate scans')

@section('content')
    <div class="row g-4 py-3">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-start align-items-md-center gap-2 mb-3">
                        <div>
                            <h5 class="fw-semibold mb-0">Past scans - {{ $gate->name }}</h5>
                            <small class="text-muted">Your latest scans for this gate</small>
                        </div>
                        <div class="d-flex flex-column flex-md-row gap-2 align-items-stretch align-items-md-center w-100 w-md-auto">
                            <select id="gate-history-select" class="form-select form-select-sm w-100 w-md-auto">
                                @foreach($gates as $g)
                                    <option value="{{ $g->id }}" {{ $g->id === $gate->id ? 'selected' : '' }}>{{ $g->name }}</option>
                                @endforeach
                            </select>
                            <select id="gate-history-session" class="form-select form-select-sm w-100 w-md-auto">
                                <option value="">All sessions</option>
                                @foreach($sessions as $session)
                                    <option value="{{ $session->id }}" {{ (string) $session->id === (string) $sessionId ? 'selected' : '' }}>
                                        {{ $session->name }}
                                    </option>
                                @endforeach
                            </select>
                            <select id="gate-history-activity" class="form-select form-select-sm w-100 w-md-auto">
                                <option value="">All activities</option>
                                @foreach($activities as $activity)
                                    <option value="{{ $activity->id }}" {{ (string) $activity->id === (string) $activityId ? 'selected' : '' }}>
                                        {{ $activity->name }}
                                    </option>
                                @endforeach
                            </select>
                            <a href="{{ route('gates.scan', $gate->id) }}" class="btn btn-sm btn-outline-primary w-100 w-md-auto">Open scanner</a>
                            <a href="{{ route('gates.index') }}" class="btn btn-sm btn-outline-secondary w-100 w-md-auto">Back to gates</a>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-md-3">
                            <div class="border rounded p-3 h-100">
                                <div class="text-muted small">Total scans</div>
                                <div class="fs-5 fw-semibold">{{ $stats['total'] }}</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="border rounded p-3 h-100">
                                <div class="text-muted small">Success</div>
                                <div class="fs-5 fw-semibold text-success">{{ $stats['success'] }}</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="border rounded p-3 h-100">
                                <div class="text-muted small">Already scanned</div>
                                <div class="fs-5 fw-semibold text-info">{{ $stats['already_scanned'] }}</div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="border rounded p-3 h-100">
                                <div class="text-muted small">Failed</div>
                                <div class="fs-5 fw-semibold text-warning">{{ $stats['failed'] }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table id="gate-history-table" class="table table-striped align-middle mb-0" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Registration</th>
                                    <th>Session</th>
                                    <th>Activity</th>
                                    <th>When</th>
                                    <th>Result</th>
                                    <th>Payload</th>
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
            const gateSelect = document.getElementById('gate-history-select');
            const sessionSelect = document.getElementById('gate-history-session');
            const activitySelect = document.getElementById('gate-history-activity');
            gateSelect?.addEventListener('change', function() {
                const gateId = this.value;
                if (!gateId) return;
                window.location.href = '{{ route('gates.scans.history', ':gate') }}'.replace(':gate', gateId);
            });

            sessionSelect?.addEventListener('change', function() {
                const gateId = gateSelect?.value;
                if (!gateId) return;
                const url = new URL('{{ route('gates.scans.history', $gate->id) }}', window.location.origin);
                const sessionId = this.value;
                if (sessionId) {
                    url.searchParams.set('session_id', sessionId);
                }
                const activityId = activitySelect?.value;
                if (activityId) {
                    url.searchParams.set('activity_id', activityId);
                }
                window.location.href = url.toString();
            });

            activitySelect?.addEventListener('change', function() {
                const gateId = gateSelect?.value;
                if (!gateId) return;
                const url = new URL('{{ route('gates.scans.history', $gate->id) }}', window.location.origin);
                const sessionId = sessionSelect?.value;
                const activityId = this.value;
                if (sessionId) {
                    url.searchParams.set('session_id', sessionId);
                }
                if (activityId) {
                    url.searchParams.set('activity_id', activityId);
                }
                window.location.href = url.toString();
            });

            $('#gate-history-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route('gates.scans.data', $gate->id) }}',
                    data: function(d) {
                        const sessionId = sessionSelect?.value;
                        if (sessionId) {
                            d.session_id = sessionId;
                        }
                        const activityId = activitySelect?.value;
                        if (activityId) {
                            d.activity_id = activityId;
                        }
                    },
                },
                columns: [
                    { data: 'registration' },
                    { data: 'session' },
                    { data: 'activity' },
                    { data: 'scanned_at' },
                    { data: 'result' },
                    { data: 'payload' },
                ],
                order: [[3, 'desc']],
                searching: true,
                paging: true,
            });
        })();
    </script>
@endpush
