@extends('layouts.app')

@section('title', 'Public Interest')

@section('content')
    <div class="d-flex flex-wrap gap-3 align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">Public Interest</h3>
            <p class="text-muted mb-0">Submissions from the public interest form.</p>
        </div>
        <div class="ms-auto">
            <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to Reports
            </a>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <form id="public-interest-filters" class="row g-3 mb-3">
                <div class="col-md-3">
                    <input type="text" name="first_name" value="" class="form-control" placeholder="First name">
                </div>
                <div class="col-md-3">
                    <input type="text" name="last_name" value="" class="form-control" placeholder="Last name">
                </div>
                <div class="col-md-3">
                    <input type="text" name="email" value="" class="form-control" placeholder="Email">
                </div>
                <div class="col-md-3">
                    <input type="text" name="phone" value="" class="form-control" placeholder="Phone">
                </div>
                <div class="col-md-3">
                    <select name="participation_type" class="form-select">
                        <option value="">All categories</option>
                        <option value="delegate">Delegate</option>
                        <option value="exhibitor">Exhibitor</option>
                        <option value="partner">Partner</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="text" name="organization" value="" class="form-control" placeholder="Organization">
                </div>
                <div class="col-md-3">
                    <input type="text" name="designation" value="" class="form-control" placeholder="Designation">
                </div>
                <div class="col-md-3">
                    <input type="date" name="date_from" class="form-control" placeholder="From">
                </div>
                <div class="col-md-3">
                    <input type="date" name="date_to" class="form-control" placeholder="To">
                </div>
                <div class="col-12 text-end">
                    <button id="apply-public-interest-filters" class="btn btn-primary">Apply filters</button>
                    <button id="reset-public-interest-filters" type="button" class="btn btn-outline-secondary">Reset</button>
                    <a id="export-public-interest-csv" href="{{ route('reports.public-interest.export') }}"
                        class="btn btn-outline-primary ms-2">Export CSV</a>
                </div>
            </form>

            <div class="table-responsive">
                <table id="public-interest-table" class="table table-striped" style="width:100%">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Category</th>
                            <th>Organization</th>
                            <th>Submitted</th>
                            <th>Status</th>
                            <th>Action</th>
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
            const table = $('#public-interest-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route('reports.public-interest.data') }}',
                    data: function(d) {
                        $('#public-interest-filters').serializeArray().forEach(function(item) {
                            d[item.name] = item.value;
                        });
                    }
                },
                columns: [
                    { data: 'name', orderable: true, searchable: true },
                    { data: 'email', orderable: true, searchable: true },
                    { data: 'phone', orderable: true, searchable: true },
                    { data: 'participation_type', orderable: true, searchable: false },
                    { data: 'organization', orderable: true, searchable: true },
                    { data: 'created_at', orderable: true, searchable: false },
                    { data: 'status', orderable: false, searchable: false },
                    { data: 'actions', orderable: false, searchable: false },
                ],
                order: [[5, 'desc']],
                drawCallback: function() {
                    const params = $('#public-interest-filters').serialize();
                    $('#export-public-interest-csv').attr(
                        'href',
                        '{{ route('reports.public-interest.export') }}' + (params ? ('?' + params) : '')
                    );
                },
                createdRow: function(row, data) {
                    $('td', row).eq(4).html(data.organization);
                    $('td', row).eq(6).html(data.status);
                    $('td', row).eq(7).html(data.actions);
                }
            });

            $('#apply-public-interest-filters').on('click', function(e) {
                e.preventDefault();
                table.ajax.reload();
            });

            $('#reset-public-interest-filters').on('click', function() {
                $('#public-interest-filters')[0].reset();
                table.ajax.reload();
            });
        })();
    </script>
@endpush
@endsection
