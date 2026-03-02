@extends('layouts.app')

@section('title', 'Invitation history')

@php
    $participationTypes = $participationTypes ?? collect();
    if ($participationTypes->isEmpty()) {
        $participationTypes = collect([
            (object) ['slug' => 'delegate', 'name' => 'Delegate'],
            (object) ['slug' => 'speaker', 'name' => 'Speaker'],
            (object) ['slug' => 'official', 'name' => 'Official'],
            (object) ['slug' => 'partner', 'name' => 'Partner'],
            (object) ['slug' => 'sponsor', 'name' => 'Sponsor'],
        ]);
    }
@endphp

@section('content')
    <div class="row g-4 py-3">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h5 class="fw-semibold mb-0">Invitation history</h5>
                            <small class="text-muted">Use filters to find older invitations</small>
                        </div>
                        <div>
                            <a href="{{ route('invitations.index') }}" class="btn btn-sm btn-outline-secondary">Back to latest 20</a>
                        </div>
                    </div>

                    <form method="GET" action="{{ route('invitations.history') }}" class="row g-3 mb-3">
                        <div class="col-md-3">
                            <input type="text" name="q" value="{{ request('q') }}" class="form-control" placeholder="Search name, mobile or email">
                        </div>
                        <div class="col-md-2">
                            <select name="status" class="form-select">
                                <option value="">-- Status --</option>
                                <option value="pending" {{ request('status')=='pending' ? 'selected' : '' }}>Pending</option>
                                <option value="registered" {{ request('status')=='registered' ? 'selected' : '' }}>Registered</option>
                                <option value="cancelled" {{ request('status')=='cancelled' ? 'selected' : '' }}>Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select name="category_id" class="form-select">
                                <option value="">-- Category --</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" {{ (string)request('category_id') === (string)$category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select name="participation_type" class="form-select">
                                <option value="">-- Participation type --</option>
                                @foreach($participationTypes as $type)
                                    <option value="{{ $type->slug }}" {{ request('participation_type') === $type->slug ? 'selected' : '' }}>
                                        {{ $type->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select name="import_source" class="form-select">
                                <option value="">-- Import source --</option>
                                <option value="manual" {{ request('import_source') === 'manual' ? 'selected' : '' }}>Manual</option>
                                <option value="excel" {{ request('import_source') === 'excel' ? 'selected' : '' }}>Excel</option>
                            </select>
                        </div>
                        <div class="col-md-1"></div>

                        <div class="col-md-3">
                            <input type="date" name="date_from" value="{{ request('date_from') }}" class="form-control" placeholder="From">
                        </div>
                        <div class="col-md-3">
                            <input type="date" name="date_to" value="{{ request('date_to') }}" class="form-control" placeholder="To">
                        </div>

                        <div class="col-md-6 text-end">
                            <button class="btn btn-primary">Filter</button>
                            <a href="{{ route('invitations.history') }}" class="btn btn-outline-secondary">Reset</a>
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table id="invitation-history-table" class="table table-striped align-middle" style="width:100%">
                            <thead>
                                <tr>
                                    <th>Invitee</th>
                                    <th>Mobile</th>
                                    <th>Status</th>
                                    <th>Category</th>
                                    <th>Imported</th>
                                    <th>Created</th>
                                    <th>Link</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($invitations as $invitation)
                                    <tr>
                                        <td>
                                            <strong>{{ $invitation->invitee_name }}</strong><br>
                                            <small class="text-muted">{{ $invitation->email ?? '—' }}</small>
                                        </td>
                                        <td>{{ $invitation->mobile }}</td>
                                        <td>
                                            <span class="badge text-bg-{{ $invitation->status === 'registered' ? 'success' : 'secondary' }}">
                                                {{ ucfirst($invitation->status) }}
                                            </span>
                                        </td>
                                        <td>{{ $invitation->category?->name ?? '—' }}</td>
                                        <td>
                                            {{ $invitation->import_source ? ucfirst($invitation->import_source) : '—' }}
                                            @if($invitation->importedBy)
                                                <div class="text-muted small">{{ $invitation->importedBy->name }}</div>
                                            @endif
                                        </td>
                                        <td><small class="text-muted">{{ $invitation->created_at->format('Y-m-d H:i') }}</small></td>
                                        <td>
                                            <small class="text-break">{{ route('registration.create', $invitation->token) }}</small>
                                        </td>
                                        <td>
                                            <div class="d-flex flex-column gap-1">
                                                <button type="button" class="btn btn-sm btn-outline-secondary js-copy-link" data-link="{{ route('registration.create', $invitation->token) }}">
                                                    Copy link
                                                </button>
                                                @if($invitation->status !== 'registered')
                                                    <a class="btn btn-sm btn-outline-primary" href="{{ route('invitations.manual.create', $invitation) }}">
                                                        Manual registration
                                                    </a>
                                                @else
                                                    <span class="text-muted small">Registered</span>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">No invitations found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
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
            document.addEventListener('click', function(e){
                const btn = e.target.closest('.js-copy-link');
                if (!btn) return;
                const link = btn.getAttribute('data-link');
                if (!link) return;
                const onSuccess = function() {
                    btn.textContent = 'Copied';
                    setTimeout(function(){ btn.textContent = 'Copy link'; }, 1200);
                };
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(link).then(onSuccess);
                    return;
                }
                const temp = document.createElement('input');
                temp.value = link;
                document.body.appendChild(temp);
                temp.select();
                document.execCommand('copy');
                document.body.removeChild(temp);
                onSuccess();
            });
        })();
    </script>
    <script>
        (function(){
            const table = $('#invitation-history-table').DataTable({
                order: [[5, 'desc']],
                pageLength: 25,
                lengthMenu: [10, 25, 50, 100],
                columnDefs: [
                    { orderable: false, targets: [7] }
                ]
            });
        })();
    </script>
@endpush
