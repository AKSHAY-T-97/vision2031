@extends('layouts.app')

@section('title', 'Express Your Interest')

@section('content')
    <div class="row justify-content-center py-4">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body p-4 p-lg-5">
                    <h4 class="fw-semibold mb-2">Express Your Interest</h4>
                    <p class="text-muted mb-4">Share your interest in AI Summit Kerala 2026.</p>

                    <form method="POST" action="{{ route('public-interest.store') }}" class="needs-validation" novalidate>
                        @csrf

                        <div class="row g-3">
                            <div class="col-12">
                                <h6 class="fw-semibold">Personal Information</h6>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">First Name *</label>
                                <input type="text" name="first_name" value="{{ old('first_name') }}"
                                    class="form-control @error('first_name') is-invalid @enderror" required>
                                @error('first_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Last Name</label>
                                <input type="text" name="last_name" value="{{ old('last_name') }}"
                                    class="form-control @error('last_name') is-invalid @enderror">
                                @error('last_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email Address *</label>
                                <input type="email" name="email" value="{{ old('email') }}"
                                    class="form-control @error('email') is-invalid @enderror" required>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Phone Number *</label>
                                <input type="tel" name="phone" value="{{ old('phone') }}"
                                    class="form-control @error('phone') is-invalid @enderror" required>
                                @error('phone')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Include country code.</div>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="row g-3">
                            <div class="col-12">
                                <h6 class="fw-semibold">Category</h6>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Select Category *</label>
                                <select name="participation_type"
                                    class="form-select @error('participation_type') is-invalid @enderror" required>
                                    <option value="">Select Category</option>
                                    <option value="delegate" {{ old('participation_type') === 'delegate' ? 'selected' : '' }}>Delegate</option>
                                    <option value="exhibitor" {{ old('participation_type') === 'exhibitor' ? 'selected' : '' }}>Exhibitor</option>
                                    <option value="partner" {{ old('participation_type') === 'partner' ? 'selected' : '' }}>Partner</option>
                                </select>
                                @error('participation_type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="row g-3">
                            <div class="col-12">
                                <h6 class="fw-semibold">Session Preference</h6>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Preferred Session</label>
                                <select name="gate_session_id" id="session-select" class="form-select @error('gate_session_id') is-invalid @enderror">
                                    <option value="">Select Session (Optional)</option>
                                </select>
                                @error('gate_session_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="row g-3">
                            <div class="col-12">
                                <h6 class="fw-semibold">Organization Details</h6>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Organization/Company</label>
                                <input type="text" name="organization" value="{{ old('organization') }}"
                                    class="form-control @error('organization') is-invalid @enderror">
                                @error('organization')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Designation</label>
                                <input type="text" name="designation" value="{{ old('designation') }}"
                                    class="form-control @error('designation') is-invalid @enderror">
                                @error('designation')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Captcha *</label>
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <img src="{{ captcha_src() }}" alt="Captcha" class="img-fluid"
                                        id="captcha-image-public-interest">
                                    <button type="button" class="btn btn-outline-secondary btn-sm"
                                        id="captcha-refresh-public-interest">Refresh</button>
                                </div>
                                <input type="text" name="captcha"
                                    class="form-control @error('captcha') is-invalid @enderror" required
                                    placeholder="Enter the text shown above">
                                @error('captcha')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="mt-4">
                            <button class="btn btn-primary">Submit Interest</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function () {
            const refreshBtn = document.getElementById('captcha-refresh-public-interest');
            const captchaImage = document.getElementById('captcha-image-public-interest');
            if (!refreshBtn || !captchaImage) return;
            refreshBtn.addEventListener('click', function () {
                captchaImage.src = "{{ captcha_src() }}?refresh=" + Date.now();
            });

            // Load sessions
            const sessionSelect = document.getElementById('session-select');
            if (sessionSelect) {
                function loadSessions(selectedSessionId = null) {
                    fetch('{{ route("registration.desk.gate.sessions") }}')
                        .then(response => response.json())
                        .then(data => {
                            sessionSelect.innerHTML = '<option value="">Select Session (Optional)</option>';
                            data.forEach(session => {
                                const option = document.createElement('option');
                                option.value = session.id;
                                option.textContent = session.name;
                                if (selectedSessionId && session.id == selectedSessionId) {
                                    option.selected = true;
                                }
                                sessionSelect.appendChild(option);
                            });
                        })
                        .catch(error => console.error('Error loading sessions:', error));
                }
                loadSessions('{{ old('gate_session_id') }}');
            }
        })();
    </script>
@endpush
