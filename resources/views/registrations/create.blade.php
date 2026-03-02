@extends('layouts.app')

@php
    $pageTitle = $pageTitle ?? 'Confirm invitation';
    $introText = $introText ?? 'Please complete the form to confirm your spot at Vision 2031.';
    $formAction = $formAction ?? route('registration.store', $invitation->token);
    $inviteeName = trim($invitation->invitee_name);
    [$inviteFirst, $inviteLast] = array_pad(explode(' ', $inviteeName, 2), 2, '');
    $participationTypes = $participationTypes ?? collect();
    $organizationTypes = $organizationTypes ?? collect();
    $invitationParticipationType = $invitation->participation_type ?? null;
    $lockParticipationType = !empty($invitationParticipationType);
    if ($participationTypes->isEmpty()) {
        $participationTypes = collect([
            ['slug' => 'delegate', 'name' => 'Delegate'],
            ['slug' => 'speaker', 'name' => 'Speaker'],
            ['slug' => 'official', 'name' => 'Official'],
            ['slug' => 'partner', 'name' => 'Partner'],
            ['slug' => 'sponsor', 'name' => 'Sponsor'],
        ]);
    }
    $selectedParticipationType = old('participation_type', $lockParticipationType ? $invitationParticipationType : 'delegate');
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
            <div class="alert alert-info">
                <strong>Invitation for:</strong> {{ $invitation->invitee_name }} —
                <strong>Mobile:</strong> {{ $invitation->mobile }}
                @if($invitation->category)
                    <br>
                    <strong>Category:</strong> {{ $invitation->category->name }}
                @endif
                <br>
                {{ $introText }}
            </div>

            <div class="card">
                <div class="card-body p-4 p-lg-5">
                    <form id="registration-form" method="POST" action="{{ $formAction }}">
                        @csrf
                        <div class="row g-3">
                            {{-- Attending type moved to top --}}
                            <div class="col-12">
                                {{-- <label class="form-label d-block">Attending</label> --}}
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="attending_type" id="attend-self" value="self" {{ old('attending_type', 'self') === 'self' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="attend-self">I'm attending myself</label>
                                </div>
                                <div class="form-check form-check-inline">
                                    <input class="form-check-input" type="radio" name="attending_type" id="attend-delegate" value="delegate" {{ old('attending_type') === 'delegate' ? 'checked' : '' }}>
                                    <label class="form-check-label" for="attend-delegate">I'm delegating for another person</label>
                                </div>
                                @error('attending_type')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-12" id="delegate-row" style="display: none;">
                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <label class="form-label">Invited person (name)</label>
                                        <input type="text" readonly class="form-control-plaintext" id="invited-name-display" value="{{ $invitation->invitee_name }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Invited person (mobile)</label>
                                        <input type="text" readonly class="form-control-plaintext" id="invited-mobile-display" value="{{ $invitation->mobile }}">
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label">Invited person (email)</label>
                                        <input type="text" readonly class="form-control-plaintext" id="invited-email-display" value="{{ $invitation->email ?? '—' }}">
                                    </div>
                                </div>
                            </div>

                            <div class="col-12">
                                <hr>
                                <h6 class="fw-semibold">1. Event Participation</h6>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Participation Type *</label>
                                <select name="participation_type" class="form-select @error('participation_type') is-invalid @enderror" {{ $lockParticipationType ? 'disabled' : '' }} required>
                                    <option value="">-- Select --</option>
                                    @foreach($participationTypes as $type)
                                        <option value="{{ $type['slug'] }}" {{ $selectedParticipationType === $type['slug'] ? 'selected' : '' }}>
                                            {{ $type['name'] }}
                                        </option>
                                    @endforeach
                                </select>
                                @if($lockParticipationType)
                                    <input type="hidden" name="participation_type" value="{{ $invitationParticipationType }}">
                                    <div class="form-text">Participation type is set by the invitation.</div>
                                @endif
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
                                <input type="text" name="first_name" value="{{ old('first_name', $inviteFirst) }}"
                                    pattern="[A-Za-z0-9 .'&\-(),\/]+" title="Only English letters, numbers and basic punctuation allowed"
                                    class="form-control @error('first_name') is-invalid @enderror" required>
                                @error('first_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Last Name</label>
                                <input type="text" name="last_name" value="{{ old('last_name', $inviteLast) }}"
                                    pattern="[A-Za-z0-9 .'&\-(),\/]+" title="Only English letters, numbers and basic punctuation allowed"
                                    class="form-control @error('last_name') is-invalid @enderror">
                                @error('last_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6" style="background-color: rgba(13, 110, 253, 0.08); border-radius: 0.375rem; padding: 0.75rem;">
                                <label class="form-label">Gender <span class="text-danger">*</span></label>
                                <select name="gender" class="form-select @error('gender') is-invalid @enderror" required>
                                    <option value="">-- Select --</option>
                                    <option value="male" {{ old('gender') === 'male' ? 'selected' : '' }}>Male</option>
                                    <option value="female" {{ old('gender') === 'female' ? 'selected' : '' }}>Female</option>
                                    <option value="other" {{ old('gender') === 'other' ? 'selected' : '' }}>Other</option>
                                </select>
                                @error('gender')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6" style="background-color: rgba(13, 110, 253, 0.08); border-radius: 0.375rem; padding: 0.75rem;">
                                <label class="form-label">Email ID <span class="text-danger">*</span></label>
                                <input type="email" name="email"
                                    value="{{ old('email', $invitation->email) }}"
                                    class="form-control @error('email') is-invalid @enderror" required>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6" style="background-color: rgba(13, 110, 253, 0.08); border-radius: 0.375rem; padding: 0.75rem;">
                                <label class="form-label">Mobile Number <span class="text-danger">*</span></label>
                                <input type="text" name="mobile" value="{{ old('mobile', $invitation->mobile) }}"
                                    class="form-control @error('mobile') is-invalid @enderror" required>
                                @error('mobile')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Include country code (e.g., +91 9876543210).</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">WhatsApp Number</label>
                                <input type="text" name="whatsapp_number" value="{{ old('whatsapp_number') }}"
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
                                <input type="number" name="accomp_no" min="0" max="99" value="{{ old('accomp_no') }}"
                                    class="form-control @error('accomp_no') is-invalid @enderror">
                                @error('accomp_no')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Number of accompanying persons (optional).</div>
                            </div>
                            <div class="col-md-6" style="background-color: rgba(13, 110, 253, 0.08); border-radius: 0.375rem; padding: 0.75rem;">
                                <label class="form-label">State <span class="text-danger">*</span></label>
                                <input type="text" name="state" value="{{ old('state') }}"
                                    pattern="[A-Za-z0-9 .'&\-(),\/]+" title="Only English letters, numbers and basic punctuation allowed"
                                    class="form-control @error('state') is-invalid @enderror" required>
                                @error('state')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6" style="background-color: rgba(13, 110, 253, 0.08); border-radius: 0.375rem; padding: 0.75rem;">
                                <label class="form-label">City / District <span class="text-danger">*</span></label>
                                <input type="text" name="city" value="{{ old('city') }}"
                                    pattern="[A-Za-z0-9 .'&\-(),\/]+" title="Only English letters, numbers and basic punctuation allowed"
                                    class="form-control @error('city') is-invalid @enderror" required>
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
                                <input type="text" name="designation" value="{{ old('designation') }}"
                                    pattern="[A-Za-z0-9 .'&\-(),\/]+" title="Only English letters, numbers and basic punctuation allowed"
                                    class="form-control @error('designation') is-invalid @enderror" required>
                                @error('designation')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6" style="background-color: rgba(108, 117, 125, 0.08); border-radius: 0.375rem; padding: 0.75rem;">
                                <label class="form-label">Organisation / Institution Name <span class="text-danger">*</span></label>
                                <input type="text" name="organization" value="{{ old('organization') }}"
                                    pattern="[A-Za-z0-9 .'&\-(),\/]+" title="Only English letters, numbers and basic punctuation allowed"
                                    class="form-control @error('organization') is-invalid @enderror" required>
                                @error('organization')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6" style="background-color: rgba(108, 117, 125, 0.08); border-radius: 0.375rem; padding: 0.75rem;">
                                <label class="form-label">Organisation Type <span class="text-danger">*</span></label>
                                <select name="organization_type" class="form-select @error('organization_type') is-invalid @enderror" required>
                                    <option value="">-- Select --</option>
                                    @foreach($organizationTypes as $type)
                                        <option value="{{ $type['slug'] }}" {{ old('organization_type') === $type['slug'] ? 'selected' : '' }}>
                                            {{ $type['name'] }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('organization_type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        
                            
                        </div>

                        <hr class="my-4">

                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Create password</label>
                                <input type="password" name="password"
                                    class="form-control @error('password') is-invalid @enderror" required>
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Confirm password</label>
                                <input type="password" name="password_confirmation" class="form-control" required>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-4">
                            <a href="{{ route('landing') }}" class="btn btn-outline-secondary">Cancel</a>
                            <button class="btn btn-primary">Complete registration</button>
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
            const invitationFirst = @json($inviteFirst);
            const invitationLast = @json($inviteLast);
            const invitationMobile = @json($invitation->mobile);
            const invitationEmail = @json($invitation->email);

            function toggle() {
                const delegateRow = document.getElementById('delegate-row');
                const firstNameInput = document.querySelector('input[name="first_name"]');
                const lastNameInput = document.querySelector('input[name="last_name"]');
                const mobileInput = document.querySelector('input[name="mobile"]');
                const val = document.querySelector('input[name="attending_type"]:checked')?.value;

                if (delegateRow) {
                    delegateRow.style.display = (val === 'delegate') ? '' : 'none';
                }

                const emailInput = document.querySelector('input[name="email"]');
                if (val === 'delegate') {
                    // clear prefilled attendee fields so delegate fills their own details
                    if (firstNameInput) firstNameInput.value = '';
                    if (lastNameInput) lastNameInput.value = '';
                    if (mobileInput) mobileInput.value = '';
                    if (emailInput) emailInput.value = '';
                } else {
                    // self: prefill with invited person
                    if (firstNameInput) firstNameInput.value = invitationFirst || '';
                    if (lastNameInput) lastNameInput.value = invitationLast || '';
                    if (mobileInput) mobileInput.value = invitationMobile || '';
                    if (emailInput) emailInput.value = invitationEmail || '';
                }
            }

            document.addEventListener('DOMContentLoaded', function(){
                const radios = document.querySelectorAll('input[name="attending_type"]');
                radios.forEach(r => r.addEventListener('change', toggle));
                // initial
                toggle();
                // client-side English-only validation
                const form = document.getElementById('registration-form');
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
                                // use HTML5 constraint API if available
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
