@extends('layouts.app')

@section('title', 'Official Login')

@section('content')
    <div class="row align-items-center g-4 py-5 mt-5">
        <div class="col-lg-12">
            <p class="text-uppercase text-primary fw-semibold mb-2">Vision 2031</p>
            <h1 class="display-5 fw-bold">Official Access</h1>
            <p class="lead text-dark">
                Choose the module you want to access.
            </p>
            <div class="d-flex gap-3 flex-wrap">
                {{-- <a href="{{ route('login', ['type' => 'inviter']) }}" class="button-29">
                    Invite console
                </a> --}}
                <a href="{{ route('login', ['type' => 'verifier']) }}" class="button-30">
                    Kit Manager
                </a>
                <a href="{{ route('login', ['type' => 'scanner']) }}" class="button-29">
                    Gate Manager
                </a>
                <a href="{{ route('login', ['type' => 'registration_desk']) }}" class="button-30">
                    Registration Manager
                </a>
                <a href="{{ route('login', ['type' => 'report']) }}" class="button-29">
                    Report Module
                </a>
                <a href="{{ route('login', ['type' => 'print_manager']) }}" class="button-30">
                    Print Manager
                </a>
            </div>
        </div>
    </div>
@endsection
