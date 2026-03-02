@extends('layouts.app')

@section('title', 'User management')

@section('content')
    <div class="row g-4 py-3">
        <div class="col-lg-4">
            <div class="card h-100">
                <div class="card-body">
                    <h5 class="fw-semibold mb-3">Create user</h5>

                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('users.store') }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Name</label>
                            <input type="text" name="name" class="form-control" value="{{ old('name') }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control" value="{{ old('email') }}">
                            <div class="form-text">Optional. Leave blank if the user signs in with mobile only.</div>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Mobile</label>
                            <input type="text" name="mobile" class="form-control" value="{{ old('mobile') }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Module access</label>
                            <select name="user_type" class="form-select" required>
                                @foreach($typeOptions as $value => $label)
                                    <option value="{{ $value }}" {{ old('user_type') === $value ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select" required>
                                @foreach($statusOptions as $value => $label)
                                    <option value="{{ $value }}" {{ old('status', \App\Models\User::STATUS_ACTIVE) === $value ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" name="password" class="form-control" required minlength="8">
                        </div>
                        <div class="d-grid">
                            <button class="btn btn-primary">Create user</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h5 class="fw-semibold mb-0">Managed users</h5>
                            <small class="text-muted">Only administrator-facing modules are listed here.</small>
                        </div>
                    </div>

                    <!-- Filter Form -->
                    <div class="mb-4">
                        <div class="row g-2">
                            <div class="col-md-3">
                                <select id="filter-user-type" class="form-select">
                                    <option value="">All modules</option>
                                    @foreach($typeOptions as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-2">
                                <select id="filter-status" class="form-select">
                                    <option value="">All status</option>
                                    @foreach($statusOptions as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <button id="apply-filters" class="btn btn-primary">Apply Filters</button>
                                <button id="clear-filters" class="btn btn-outline-secondary">Clear</button>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table id="users-table" class="table table-striped" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Module</th>
                                    <th>Email / Mobile</th>
                                    <th>Status</th>
                                    <th>Last login</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit User Modals Container -->
    <div id="edit-modals-container"></div>
@endsection

@push('scripts')
    <link rel="stylesheet" href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap5.min.css">
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap5.min.js"></script>

    <script>
        (function() {
            const typeOptions = @json($typeOptions);
            const statusOptions = @json($statusOptions);

            const usersTable = $('#users-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route('users.data') }}',
                    data: function(d) {
                        d.user_type = $('#filter-user-type').val();
                        d.status = $('#filter-status').val();
                    }
                },
                columns: [
                    { data: 'name', orderable: true, searchable: true },
                    { data: 'user_type', orderable: true, searchable: false },
                    { data: 'email', orderable: false, searchable: true },
                    { data: 'status', orderable: true, searchable: false },
                    { data: 'last_logged_in_at', orderable: true, searchable: false },
                    { data: 'actions', orderable: false, searchable: false },
                ],
                order: [[0, 'asc']],
                createdRow: function(row, data, dataIndex) {
                    $('td', row).eq(0).html(data.name);
                    $('td', row).eq(2).html(data.email);
                    $('td', row).eq(3).html(data.status);
                    $('td', row).eq(5).html(data.actions);

                    // Create edit modal for this user
                    const modalHtml = `
                        <div class="modal fade" id="editUser-${data.user_id}" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-dialog-centered">
                                <div class="modal-content">
                                    <form method="POST" action="{{ route('users.index') }}/${data.user_id}">
                                        <input type="hidden" name="_token" value="{{ csrf_token() }}">
                                        <input type="hidden" name="_method" value="PUT">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Edit ${data.user_data.name}</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label">Name</label>
                                                <input type="text" name="name" value="${data.user_data.name}" class="form-control" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Email</label>
                                                <input type="email" name="email" value="${data.user_data.email || ''}" class="form-control">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Mobile</label>
                                                <input type="text" name="mobile" value="${data.user_data.mobile}" class="form-control" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Module access</label>
                                                <select name="user_type" class="form-select" required>
                                                    ${Object.entries(typeOptions).map(([value, label]) => 
                                                        `<option value="${value}" ${data.user_data.user_type === value ? 'selected' : ''}>${label}</option>`
                                                    ).join('')}
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Status</label>
                                                <select name="status" class="form-select" required>
                                                    ${Object.entries(statusOptions).map(([value, label]) => 
                                                        `<option value="${value}" ${data.user_data.status === value ? 'selected' : ''}>${label}</option>`
                                                    ).join('')}
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Reset password</label>
                                                <input type="password" name="password" class="form-control" minlength="8">
                                                <div class="form-text">Leave blank to keep the current password.</div>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button class="btn btn-primary">Save changes</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    `;

                    // Remove existing modal if present
                    $(`#editUser-${data.user_id}`).remove();
                    // Append new modal
                    $('#edit-modals-container').append(modalHtml);
                }
            });

            // Apply filters
            $('#apply-filters').on('click', function() {
                usersTable.ajax.reload();
            });

            // Clear filters
            $('#clear-filters').on('click', function() {
                $('#filter-user-type').val('');
                $('#filter-status').val('');
                usersTable.ajax.reload();
            });

            // Reload table after form submission
            $(document).on('submit', '#edit-modals-container form', function() {
                setTimeout(function() {
                    usersTable.ajax.reload();
                }, 400);
            });
        })();
    </script>
@endpush
