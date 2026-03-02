@extends('layouts.app')

@section('title', 'Edit Gate')

@section('content')
    <div class="row g-4 py-3">
        <div class="col-md-8">
            <div class="card">
                <div class="card-body">
                    <h5 class="fw-semibold mb-3">Edit Gate - {{ $gate->name }}</h5>

                    @if(session('status'))
                        <div class="alert alert-success">{{ session('status') }}</div>
                    @endif

                    <form method="POST" action="{{ route('gates.update', $gate->id) }}">
                        @csrf
                        @method('PUT')
                        <div class="mb-3">
                            <label class="form-label">Name</label>
                            <input name="name" value="{{ old('name', $gate->name) }}" class="form-control @error('name') is-invalid @enderror" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Code</label>
                            <input name="code" value="{{ old('code', $gate->code) }}" class="form-control @error('code') is-invalid @enderror" required>
                            @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Description</label>
                            <textarea name="description" class="form-control @error('description') is-invalid @enderror">{{ old('description', $gate->description) }}</textarea>
                            @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="mb-3 form-check">
                            <input type="hidden" name="once_per_qr" value="0">
                            <input type="checkbox" name="once_per_qr" value="1" class="form-check-input" id="once_per_qr" {{ old('once_per_qr', $gate->once_per_qr) ? 'checked' : '' }}>
                            <label class="form-check-label" for="once_per_qr">Allow only one scan per QR</label>
                        </div>
                        <button type="submit" class="btn btn-primary">Update</button>
                        <a href="{{ route('gates.index') }}" class="btn btn-link">Cancel</a>
                    </form>

                </div>
            </div>

            <div class="card mt-3">
                <div class="card-body">
                    <h5 class="fw-semibold mb-3">Sessions</h5>

                    <form method="POST" action="{{ route('gates.sessions.store', $gate->id) }}" class="row g-2">
                        @csrf
                        <div class="col-md-3"><input name="name" placeholder="Session name" class="form-control"></div>
                        <div class="col-md-3"><input name="start_at" type="datetime-local" class="form-control"></div>
                        <div class="col-md-3"><input name="end_at" type="datetime-local" class="form-control"></div>
                        <div class="col-md-2"><input name="registration_limit" type="number" min="0" placeholder="Reg limit" class="form-control"></div>
                        <div class="col-md-2"><input name="entry_limit" type="number" min="0" placeholder="Entry limit" class="form-control"></div>
                        <div class="col-md-2">
                            <select name="status" class="form-select">
                                @foreach($statusOptions as $value => $label)
                                    <option value="{{ $value }}" {{ $loop->first ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-1"><button class="btn btn-primary w-100">Add</button></div>
                    </form>

                    <ul class="list-group mt-3">
                        @foreach($sessions as $s)
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <strong>{{ $s->name ?? 'Session ' . $s->id }}</strong>
                                    <span class="badge bg-light text-dark ms-2">{{ $statusOptions[$s->status] ?? ucfirst($s->status ?? 'status') }}</span>
                                    <br>
                                    <small class="text-muted">{{ optional($s->start_at)->format('d M H:i') }} - {{ optional($s->end_at)->format('d M H:i') }}</small>
                                    <br>
                                    <small class="text-muted">Reg limit: {{ $s->registration_limit ?? '—' }} | Entry limit: {{ $s->entry_limit ?? '—' }}</small>
                                </div>
                                <div class="d-flex gap-2">
                                    <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#sessionModal-{{ $s->id }}">Edit</button>
                                    <form method="POST" action="{{ route('gates.sessions.destroy', [$gate->id, $s->id]) }}" onsubmit="return confirm('Delete this session?');">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger">Delete</button>
                                    </form>
                                </div>
                            </li>

                            <!-- Edit Session Modal -->
                            <div class="modal fade" id="sessionModal-{{ $s->id }}" tabindex="-1" aria-labelledby="sessionModalLabel-{{ $s->id }}" aria-hidden="true">
                                <div class="modal-dialog modal-dialog-centered">
                                    <div class="modal-content">
                                        <form method="POST" action="{{ route('gates.sessions.update', [$gate->id, $s->id]) }}">
                                            @csrf
                                            @method('PUT')
                                            <div class="modal-header">
                                                <h5 class="modal-title" id="sessionModalLabel-{{ $s->id }}">Edit Session</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label">Session name</label>
                                                    <input name="name" value="{{ old('name', $s->name) }}" class="form-control">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Start at</label>
                                                    <input name="start_at" type="datetime-local" value="{{ old('start_at', optional($s->start_at)->format('Y-m-d\TH:i')) }}" class="form-control">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">End at</label>
                                                    <input name="end_at" type="datetime-local" value="{{ old('end_at', optional($s->end_at)->format('Y-m-d\TH:i')) }}" class="form-control">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Status</label>
                                                    <select name="status" class="form-select">
                                                        @foreach($statusOptions as $value => $label)
                                                            <option value="{{ $value }}" {{ old('status', $s->status) === $value ? 'selected' : '' }}>{{ $label }}</option>
                                                        @endforeach
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Registration limit</label>
                                                    <input name="registration_limit" type="number" min="0" value="{{ old('registration_limit', $s->registration_limit) }}" class="form-control">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Entry limit</label>
                                                    <input name="entry_limit" type="number" min="0" value="{{ old('entry_limit', $s->entry_limit) }}" class="form-control">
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
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card">
                <div class="card-body">
                    <h5 class="fw-semibold mb-3">Danger zone</h5>
                    <form method="POST" action="{{ route('gates.destroy', $gate->id) }}">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-danger">Delete gate (soft)</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
