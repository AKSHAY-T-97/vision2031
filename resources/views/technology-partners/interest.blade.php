@extends('layouts.app')

@section('title', 'Technology Partner EoI')

@section('content')
    @php
        $categoryOptions = [
            'ai_technology' => 'AI Technology Partner',
            'cloud_infrastructure' => 'Cloud & Infrastructure Partner',
            'data_analytics' => 'Data Analytics Partner',
            'cyber_security' => 'Cyber Security Partner',
            'telecom' => 'Telecom Partner',
            'innovation_ecosystem' => 'Innovation / Startup Ecosystem Partner',
            'other' => 'Other (please specify)',
        ];

        $paidOptions = [
            'platinum' => [
                'label' => 'Platinum Category - ₹ 15,00,000 (excluding GST)',
                'benefits' => [
                    '10-minute keynote presentation slot on the Main Stage',
                    'One Senior Organizational representative featured in a curated Panel Discussion',
                    'Platinum Technology Partner designation with prominent logo and name placement across event collaterals and venue branding, official event website and digital platforms, promotional materials and pre-event marketing campaigns, media outreach and press releases, post-event publications and summary reports.',
                    'Premium exhibition stall (3m × 3m) at the AI Expo for showcasing products and services, prototypes and innovations, industry use cases and success stories.',
                    'Seven complimentary partner passes for organizational representatives',
                ],
            ],
            'premium' => [
                'label' => 'Premium Category - ₹ 10,00,000 (exclusing GST)',
                'benefits' => [
                    '10-minute keynote presentation slot on the Second Stage',
                    'One Senior Organizational representative featured in a curated Panel Discussion',
                    'Premium Technology Partner designation with prominent logo and name placement across event collaterals and venue branding, official event website and digital platforms, promotional materials and pre-event marketing campaigns, media outreach and press releases, post-event publications and summary reports.',
                    'Premium exhibition stall (3m × 2m) at the AI Expo for showcasing products and services, prototypes and innovations, industry use cases and success stories.',
                    'Five complimentary partner passes for organizational representatives',
                ],
            ],
            'associate' => [
                'label' => 'Associate Category - ₹ 5,00,000 (exclusing GST)',
                'benefits' => [
                    'Associate Technology Partner designation with prominent logo and name placement across event collaterals and venue branding, official event website and digital platforms, promotional materials and pre-event marketing campaigns, media outreach and press releases, post-event publications and summary reports.',
                    'Premium exhibition stall (3m × 2m) at the AI Expo for showcasing products and services, prototypes and innovations, industry use cases and success stories.',
                    'Three complimentary partner passes for organizational representatives',
                ],
            ],
        ];

        $checkedCategories = collect(old('partnership_categories', []))->map(fn ($item) => (string) $item)->all();
    @endphp

    <div class="row justify-content-center py-4">
        <div class="col-lg-10">
            <div class="card">
                <div class="card-body p-4 p-lg-5">
                    <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center mb-3">
                        <div>
                            <h4 class="fw-semibold mb-1">Expression of Interest</h4>
                            <p class="text-muted mb-0 small">Kerala AI FutureCON – AI Impact Summit • 23 January 2026</p>
                            <p class="text-muted mb-0 small">Organised by: Kerala State IT Mission (KSITM), Government of Kerala</p>
                        </div>
                        <div class="text-end mt-3 mt-lg-0">
                            <span class="badge text-bg-primary">Paid partnership opportunities</span>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('expression-of-interest.store') }}" class="needs-validation" novalidate>
                        @csrf

                        <div class="row g-3">
                            <div class="col-12">
                                <h6 class="fw-semibold">Organisation Details</h6>
                                <p class="text-muted small mb-0">Technology partners shall submit their Expression of Interest for paid partnership opportunities at Kerala AI FutureCON – AI Impact Summit.</p>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Name of Organisation *</label>
                                <input type="text" name="organisation_name" value="{{ old('organisation_name') }}" class="form-control @error('organisation_name') is-invalid @enderror" required>
                                @error('organisation_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Registered Address *</label>
                                <textarea name="registered_address" rows="2" class="form-control @error('registered_address') is-invalid @enderror" required>{{ old('registered_address') }}</textarea>
                                @error('registered_address')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Website URL</label>
                                <input type="url" name="website_url" value="{{ old('website_url') }}" class="form-control @error('website_url') is-invalid @enderror" placeholder="https://example.com">
                                @error('website_url')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Nature of Organisation *</label>
                                <select name="organisation_nature" class="form-select @error('organisation_nature') is-invalid @enderror" required>
                                    <option value="">-- Select --</option>
                                    <option value="company" {{ old('organisation_nature') === 'company' ? 'selected' : '' }}>Company</option>
                                    <option value="startup" {{ old('organisation_nature') === 'startup' ? 'selected' : '' }}>Startup</option>
                                    <option value="psu" {{ old('organisation_nature') === 'psu' ? 'selected' : '' }}>PSU</option>
                                    <option value="academic" {{ old('organisation_nature') === 'academic' ? 'selected' : '' }}>Academic</option>
                                    <option value="other" {{ old('organisation_nature') === 'other' ? 'selected' : '' }}>Other</option>
                                </select>
                                @error('organisation_nature')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Year of Incorporation</label>
                                <input type="text" name="year_of_incorporation" value="{{ old('year_of_incorporation') }}" class="form-control @error('year_of_incorporation') is-invalid @enderror" placeholder="e.g., 2016">
                                @error('year_of_incorporation')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Brief Organisation Profile (max 200 words)</label>
                                <textarea name="organisation_profile" rows="3" class="form-control @error('organisation_profile') is-invalid @enderror" placeholder="Products, services, markets served...">{{ old('organisation_profile') }}</textarea>
                                @error('organisation_profile')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="row g-3">
                            <div class="col-12">
                                <h6 class="fw-semibold">Authorised Contact Person</h6>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Name of Authorised Representative *</label>
                                <input type="text" name="authorised_name" value="{{ old('authorised_name') }}" class="form-control @error('authorised_name') is-invalid @enderror" required>
                                @error('authorised_name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Designation *</label>
                                <input type="text" name="authorised_designation" value="{{ old('authorised_designation') }}" class="form-control @error('authorised_designation') is-invalid @enderror" required>
                                @error('authorised_designation')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Email ID *</label>
                                <input type="email" name="authorised_email" value="{{ old('authorised_email') }}" class="form-control @error('authorised_email') is-invalid @enderror" required>
                                @error('authorised_email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Mobile Number *</label>
                                <input type="text" name="authorised_mobile" value="{{ old('authorised_mobile') }}" class="form-control @error('authorised_mobile') is-invalid @enderror" required>
                                @error('authorised_mobile')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Include country code (e.g., +91 9876543210).</div>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="row g-3">
                            <div class="col-12">
                                <h6 class="fw-semibold">Area(s) of Partnership Interest *</h6>
                                <p class="text-muted small mb-2">Select one or more partnership categories.</p>
                            </div>
                            @foreach($categoryOptions as $key => $label)
                                <div class="col-md-4">
                                    <div class="form-check">
                                        <input class="form-check-input @error('partnership_categories') is-invalid @enderror" type="checkbox" name="partnership_categories[]" value="{{ $key }}" id="cat_{{ $key }}" {{ in_array($key, $checkedCategories, true) ? 'checked' : '' }}>
                                        <label class="form-check-label" for="cat_{{ $key }}">{{ $label }}</label>
                                    </div>
                                </div>
                            @endforeach
                            <div class="col-12 col-md-6">
                                <label class="form-label mt-2">If Other, please specify</label>
                                <input type="text" name="partnership_category_other" value="{{ old('partnership_category_other') }}" class="form-control @error('partnership_category_other') is-invalid @enderror" placeholder="Describe the partnership category">
                                @error('partnership_category_other')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                @error('partnership_categories')
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="row g-4">
                            <div class="col-12">
                                <h6 class="fw-semibold">Paid Partnership Contribution *</h6>
                                <p class="text-muted small mb-0">Please indicate your preferred paid partnership amount (tick one):</p>
                            </div>
                            @foreach($paidOptions as $key => $option)
                                <div class="col-12">
                                    <div class="border rounded p-3 h-100">
                                        <div class="form-check">
                                            <input class="form-check-input @error('paid_partnership_option') is-invalid @enderror" type="radio" name="paid_partnership_option" id="paid_{{ $key }}" value="{{ $key }}" {{ old('paid_partnership_option') === $key ? 'checked' : '' }} required>
                                            <label class="form-check-label fw-semibold" for="paid_{{ $key }}">{{ $option['label'] }}</label>
                                        </div>
                                        <ul class="small mt-2 mb-0">
                                            @foreach($option['benefits'] as $benefit)
                                                <li>{{ $benefit }}</li>
                                            @endforeach
                                        </ul>
                                    </div>
                                </div>
                            @endforeach
                            @error('paid_partnership_option')
                                <div class="col-12">
                                    <div class="invalid-feedback d-block">{{ $message }}</div>
                                </div>
                            @enderror
                            <div class="col-12">
                                <p class="text-muted small mb-0">Note: Partnership allotment will be on a first-come, first-served basis, subject to approval by KSITM.</p>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="row g-3">
                            <div class="col-12">
                                <h6 class="fw-semibold">Proposed AI Solutions / Offerings *</h6>
                                <textarea name="ai_solutions" rows="3" class="form-control @error('ai_solutions') is-invalid @enderror" required placeholder="Brief description of AI products, platforms, or solutions proposed for exhibition/presentation">{{ old('ai_solutions') }}</textarea>
                                @error('ai_solutions')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12">
                                <h6 class="fw-semibold">Additional Requirements / Expectations</h6>
                                <textarea name="additional_requirements" rows="3" class="form-control @error('additional_requirements') is-invalid @enderror" placeholder="Any specific requirements, expectations, or support requested from the organiser (if any)">{{ old('additional_requirements') }}</textarea>
                                @error('additional_requirements')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="row g-3">
                            <div class="col-12">
                                <h6 class="fw-semibold">Declaration</h6>
                                <p class="text-muted small mb-2">We hereby declare that the information provided above is true and correct to the best of our knowledge. We understand that submission of this Expression of Interest does not guarantee selection and that the final decision rests with KSITM.</p>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Place</label>
                                <input type="text" name="declaration_place" value="{{ old('declaration_place') }}" class="form-control @error('declaration_place') is-invalid @enderror">
                                @error('declaration_place')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input @error('declaration_confirmed') is-invalid @enderror" type="checkbox" name="declaration_confirmed" id="declaration_confirmed" value="1" {{ old('declaration_confirmed') ? 'checked' : '' }} required>
                                    <label class="form-check-label" for="declaration_confirmed">
                                        I confirm the declaration above.
                                    </label>
                                    @error('declaration_confirmed')
                                        <div class="invalid-feedback d-block">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label">Captcha *</label>
                                <div class="d-flex align-items-center gap-3 mb-2">
                                    <img src="{{ captcha_src() }}" alt="Captcha" class="img-fluid" id="captcha-image">
                                    <button type="button" class="btn btn-outline-secondary btn-sm" id="captcha-refresh">Refresh</button>
                                </div>
                                <input type="text" name="captcha" class="form-control @error('captcha') is-invalid @enderror" required placeholder="Enter the text shown above">
                                @error('captcha')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-4">
                            <a href="{{ route('landing') }}" class="btn btn-outline-secondary">Cancel</a>
                            <button class="btn btn-primary" id="eoi-submit" disabled>Submit Expression of Interest</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const checkbox = document.getElementById('declaration_confirmed');
            const submitBtn = document.getElementById('eoi-submit');
            if (!checkbox || !submitBtn) return;

            const syncState = () => {
                submitBtn.disabled = !checkbox.checked;
            };

            syncState();
            checkbox.addEventListener('change', syncState);

            const refreshBtn = document.getElementById('captcha-refresh');
            const captchaImage = document.getElementById('captcha-image');
            if (!refreshBtn || !captchaImage) return;

            refreshBtn.addEventListener('click', function () {
                captchaImage.src = "{{ captcha_src() }}?refresh=" + Date.now();
            });
        });
    </script>
@endpush
