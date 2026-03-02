@extends('layouts.app')

@section('title', 'My QR badge')

@section('content')
    <div class="row justify-content-center py-4">
        <div class="col-lg-6">
            <div class="card text-center">
                <div class="card-body p-5">
                    <p class="text-uppercase text-primary small mb-1">Vision 2031</p>
                    <h3 class="fw-bold">{{ $registration->full_name }}</h3>
                    <p class="text-muted mb-3">
                        {{ $registration->organization ?? 'Guest Delegate' }} <br>
                        <span class="text-uppercase small">
                            Reg code:
                            @if ($isApproved)
                                {{ $registration->registration_code }}
                            @else
                                Available after approval
                            @endif
                        </span>
                    </p>
                    <div class="mb-3">
                        @if ($isApproved)
                            <span class="badge text-bg-success">Approved</span>
                        @else
                            <span class="badge text-bg-warning">Pending approval</span>
                        @endif
                    </div>
                    @if ($isApproved)
                        <div class="bg-light rounded p-4 d-inline-block mb-3">
                            {!! $qrSvg !!}
                        </div>
                    @else
                        <div class="alert alert-warning mb-3">
                            Your registration is being verified. Your QR code will appear once approved.
                        </div>
                    @endif
                    <div class="d-flex justify-content-center gap-3">
                        @if ($isApproved)
                            <a href="{{ route('qr.download') }}" class="btn btn-outline-primary">
                                <i class="bi bi-download me-1"></i> Download QR
                            </a>
                        @else
                            <button class="btn btn-outline-secondary" disabled>
                                <i class="bi bi-hourglass-split me-1"></i> QR pending approval
                            </button>
                        @endif
                        @if ($isApproved && $registration->checked_in_at)
                            <span class="badge text-bg-success align-self-center">
                                Checked in at {{ $registration->checked_in_at->format('d M, H:i') }}
                            </span>
                        @elseif ($isApproved)
                            <span class="badge text-bg-warning align-self-center">Awaiting check-in</span>
                        @else
                            <span class="badge text-bg-secondary align-self-center">Awaiting approval</span>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
