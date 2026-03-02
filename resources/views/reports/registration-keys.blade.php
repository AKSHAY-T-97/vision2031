@extends('layouts.app')

@section('title', 'Registration Keys')

@section('content')
    <div class="d-flex flex-wrap gap-3 align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">Registration Keys</h3>
            <p class="text-muted mb-0">Generate keys and track usage for self registrations.</p>
        </div>
        <div class="ms-auto">
            <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to reports
            </a>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <h5 class="fw-semibold">Generate new keys</h5>
            <form method="POST" action="{{ route('reports.keys.store') }}" class="row g-3">
                @csrf
                <div class="col-md-3">
                    <label class="form-label">Prefix</label>
                    <input type="text" name="prefix" value="{{ old('prefix', 'SR') }}"
                        class="form-control @error('prefix') is-invalid @enderror">
                    @error('prefix')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Participation Type *</label>
                    <select name="participation_type" class="form-select @error('participation_type') is-invalid @enderror" required>
                        <option value="">-- Select --</option>
                        @foreach($participationTypes as $type)
                            <option value="{{ $type->slug }}" {{ old('participation_type') === $type->slug ? 'selected' : '' }}>
                                {{ $type->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('participation_type')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-3">
                    <label class="form-label">Quantity *</label>
                    <input type="number" name="quantity" min="1" max="200" value="{{ old('quantity', 10) }}"
                        class="form-control @error('quantity') is-invalid @enderror" required>
                    @error('quantity')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button class="btn btn-primary">Generate keys</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="d-flex justify-content-end mb-3">
                <a href="{{ route('reports.keys.export') }}" class="btn btn-outline-primary">
                    <i class="bi bi-download me-1"></i> Export CSV
                </a>
            </div>
            <div class="table-responsive">
                <table id="registration-keys-table" class="table table-striped" style="width:100%">
                    <thead>
                        <tr>
                            <th>Key</th>
                            <th>Participation</th>
                            <th>Status</th>
                            <th>Registered By</th>
                            <th>Registered At</th>
                            <th>Created By</th>
                            <th>Created At</th>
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
            const table = $('#registration-keys-table').DataTable({
                processing: true,
                serverSide: true,
                ajax: {
                    url: '{{ route('reports.keys.data') }}'
                },
                columns: [
                    { data: 'code', orderable: true, searchable: true },
                    { data: 'participation_type', orderable: true, searchable: true },
                    { data: 'status', orderable: true, searchable: true },
                    { data: 'used_by', orderable: false, searchable: false },
                    { data: 'registered_at', orderable: true, searchable: false },
                    { data: 'created_by', orderable: true, searchable: false },
                    { data: 'created_at', orderable: true, searchable: false },
                    { data: 'actions', orderable: false, searchable: false },
                ],
                order: [[6, 'desc']],
                createdRow: function(row, data, dataIndex) {
                    $('td', row).eq(0).html(data.code);
                    $('td', row).eq(1).html(data.participation_type);
                    $('td', row).eq(2).html(data.status);
                    $('td', row).eq(3).html(data.used_by);
                    $('td', row).eq(7).html(data.actions);
                }
            });

            $(document).on('submit', 'form[action="{{ route('reports.keys.store') }}"]', function() {
                setTimeout(function() {
                    table.ajax.reload();
                }, 400);
            });
            $(document).on('submit', '#registration-keys-table form', function() {
                setTimeout(function() {
                    table.ajax.reload();
                }, 400);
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
        })();
    </script>
@endpush
@endsection
