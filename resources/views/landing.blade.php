@extends('layouts.app')

@section('title', 'App Title')

@section('content')
    <div class="row align-items-center g-4 py-5 mt-5">
        <div class="col-lg-12">
            <p class="text-uppercase text-primary fw-semibold mb-2">Vision 2031</p>
            <h1 class="display-5 fw-bold">Future built by The people </h1>
            <p class="lead text-dark">
              Kerala will complete seventy-five years of its formation in 2031. Vision 2031 offers an opportunity to take stock of this exceptional developmental journey and to collectively imagine the State’s future. The Conference brings together scholars, administrators, public intellectuals, producers, activists, and researchers, strengthening Kerala’s long tradition of participatory dialogue and democratic consultation.
From the first Government of Kerala in 1957, the State has pursued a public-action-led path of development. Early land reforms dismantled unequal agrarian relations and laid the foundation for advances in education, health, and social justice. Over the decades, the synergy of mass movements and progressive public policy has produced globally recognised human development outcomes. Kerala leads India in literacy, life expectancy, maternal and child health, and school enrolment, consistently ranks first in the Sustainable Development Goals Index, and records the lowest multidimensional poverty rate in the country (0.55 per cent). 
            </p>
            <div class="d-flex gap-3 flex-wrap">
                {{-- <a href="{{ route('login', ['type' => 'attendee']) }}" class="button-30">
                    Participant Login
                </a> --}}

                <a href="{{ route('official-login') }}" class="button-29">
                    Official Access
                </a>
                
               
            </div>
        </div>
        {{-- <div class="col-lg-6">
            <div class="card border-0">
                <div class="card-body p-4">
                    <h5 class="fw-semibold mb-3">Modules inside</h5>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item px-0">
                            <i class="bi bi-envelope text-primary me-2"></i>
                            Invite issuance with one-time mobile links
                        </li>
                        <li class="list-group-item px-0">
                            <i class="bi bi-fingerprint text-info me-2"></i>
                            Secure attendee onboarding + password capture
                        </li>
                        <li class="list-group-item px-0">
                            <i class="bi bi-qr-code-scan text-success me-2"></i>
                            Personal QR badge wallet & PDF export
                        </li>
                        <li class="list-group-item px-0">
                            <i class="bi bi-clipboard-data text-warning me-2"></i>
                            Reporting workspace with CSV export
                        </li>
                        <li class="list-group-item px-0">
                            <i class="bi bi-shield-check text-danger me-2"></i>
                            Onsite verification logs & live check-in status
                        </li>
                    </ul>
                </div>
            </div> --}}
        </div>
    </div>



    {{-- <div class="row align-items-center g-4 py-5 mt-5">
        <div class="col-lg-6">
            <p class="text-uppercase text-primary fw-semibold mb-2">Vision 2031</p>
            <h1 class="display-5 fw-bold">Invitation-only conclave registration suite.</h1>
            <p class="lead text-dark">
                Manage invites, track RSVP, issue QR-ready badges and verify guests at the venue — all from a single 
                module tailored for the summit.
            </p>
            <div class="d-flex gap-3 flex-wrap">
                <a href="{{ route('login', ['type' => 'inviter']) }}" class="button-29">
                    Invite console
                </a>
                <a href="{{ route('login', ['type' => 'attendee']) }}" class="button-30">
                    Attendee login
                </a>

                <br>

                <a href="{{ route('login', ['type' => 'verifier']) }}" class="button-29">
                    Verify QR
                </a>
                <a href="{{ route('login', ['type' => 'scanner']) }}" class="button-30">
                    Gate Scanner
                </a>
                <a href="{{ route('login', ['type' => 'registration_desk']) }}" class="button-29">
                    Registration Desk
                </a>
                <a href="{{ route('login', ['type' => 'report']) }}" class="button-30">
                    Report Module
                </a>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card border-0">
                <div class="card-body p-4">
                    <h5 class="fw-semibold mb-3">Modules inside</h5>
                    <ul class="list-group list-group-flush">
                        <li class="list-group-item px-0">
                            <i class="bi bi-envelope text-primary me-2"></i>
                            Invite issuance with one-time mobile links
                        </li>
                        <li class="list-group-item px-0">
                            <i class="bi bi-fingerprint text-info me-2"></i>
                            Secure attendee onboarding + password capture
                        </li>
                        <li class="list-group-item px-0">
                            <i class="bi bi-qr-code-scan text-success me-2"></i>
                            Personal QR badge wallet & PDF export
                        </li>
                        <li class="list-group-item px-0">
                            <i class="bi bi-clipboard-data text-warning me-2"></i>
                            Reporting workspace with CSV export
                        </li>
                        <li class="list-group-item px-0">
                            <i class="bi bi-shield-check text-danger me-2"></i>
                            Onsite verification logs & live check-in status
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div> --}}
    
@endsection
