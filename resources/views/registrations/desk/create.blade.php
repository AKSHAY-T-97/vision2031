@extends('layouts.app')

@php
    $pageTitle = $pageTitle ?? 'Create Registration';
    $introText = $introText ?? null;
    $formAction = $formAction ?? route('registration.desk.store');
    $cancelRoute = $cancelRoute ?? route('registration.desk.index');
    $registration = $registration ?? null;
    $isEdit = (bool) $registration;
    $participationTypes = $participationTypes ?? collect();
    $organizationTypes = $organizationTypes ?? collect();
    $gates = $gates ?? collect();
    if ($participationTypes->isEmpty()) {
        $participationTypes = collect([
            ['slug' => 'delegate', 'name' => 'Delegate'],
            ['slug' => 'speaker', 'name' => 'Speaker'],
            ['slug' => 'official', 'name' => 'Official'],
            ['slug' => 'partner', 'name' => 'Partner'],
            ['slug' => 'sponsor', 'name' => 'Sponsor'],
        ]);
    }
    if ($organizationTypes->isEmpty()) {
        $organizationTypes = collect([
            ['slug' => 'government', 'name' => 'Government'],
            ['slug' => 'psu', 'name' => 'PSU'],
            ['slug' => 'industry', 'name' => 'Industry'],
            ['slug' => 'startup', 'name' => 'Startup'],
            ['slug' => 'academia', 'name' => 'Academia'],
            ['slug' => 'other', 'name' => 'Other'],
        ]);
    }
@endphp

@section('title', $pageTitle)

@section('content')
    <div class="row justify-content-center py-4">
        <div class="col-lg-8">
            <div class="card">
                <div class="card-body p-4 p-lg-5">
                    <h4 class="fw-semibold mb-2">{{ $pageTitle }}</h4>
                    @if($introText)
                        <p class="text-muted mb-4">{{ $introText }}</p>
                    @else
                        <div class="mb-4"></div>
                    @endif
                    <form id="registration-form" method="POST" action="{{ $formAction }}">
                        @csrf
                        @if($isEdit)
                            @method('PUT')
                        @endif
                        <div class="row g-3">
                            <div class="col-12">
                                <h6 class="fw-semibold">1. Event Participation</h6>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Participation Type *</label>
                                <select name="participation_type" class="form-select @error('participation_type') is-invalid @enderror" required>
                                    <option value="">-- Select --</option>
                                    @foreach($participationTypes as $type)
                                        <option value="{{ $type['slug'] }}" {{ old('participation_type', $registration?->participation_type ?? 'delegate') === $type['slug'] ? 'selected' : '' }}>
                                            {{ $type['name'] }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('participation_type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12">
                                <hr>
                                <h6 class="fw-semibold">2. Personal Information</h6>
                            </div>
                            <div class="col-md-6" style="background-color: rgba(13, 110, 253, 0.08); border-radius: 0.375rem; padding: 0.75rem;">
                                <label class="form-label">First Name <span class="text-danger">*</span></label>
                                <input type="text" name="first_name" value="{{ old('first_name', $registration?->first_name) }}"
                                    pattern="[A-Za-z0-9 .'&\-(),\/]+" title="Only English letters, numbers and basic punctuation allowed"
                                    class="form-control @error('first_name') is-invalid @enderror" required>
                                @error('first_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Last Name</label>
                                <input type="text" name="last_name" value="{{ old('last_name', $registration?->last_name) }}"
                                    pattern="[A-Za-z0-9 .'&\-(),\/]+" title="Only English letters, numbers and basic punctuation allowed"
                                    class="form-control @error('last_name') is-invalid @enderror">
                                @error('last_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Gender</label>
                                <select name="gender" class="form-select @error('gender') is-invalid @enderror">
                                    <option value="">-- Select --</option>
                                    <option value="male" {{ old('gender', $registration?->gender) === 'male' ? 'selected' : '' }}>Male</option>
                                    <option value="female" {{ old('gender', $registration?->gender) === 'female' ? 'selected' : '' }}>Female</option>
                                    <option value="other" {{ old('gender', $registration?->gender) === 'other' ? 'selected' : '' }}>Other</option>
                                </select>
                                @error('gender')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email ID</label>
                                <input type="email" name="email"
                                    value="{{ old('email', $registration?->email) }}"
                                    class="form-control @error('email') is-invalid @enderror">
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6" style="background-color: rgba(13, 110, 253, 0.08); border-radius: 0.375rem; padding: 0.75rem;">
                                <label class="form-label">Mobile Number <span class="text-danger">*</span></label>
                                <input type="text" name="mobile" value="{{ old('mobile', $registration?->mobile) }}"
                                    class="form-control @error('mobile') is-invalid @enderror" required>
                                @error('mobile')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Include country code (e.g., +91 9876543210).</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">WhatsApp Number</label>
                                <input type="text" name="whatsapp_number" value="{{ old('whatsapp_number', $registration?->whatsapp_number) }}"
                                    class="form-control @error('whatsapp_number') is-invalid @enderror">
                                @error('whatsapp_number')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Optional. Include country code if different.</div>
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" id="whatsapp-same-as-mobile">
                                    <label class="form-check-label" for="whatsapp-same-as-mobile">
                                        WhatsApp number same as mobile
                                    </label>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Accomp. No</label>
                                <input type="number" name="accomp_no" min="0" max="99" value="{{ old('accomp_no', $registration?->accomp_no) }}"
                                    class="form-control @error('accomp_no') is-invalid @enderror">
                                @error('accomp_no')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Number of accompanying persons (optional).</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">State</label>
                                <input type="text" name="state" value="{{ old('state', $registration?->state) }}"
                                    pattern="[A-Za-z0-9 .'&\-(),\/]+" title="Only English letters, numbers and basic punctuation allowed"
                                    class="form-control @error('state') is-invalid @enderror">
                                @error('state')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">City / District</label>
                                <input type="text" name="city" value="{{ old('city', $registration?->city) }}"
                                    pattern="[A-Za-z0-9 .'&\-(),\/]+" title="Only English letters, numbers and basic punctuation allowed"
                                    class="form-control @error('city') is-invalid @enderror">
                                @error('city')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12" style="background-color: rgba(108, 117, 125, 0.08); border-radius: 0.375rem; padding: 1rem; margin-top: 0.5rem; margin-bottom: 0.5rem;">
                                <hr style="margin: -1rem -1rem 0.75rem -1rem;">
                                <h6 class="fw-semibold">3. Professional Information</h6>
                            </div>
                            <div class="col-md-6" style="background-color: rgba(108, 117, 125, 0.08); border-radius: 0.375rem; padding: 0.75rem;">
                                <label class="form-label">Designation <span class="text-danger">*</span></label>
                                <input type="text" name="designation" value="{{ old('designation', $registration?->designation) }}"
                                    pattern="[A-Za-z0-9 .'&\-(),\/]+" title="Only English letters, numbers and basic punctuation allowed"
                                    class="form-control @error('designation') is-invalid @enderror" required>
                                @error('designation')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6" style="background-color: rgba(108, 117, 125, 0.08); border-radius: 0.375rem; padding: 0.75rem;">
                                <label class="form-label">Organisation / Institution Name<span class="text-danger">*</span></label>
                                <input type="text" name="organization" value="{{ old('organization', $registration?->organization) }}"
                                    pattern="[A-Za-z0-9 .'&\-(),\/]+" title="Only English letters, numbers and basic punctuation allowed"
                                    class="form-control @error('organization') is-invalid @enderror" required>
                                @error('organization')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6" style="background-color: rgba(108, 117, 125, 0.08); border-radius: 0.375rem; padding: 0.75rem;">
                                <label class="form-label">Organisation Type</label>
                                <select name="organization_type" class="form-select @error('organization_type') is-invalid @enderror">
                                    <option value="">-- Select --</option>
                                    @foreach($organizationTypes as $type)
                                        <option value="{{ $type['slug'] }}" {{ old('organization_type', $registration?->organization_type) === $type['slug'] ? 'selected' : '' }}>
                                            {{ $type['name'] }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('organization_type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-12">
                                <hr>
                                <h6 class="fw-semibold">4. Gate & Session Assignment</h6>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Gate</label>
                                <select name="gate_id" id="gate-select" class="form-select @error('gate_id') is-invalid @enderror">
                                    <option value="">-- Select Gate --</option>
                                    @foreach($gates ?? [] as $gate)
                                        <option value="{{ $gate->id }}" {{ old('gate_id', $registration?->gate_id) == $gate->id ? 'selected' : '' }}>
                                            {{ $gate->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('gate_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Session</label>
                                <select name="gate_session_id" id="session-select" data-selected="{{ old('gate_session_id', $registration?->gate_session_id) }}"
                                    class="form-select @error('gate_session_id') is-invalid @enderror">
                                    <option value="">-- Select Session --</option>
                                </select>
                                @error('gate_session_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-4">
                            <a href="{{ $cancelRoute }}" class="btn btn-outline-secondary">Cancel</a>
                            <button class="btn btn-primary">{{ $isEdit ? 'Save changes' : 'Save registration' }}</button>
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
            const mobileInput = document.querySelector('input[name="mobile"]');
            const whatsappInput = document.querySelector('input[name="whatsapp_number"]');
            const checkbox = document.getElementById('whatsapp-same-as-mobile');

            if (!mobileInput || !whatsappInput || !checkbox) return;

            const syncWhatsApp = () => {
                if (!checkbox.checked) return;
                whatsappInput.value = mobileInput.value || '';
            };

            if (whatsappInput.value && whatsappInput.value === mobileInput.value) {
                checkbox.checked = true;
            }

            checkbox.addEventListener('change', () => {
                if (checkbox.checked) {
                    whatsappInput.value = mobileInput.value || '';
                }
            });

            mobileInput.addEventListener('input', syncWhatsApp);
        })();
    </script>
@endpush
@push('scripts')
    <script>
        (function(){
            document.addEventListener('DOMContentLoaded', function(){
                const form = document.getElementById('registration-form');
                const gateSelect = document.getElementById('gate-select');
                const sessionSelect = document.getElementById('session-select');
                let preselectedSessionId = sessionSelect ? sessionSelect.dataset.selected : '';

                function loadSessions(gateId) {
                    if (!gateId) {
                        sessionSelect.innerHTML = '<option value="">-- Select Session --</option>';
                        return;
                    }
                    fetch('{{ route("registration.desk.gate.sessions") }}?gate_id=' + gateId)
                        .then(response => response.json())
                        .then(data => {
                            sessionSelect.innerHTML = '<option value="">-- Select Session --</option>';
                            data.forEach(session => {
                                const option = document.createElement('option');
                                option.value = session.id;
                                option.textContent = session.name;
                                if (preselectedSessionId && String(session.id) === String(preselectedSessionId)) {
                                    option.selected = true;
                                }
                                sessionSelect.appendChild(option);
                            });
                            preselectedSessionId = '';
                        })
                        .catch(error => console.error('Error loading sessions:', error));
                }

                if (gateSelect) {
                    gateSelect.addEventListener('change', function() {
                        loadSessions(this.value);
                    });
                    // Load sessions if gate is pre-selected (on validation error)
                    if (gateSelect.value) {
                        loadSessions(gateSelect.value);
                    }
                }

                if (form) {
                    const englishRe = /^[A-Za-z0-9\s\.\-\'\,\&\(\)\/]*$/;
                    form.addEventListener('submit', function(e){
                        const fields = ['first_name','last_name','organization','designation','city','state'];
                        for (const name of fields) {
                            const el = form.elements[name];
                            if (!el) continue;
                            const val = el.value || '';
                            if (val && !englishRe.test(val)) {
                                e.preventDefault();
                                el.focus();
                                if (typeof el.setCustomValidity === 'function') {
                                    el.setCustomValidity('Only English letters, numbers and basic punctuation are allowed.');
                                    el.reportValidity();
                                } else {
                                    alert('Only English letters, numbers and basic punctuation are allowed in ' + name.replace('_',' '));
                                }
                                return false;
                            }
                            if (typeof el.setCustomValidity === 'function') el.setCustomValidity('');
                        }
                    });
                }
            });
        })();
    </script>
@endpush
