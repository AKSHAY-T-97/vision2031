@extends('layouts.app')

@section('title', $title)

@section('content')
    <div class="row justify-content-center">
        <div class="col-lg-6 mt-5 pt-3">
            <div class="card">
                <div class="card-body p-4 p-lg-5">
                    <p class="text-uppercase text-muted small mb-1">{{ ucwords(str_replace('_', ' ', $type)) }} module</p>
                    <h2 class="fw-bold mb-4">{{ $title }}</h2>

                    <form method="POST" action="{{ route('login.attempt', $type) }}">
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">{{ $type === 'attendee' ? 'Mobile' : 'Email / Mobile' }}</label>
                            <input type="text" class="form-control @error('identifier') is-invalid @enderror"
                                name="identifier" value="{{ old('identifier') }}" required autofocus>
                            @error('identifier')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label">Password</label>
                            <input type="password" class="form-control @error('password') is-invalid @enderror"
                                name="password" required>
                            @error('password')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-4">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="remember" id="remember">
                                <label class="form-check-label" for="remember">
                                    Keep me signed in
                                </label>
                            </div>
                            <a href="{{ route('landing') }}" class="text-decoration-none">Back to landing</a>
                        </div>

                        <button class="btn btn-primary w-100 py-2">Sign in</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
