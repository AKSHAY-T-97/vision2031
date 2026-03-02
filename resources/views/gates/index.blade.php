@extends('layouts.app_scan')

@section('title', 'Gates')

@section('content')
    <div class="row g-4 py-3">
        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <h5 class="fw-semibold mb-3">Create Gate</h5>
                        @if(auth()->user()->isType('report'))
                            @if($errors->any())
                                <div class="alert alert-danger">
                                    <ul class="mb-0">
                                        @foreach($errors->all() as $err)
                                            <li>{{ $err }}</li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('gates.store') }}">
                                @csrf
                                <div class="mb-3">
                                    <label class="form-label">Name</label>
                                    <input name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required>
                                    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Code</label>
                                    <input name="code" value="{{ old('code') }}" class="form-control @error('code') is-invalid @enderror" required>
                                    @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Description</label>
                                    <textarea name="description" class="form-control @error('description') is-invalid @enderror">{{ old('description') }}</textarea>
                                    @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                                <div class="mb-3 form-check">
                                    {{-- ensure a value is always sent (0 when unchecked, 1 when checked) --}}
                                    <input type="hidden" name="once_per_qr" value="0">
                                    <input type="checkbox" name="once_per_qr" value="1" class="form-check-input" id="once_per_qr" {{ old('once_per_qr', true) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="once_per_qr">Allow only one scan per QR</label>
                                </div>
                                <button type="submit" class="btn btn-primary">Create</button>
                            </form>
                        @else
                            <div class="text-muted">Only report users can create gates.</div>
                        @endif
                </div>
            </div>
        </div>

        <div class="col-md-12">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-semibold mb-0">Existing Gates</h5>
                        @if(auth()->user()->isType('report'))
                            <a href="{{ route('gates.reports') }}" class="btn btn-sm btn-outline-secondary">Gate Reports</a>
                        @endif
                    </div>
                    <ul class="list-group">
                        @foreach($gates as $g)
                            <li class="list-group-item d-flex justify-content-between align-items-center">
                                <div>
                                    <strong>{{ $g->name }}</strong>
                                    <small class="text-muted">({{ $g->code }})</small>
                                    @if($g->once_per_qr)
                                        <span class="badge bg-warning text-dark ms-2">One-scan only</span>
                                    @endif
                                    <br>
                                    <small class="text-muted">{{ $g->description }}</small>
                                    <div><small class="text-muted">Sessions: {{ $g->sessions()->count() }}</small></div>
                                </div>
                                <div class="d-flex gap-2">
                                    <a href="{{ route('gates.scan', $g->id) }}" class="btn btn-sm btn-outline-primary">Open scanner</a>
                                   
                                    @if(auth()->user()->isType('report'))
                                        <a href="{{ route('gates.edit', $g->id) }}" class="btn btn-sm btn-outline-secondary">Manage</a>
                                        <form method="POST" action="{{ route('gates.destroy', $g->id) }}" onsubmit="return confirm('Delete this gate?');">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn-sm btn-outline-danger">Delete</button>
                                        </form>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </div>
    </div>
@endsection
