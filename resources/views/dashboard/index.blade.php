@extends('layouts.app')

@section('title', 'Control center')

@section('content')
    <div class="py-4">
        <h2 class="fw-bold mb-1">Hello, {{ $user->name }}</h2>
        <p class="text-muted mb-4">You are signed in as {{ ucfirst($user->user_type) }}.</p>

        {{-- <div class="row g-3">
            <div class="col-md-4">
                <div class="card text-bg-primary">
                    <div class="card-body">
                        <p class="mb-1 text-uppercase small">Total invitations</p>
                        <h3 class="mb-0">{{ $metrics['invitations'] }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-bg-success">
                    <div class="card-body">
                        <p class="mb-1 text-uppercase small">Registrations</p>
                        <h3 class="mb-0">{{ $metrics['registrations'] }}</h3>
                    </div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="card text-bg-warning">
                    <div class="card-body">
                        <p class="mb-1 text-uppercase small">Checked in</p>
                        <h3 class="mb-0">{{ $metrics['checked_in'] }}</h3>
                    </div>
                </div>
            </div>
        </div> --}}
    </div>
@endsection
