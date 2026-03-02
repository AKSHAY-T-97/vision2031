@extends('layouts.app')

@section('title', 'All invitations')

@section('content')
    <div class="row g-4 py-3">
        <div class="col-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h5 class="fw-semibold mb-0">All invitations</h5>
                            <small class="text-muted">Advanced filters are applied via the form below</small>
                        </div>
                    </div>

                    <form method="GET" action="{{ route('invitations.all') }}" class="row g-3 mb-3">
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
                        <div class="col-md-2">
                            <select name="category_id" class="form-select">
                                <option value="">-- Category --</option>
                                @foreach($categories as $category)
                                    <option value="{{ $category->id }}" {{ (string)request('category_id') === (string)$category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="inviter_id" class="form-select">
                                <option value="">-- Inviter --</option>
                                @foreach($users as $user)
                                    <option value="{{ $user->id }}" {{ (string)request('inviter_id') === (string)$user->id ? 'selected' : '' }}>{{ $user->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="import_source" class="form-select">
                                <option value="">-- Import source --</option>
                                <option value="manual" {{ request('import_source')=='manual' ? 'selected' : '' }}>Manual</option>
                                <option value="excel" {{ request('import_source')=='excel' ? 'selected' : '' }}>Excel</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <select name="imported_by" class="form-select">
                                <option value="">-- Imported by --</option>
                                @foreach($importers as $importer)
                                    <option value="{{ $importer->id }}" {{ (string)request('imported_by') === (string)$importer->id ? 'selected' : '' }}>{{ $importer->name }}</option>
                                @endforeach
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
                            <a href="{{ route('invitations.all') }}" class="btn btn-outline-secondary">Reset</a>
                            
                        </div>
                    </form>

                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Invitee</th>
                                    <th>Mobile</th>
                                    <th>Status</th>
                                    <th>Category</th>
                                    <th>Inviter</th>
                                    <th>Imported</th>
                                    <th>Created</th>
                                    <th>Link</th>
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
                                        <td>{{ $invitation->inviter?->name ?? '—' }}</td>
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
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="8" class="text-center text-muted py-4">No invitations found.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-3">
                        {{ $invitations->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
