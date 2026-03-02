@extends('layouts.app')

@section('title', 'Additional Speaker Information')

@section('content')
    <div class="row justify-content-center py-4">
        <div class="col-lg-9">
            <div class="card">
                <div class="card-body p-4 p-lg-5">
                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div>
                            <h4 class="fw-semibold mb-1">Additional Speaker Information</h4>
                            <p class="text-muted mb-0">
                                {{ $registration->registration_code }} - {{ $registration->full_name }}
                            </p>
                        </div>
                        <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">Back to reports</a>
                    </div>

                    <div class="border rounded-3 p-3 mb-4 bg-light">
                        <h6 class="fw-semibold mb-3">Registration Summary</h6>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <div class="text-muted small">Registration Code</div>
                                <div class="fw-semibold">{{ $registration->registration_code }}</div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-muted small">Participation Type</div>
                                <div class="fw-semibold">{{ $participationTypeLabel ?? $registration->participation_type ?? '-' }}</div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-muted small">Full Name</div>
                                <div class="fw-semibold">{{ $registration->full_name }}</div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-muted small">Mobile</div>
                                <div class="fw-semibold">{{ $registration->mobile }}</div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-muted small">Email</div>
                                <div class="fw-semibold">{{ $registration->email ?? '-' }}</div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-muted small">Organization</div>
                                <div class="fw-semibold">{{ $registration->organization ?? '-' }}</div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-muted small">Designation</div>
                                <div class="fw-semibold">{{ $registration->designation ?? '-' }}</div>
                            </div>
                            <div class="col-md-4">
                                <div class="text-muted small">Organization Type</div>
                                <div class="fw-semibold">{{ $organizationTypeLabel ?? $registration->organization_type ?? '-' }}</div>
                            </div>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('reports.speaker-details.update', $registration) }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-12">
                                <h6 class="fw-semibold">1. Speaker Session</h6>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Speaker Category *</label>
                                <select name="speaker_category" id="speaker-category" class="form-select @error('speaker_category') is-invalid @enderror" required>
                                    <option value="">-- Select --</option>
                                    @foreach($speakerCategories as $category)
                                        <option value="{{ $category }}" {{ old('speaker_category', $speakerDetail?->speaker_category) === $category ? 'selected' : '' }}>
                                            {{ $category }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('speaker_category')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6" id="panel-role-row" style="display: none;">
                                <label class="form-label">Panel Role *</label>
                                <select name="panel_role_id" id="panel-role" class="form-select @error('panel_role_id') is-invalid @enderror">
                                    <option value="">-- Select --</option>
                                    @foreach($panelRoles as $role)
                                        <option value="{{ $role->id }}" {{ (string) old('panel_role_id', $speakerDetail?->panel_role_id) === (string) $role->id ? 'selected' : '' }}>
                                            {{ $role->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('panel_role_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Topic Selection *</label>
                                <select name="topic_selection_id" class="form-select @error('topic_selection_id') is-invalid @enderror" required>
                                    <option value="">-- Select --</option>
                                    @foreach($topicSelections as $topic)
                                        <option value="{{ $topic->id }}" {{ (string) old('topic_selection_id', $speakerDetail?->topic_selection_id) === (string) $topic->id ? 'selected' : '' }}>
                                            {{ $topic->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('topic_selection_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Slot Allotted *</label>
                                <select name="slot_allotted_option_id" class="form-select @error('slot_allotted_option_id') is-invalid @enderror" required>
                                    <option value="">-- Select --</option>
                                    @foreach($slotAllottedOptions as $slot)
                                        <option value="{{ $slot->id }}" {{ (string) old('slot_allotted_option_id', $speakerDetail?->slot_allotted_option_id) === (string) $slot->id ? 'selected' : '' }}>
                                            {{ $slot->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('slot_allotted_option_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Session Duration *</label>
                                <select name="session_duration_id" class="form-select @error('session_duration_id') is-invalid @enderror" required>
                                    <option value="">-- Select --</option>
                                    @foreach($sessionDurations as $duration)
                                        <option value="{{ $duration->id }}" {{ (string) old('session_duration_id', $speakerDetail?->session_duration_id) === (string) $duration->id ? 'selected' : '' }}>
                                            {{ $duration->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('session_duration_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label">Topic Title *</label>
                                <input type="text" name="topic_title" value="{{ old('topic_title', $speakerDetail?->topic_title) }}" class="form-control @error('topic_title') is-invalid @enderror" required>
                                @error('topic_title')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Exact title of the session.</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Brief Topic Description</label>
                                <textarea name="topic_description" rows="3" class="form-control @error('topic_description') is-invalid @enderror">{{ old('topic_description', $speakerDetail?->topic_description) }}</textarea>
                                @error('topic_description')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">2-3 lines about the topic.</div>
                            </div>

                            <div class="col-12">
                                <hr>
                                <h6 class="fw-semibold">2. Travel & Accommodation</h6>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Mode of Travel *</label>
                                <select name="travel_mode_id" class="form-select @error('travel_mode_id') is-invalid @enderror" required>
                                    <option value="">-- Select --</option>
                                    @foreach($travelModes as $mode)
                                        <option value="{{ $mode->id }}" {{ (string) old('travel_mode_id', $speakerDetail?->travel_mode_id) === (string) $mode->id ? 'selected' : '' }}>
                                            {{ $mode->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('travel_mode_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Travel Confirmation Status *</label>
                                <select name="travel_confirmation_status" class="form-select @error('travel_confirmation_status') is-invalid @enderror" required>
                                    <option value="">-- Select --</option>
                                    @foreach($confirmationOptions as $option)
                                        <option value="{{ $option }}" {{ old('travel_confirmation_status', $speakerDetail?->travel_confirmation_status) === $option ? 'selected' : '' }}>
                                            {{ $option }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('travel_confirmation_status')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label">Flight / Train Details</label>
                                <textarea name="travel_details" rows="3" class="form-control @error('travel_details') is-invalid @enderror">{{ old('travel_details', $speakerDetail?->travel_details) }}</textarea>
                                @error('travel_details')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Airline / Train No, Date, Time, Arrival City.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Accommodation Required *</label>
                                @php
                                    $accommodationRequired = old('accommodation_required', isset($speakerDetail) ? (int) $speakerDetail->accommodation_required : null);
                                @endphp
                                <div class="d-flex gap-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="accommodation_required" id="accommodation-yes" value="1" {{ (string) $accommodationRequired === '1' ? 'checked' : '' }} required>
                                        <label class="form-check-label" for="accommodation-yes">Yes</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="accommodation_required" id="accommodation-no" value="0" {{ (string) $accommodationRequired === '0' ? 'checked' : '' }} required>
                                        <label class="form-check-label" for="accommodation-no">No</label>
                                    </div>
                                </div>
                                @error('accommodation_required')
                                    <div class="text-danger small">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Accommodation Confirmation</label>
                                <select name="accommodation_confirmation_status" class="form-select @error('accommodation_confirmation_status') is-invalid @enderror">
                                    <option value="">-- Select --</option>
                                    @foreach($confirmationOptions as $option)
                                        <option value="{{ $option }}" {{ old('accommodation_confirmation_status', $speakerDetail?->accommodation_confirmation_status) === $option ? 'selected' : '' }}>
                                            {{ $option }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('accommodation_confirmation_status')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Room Number</label>
                                <input type="text" name="room_number" value="{{ old('room_number', $speakerDetail?->room_number) }}" class="form-control @error('room_number') is-invalid @enderror">
                                @error('room_number')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">If assigned.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Local Conveyance Required *</label>
                                @php
                                    $conveyanceRequired = old('local_conveyance_required', isset($speakerDetail) ? (int) $speakerDetail->local_conveyance_required : null);
                                @endphp
                                <div class="d-flex gap-3">
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="local_conveyance_required" id="conveyance-yes" value="1" {{ (string) $conveyanceRequired === '1' ? 'checked' : '' }} required>
                                        <label class="form-check-label" for="conveyance-yes">Yes</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="radio" name="local_conveyance_required" id="conveyance-no" value="0" {{ (string) $conveyanceRequired === '0' ? 'checked' : '' }} required>
                                        <label class="form-check-label" for="conveyance-no">No</label>
                                    </div>
                                </div>
                                @error('local_conveyance_required')
                                    <div class="text-danger small">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label">Pickup / Drop Details</label>
                                <textarea name="pickup_drop_details" rows="3" class="form-control @error('pickup_drop_details') is-invalid @enderror">{{ old('pickup_drop_details', $speakerDetail?->pickup_drop_details) }}</textarea>
                                @error('pickup_drop_details')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Airport / Hotel, Date & Time.</div>
                            </div>

                            <div class="col-12">
                                <hr>
                                <h6 class="fw-semibold">3. Additional Information</h6>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Additional Information / Remarks</label>
                                <textarea name="additional_information" rows="3" class="form-control @error('additional_information') is-invalid @enderror">{{ old('additional_information', $speakerDetail?->additional_information) }}</textarea>
                                @error('additional_information')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text">Speaker topic / exhibitor requirements / partnership details.</div>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end gap-2 mt-4">
                            <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">Cancel</a>
                            <button class="btn btn-primary">Save details</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        (function() {
            const speakerCategory = document.getElementById('speaker-category');
            const panelRoleRow = document.getElementById('panel-role-row');
            const panelRoleInput = document.getElementById('panel-role');

            function togglePanelRole() {
                const isPanel = speakerCategory && speakerCategory.value === 'Panel Discussion';
                if (panelRoleRow) {
                    panelRoleRow.style.display = isPanel ? '' : 'none';
                }
                if (panelRoleInput) {
                    panelRoleInput.required = isPanel;
                    if (!isPanel) {
                        panelRoleInput.value = '';
                    }
                }
            }

            if (speakerCategory) {
                speakerCategory.addEventListener('change', togglePanelRole);
                togglePanelRole();
            }
        })();
    </script>
@endpush
