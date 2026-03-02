@extends('layouts.app')

@section('title', 'QR verification')

@section('content')
    <div class="row">
        <div class="col-12 mb-3">
            <div class="alert alert-info d-flex justify-content-between align-items-center">
                <div>
                    <strong>Current Selection:</strong> <span id="gate-session-display">No gate/session selected</span>
                </div>
                <button id="change-gate-session" class="btn btn-outline-primary btn-sm">Change Gate/Session</button>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-lg-4">
            <div class="card" id="scan-verify-section">
                <div class="card-body">
                    <h5 class="fw-semibold mb-3">Scan / verify</h5>
                    <div id="scan-disabled-alert" class="alert alert-warning small d-none" role="alert">
                        Select a gate and session to enable scanning and verification.
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Use camera to scan QR (mobile friendly)</label>
                        <div id="qr-reader" style="width:100%"></div>
                        <div class="d-flex gap-2 mt-2">
                            <button id="start-scan" class="btn btn-outline-primary">Start camera</button>
                            <button id="stop-scan" class="btn btn-outline-secondary" disabled>Stop camera</button>
                        </div>

                        <div id="camera-controls" class="mt-2" style="display:none">
                            <label for="camera-select" class="form-label small">Choose camera</label>
                            <select id="camera-select" class="form-select form-select-sm"></select>
                            <div class="form-text small text-muted mt-1" id="camera-hint">If you're on a phone the rear camera will be preferred.</div>
                        </div>
                    </div>

                    <hr>

                    <form id="manual-verify-form" method="POST" action="{{ route('verification.verify') }}">
                        @csrf
                        <input type="hidden" name="template_id" id="template-id-input" value="{{ $defaultTemplate?->id }}">
                        <div class="mb-3">
                            <label class="form-label">QR payload / registration code / mobile</label>
                            <textarea id="payload" name="payload" rows="3" class="form-control @error('payload') is-invalid @enderror"
                                placeholder="Paste the scanned QR text or type the registration code">{{ old('payload') }}</textarea>
                            @error('payload')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Device QR input (auto verify prompt)</label>
                            <input id="device-payload" type="text" class="form-control" placeholder="Scan or paste QR payload here">
                            <div class="form-text">A verify prompt will appear automatically after a payload is entered.</div>
                        </div>
                        <button class="btn btn-success w-100">Verify</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card mt-2">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h5 class="fw-semibold mb-0">Recent verifications</h5>
                            <small class="text-muted">Latest 20 scans</small>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <label for="template-id" class="text-muted small mb-0">Print template</label>
                            <select id="template-id" class="form-select form-select-sm" style="width:180px;">
                                @foreach($templates as $template)
                                    <option value="{{ $template->id }}" {{ ($defaultTemplate?->id === $template->id) ? 'selected' : '' }}>
                                        {{ $template->name }}
                                    </option>
                                @endforeach
                            </select>
                            @if(auth()->user()?->isType('report'))
                                <a href="{{ route('print-manager.templates.index') }}" class="btn btn-outline-secondary btn-sm">Manage templates</a>
                            @endif
                            <a href="{{ route('verification.mobile') }}" class="btn btn-outline-secondary btn-sm">Advanced verification</a>
                            <a href="{{ route('verification.all') }}" class="btn btn-outline-secondary btn-sm">All verifications</a>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Registration</th>
                                    <th>Verifier</th>
                                    <th>When</th>
                                    <th>Result</th>
                                    <th>Prints</th>
                                    <th>Last printed</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($recent as $log)
                                    <tr>
                                        <td>
                                            @if ($log->registration)
                                                <strong>{{ $log->registration->registration_code }}</strong><br>
                                                <small class="text-muted">{{ $log->registration->full_name }} (ID No: {{ $log->registration->id }})</small>
                                            @else
                                                <span class="text-muted">{{ \Illuminate\Support\Str::limit($log->qr_payload, 18) }}</span>
                                            @endif
                                        </td>
                                        <td>{{ $log->verifier?->name ?? '—' }}</td>
                                        <td>{{ $log->verified_at?->format('d M H:i') ?? '—' }}</td>
                                        <td>
                                            <span class="badge text-bg-{{ $log->result === 'success' ? 'success' : 'warning' }}">
                                                {{ ucfirst($log->result) }}
                                            </span>
                                        </td>
                                        <td>{{ $log->prints_count ?? 0 }}</td>
                                        <td>{{ $log->last_printed_at?->format('d M H:i') ?? '—' }}</td>
                                        <td>
                                            @if($log->result === 'success')
                                                <a href="{{ route('verification.print', $log->id) }}" data-print-base="{{ route('verification.print', $log->id) }}" target="_blank" class="btn btn-sm btn-outline-primary print-link">Print ID</a>
                                            @else
                                                <button class="btn btn-sm btn-outline-secondary" disabled>Print ID</button>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-4">
                                            No verifications logged yet.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <!-- html5-qrcode via ScanApp CDN with local fallback -->
    <script src="https://scanapp.org/assets/html5-qrcode.min.js"></script>
    <script>
        if (typeof Html5Qrcode === 'undefined') {
            document.write(`<script src="{{ asset('html5-qrcode.js') }}"><\\/script>`);
        }
    </script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/sweetalert/2.1.2/sweetalert.min.js" integrity="sha512-AA1Bzp5Q0K1KanKKmvN/4d3IRKVlv9PYgwFPvm32nPO6QS8yH1HO7LbgB1pgiOxPtfeg5zEn2ba64MUcqJx6CA==" crossorigin="anonymous" referrerpolicy="no-referrer"></script>
    <!-- SweetAlert2 (local, avoids CDN failures) -->
    <script src="{{ asset('sweetalert2.all.min.js') }}"></script>

    <script>
        (function() {
            if (typeof Swal === 'undefined') {
                console.error('SweetAlert2 failed to load; falling back to native alert. Check CDN/network or jQuery conflicts.');
                window.Swal = {
                    fire: ({ icon, title, text }) => {
                        alert([title, text].filter(Boolean).join('\n'));
                        return Promise.resolve({ isConfirmed: true, isDismissed: false });
                    }
                };
            }

            if (typeof window.jQuery !== 'undefined') {
                console.debug('jQuery detected (version)', window.jQuery.fn?.jquery);
            }

            const swal = window.Swal;

            const startBtn = document.getElementById('start-scan');
            const stopBtn = document.getElementById('stop-scan');
            const payloadEl = document.getElementById('payload');
            const devicePayloadEl = document.getElementById('device-payload');
            const templateSelect = document.getElementById('template-id');
            const templateInput = document.getElementById('template-id-input');
            const qrRegionId = 'qr-reader';
            const cameraControls = document.getElementById('camera-controls');
            const cameraSelect = document.getElementById('camera-select');
            const cameraHint = document.getElementById('camera-hint');
            const scanSection = document.getElementById('scan-verify-section');
            const scanDisabledAlert = document.getElementById('scan-disabled-alert');
            let html5QrCode = null;
            let isScanning = false;
            let awaitingPrompt = false;
            const successAudio = new Audio("{{ asset('success.mp3') }}");
            const errorAudio = new Audio("{{ asset('error.mp3') }}");
            let selectedGateId = null;
            let selectedSessionId = null;

            function setScanEnabled(enabled) {
                const disabled = !enabled;
                if (scanDisabledAlert) {
                    scanDisabledAlert.classList.toggle('d-none', !disabled);
                }
                if (scanSection) {
                    scanSection.classList.toggle('opacity-50', disabled);
                }
                if (payloadEl) payloadEl.disabled = disabled;
                if (devicePayloadEl) devicePayloadEl.disabled = disabled;
                if (cameraSelect) cameraSelect.disabled = disabled;
                const verifyButton = document.querySelector('#manual-verify-form button[type="submit"]');
                if (verifyButton) verifyButton.disabled = disabled;
                startBtn.disabled = disabled || isScanning || awaitingPrompt;
                stopBtn.disabled = disabled || !isScanning;
            }

            function requireGateSession() {
                if (!selectedGateId || !selectedSessionId) {
                    showAlert('warning', 'Gate/session required', 'Please select a gate and session to start verification.');
                    setScanEnabled(false);
                    return false;
                }
                return true;
            }

            function playSound(sound) {
                if (!sound) return;
                sound.currentTime = 0;
                sound.play().catch(() => {});
            }

            function releaseScanControl() {
                // Re-enable start only when we are not scanning or holding a modal prompt
                if (!isScanning && !awaitingPrompt && selectedGateId && selectedSessionId) {
                    startBtn.disabled = false;
                } else {
                    startBtn.disabled = true;
                }
                stopBtn.disabled = true;
            }

            function restartScanIfPossible() {
                if (!selectedGateId || !selectedSessionId) return;
                if (!cameraSelect || !cameraSelect.value) return;
                if (isScanning) return;
                startWithCameraId(cameraSelect.value).catch(() => {
                    // ignore restart errors
                });
            }

            function showAlert(type, title, text, options = {}) {
                awaitingPrompt = true;
                startBtn.disabled = true;
                return (swal?.fire ? swal.fire({
                    icon: type,
                    title: title,
                    text: text,
                    showCancelButton: options.showCancelButton ?? false,
                    confirmButtonText: options.confirmButtonText ?? 'OK',
                    cancelButtonText: options.cancelButtonText ?? 'Close',
                    reverseButtons: true,
                }) : Promise.resolve({ isConfirmed: true })).finally(() => {
                    awaitingPrompt = false;
                    releaseScanControl();
                    restartScanIfPossible();
                });
            }

            function showPrintPrompt(icon, title, text, printUrl) {
                awaitingPrompt = true;
                startBtn.disabled = true;
                return (swal?.fire ? swal.fire({
                    icon,
                    title,
                    text,
                    showCancelButton: true,
                    confirmButtonText: 'Print ID',
                    cancelButtonText: 'Skip',
                    reverseButtons: true,
                }) : Promise.resolve({ isConfirmed: true })).then((result) => {
                    if (result?.isConfirmed && printUrl) {
                        window.open(printUrl, '_blank');
                    }
                }).finally(() => {
                    awaitingPrompt = false;
                    releaseScanControl();
                    restartScanIfPossible();
                });
            }

            function showDeliveryPrompt(details) {
                const name = details?.full_name || 'Unknown';
                const idNo = details?.id ? `ID No: ${details.id}` : 'ID No: —';
                const phone = details?.mobile ? `Phone: ${details.mobile}` : 'Phone: —';
                const priorityHtml = details?.priority_access
                    ? '<br><strong style="display:inline-block;padding:4px 10px;border-radius:999px;background:#ffe58f;color:#8a3d00;">Priority person</strong>'
                    : '';
                const accessHtml = details?.all_session_access
                    ? '<br><strong style="display:inline-block;padding:4px 10px;border-radius:999px;background:#e6fffb;color:#006d75;">All-session access</strong>'
                    : '';
                const html = `${name}<br>${idNo}<br>${phone}${priorityHtml}${accessHtml}<br><br>Deliver kit to this registration?`;
                awaitingPrompt = true;
                startBtn.disabled = true;
                playSound(successAudio);
                return (swal?.fire ? swal.fire({
                    icon: 'question',
                    title: 'Confirm delivery',
                    html,
                    showCancelButton: true,
                    confirmButtonText: 'Deliver kit',
                    cancelButtonText: 'Skip',
                    reverseButtons: true,
                }) : Promise.resolve({ isConfirmed: true })).finally(() => {
                    awaitingPrompt = false;
                });
            }

            function showVerifyNowPrompt(details) {
                const name = details?.full_name || 'Unknown';
                const idNo = details?.id ? `ID No: ${details.id}` : 'ID No: —';
                const phone = details?.mobile ? `Phone: ${details.mobile}` : 'Phone: —';
                const priorityHtml = details?.priority_access
                    ? '<br><strong style="display:inline-block;padding:4px 10px;border-radius:999px;background:#ffe58f;color:#8a3d00;">Priority person</strong>'
                    : '';
                const accessHtml = details?.all_session_access
                    ? '<br><strong style="display:inline-block;padding:4px 10px;border-radius:999px;background:#e6fffb;color:#006d75;">All-session access</strong>'
                    : '';
                const html = `${name}<br>${idNo}<br>${phone}${priorityHtml}${accessHtml}<br><br>Verify now?`;
                awaitingPrompt = true;
                startBtn.disabled = true;
                playSound(successAudio);
                return (swal?.fire ? swal.fire({
                    icon: 'question',
                    title: 'Verify now',
                    html,
                    showCancelButton: true,
                    confirmButtonText: 'Verify',
                    cancelButtonText: 'Cancel',
                    reverseButtons: true,
                }) : Promise.resolve({ isConfirmed: true })).finally(() => {
                    awaitingPrompt = false;
                });
            }

            function showGateSessionSelector() {
                const gates = @json($gates);
                if (!gates || gates.length === 0) {
                    showAlert('error', 'No gates configured', 'Please contact administrator to configure gates and sessions.');
                    setScanEnabled(false);
                    return Promise.resolve();
                }

                // Load from localStorage
                selectedGateId = sessionStorage.getItem('verification_gate_id');
                selectedSessionId = sessionStorage.getItem('verification_session_id');

                return new Promise((resolve) => {
                    const gateOptions = gates.map(gate => `<option value="${gate.id}" ${selectedGateId == gate.id ? 'selected' : ''}>${gate.name}</option>`).join('');
                    const html = `
                        <div class="mb-3">
                            <label for="gate-select" class="form-label">Select Gate</label>
                            <select id="gate-select" class="form-select">
                                <option value="">Choose a gate...</option>
                                ${gateOptions}
                            </select>
                        </div>
                        <div class="mb-3">
                            <label for="session-select" class="form-label">Select Session</label>
                            <select id="session-select" class="form-select" ${!selectedGateId ? 'disabled' : ''}>
                                <option value="">Choose a session...</option>
                            </select>
                        </div>
                        <div class="text-muted small">
                            <p>Scans will be restricted to registrations assigned to the selected session.</p>
                            <p>You can change this selection anytime by clicking the "Change Gate/Session" button.</p>
                        </div>
                    `;

                    (swal?.fire ? swal.fire({
                        title: 'Select Gate & Session',
                        html: html,
                        showCancelButton: true,
                        confirmButtonText: 'Confirm',
                        cancelButtonText: 'Cancel',
                        allowOutsideClick: false,
                        allowEscapeKey: false,
                        didOpen: () => {
                            const gateSelect = document.getElementById('gate-select');
                            const sessionSelect = document.getElementById('session-select');

                            gateSelect.addEventListener('change', function() {
                                const gateId = this.value;
                                sessionSelect.innerHTML = '<option value="">Loading...</option>';
                                sessionSelect.disabled = true;

                                if (gateId) {
                                    fetch(`{{ route('verification.gate.sessions') }}?gate_id=${gateId}`)
                                        .then(r => r.json())
                                        .then(sessions => {
                                            sessionSelect.innerHTML = '<option value="">Choose a session...</option>';
                                            sessions.forEach(session => {
                                                const option = document.createElement('option');
                                                option.value = session.id;
                                                option.textContent = session.name;
                                                if (selectedSessionId == session.id) option.selected = true;
                                                sessionSelect.appendChild(option);
                                            });
                                            sessionSelect.disabled = false;
                                        })
                                        .catch(() => {
                                            sessionSelect.innerHTML = '<option value="">Error loading sessions</option>';
                                        });
                                } else {
                                    sessionSelect.innerHTML = '<option value="">Choose a session...</option>';
                                    sessionSelect.disabled = true;
                                }
                            });

                            // Trigger change if gate is pre-selected
                            if (selectedGateId) {
                                gateSelect.dispatchEvent(new Event('change'));
                            }
                        },
                        preConfirm: () => {
                            const gateId = document.getElementById('gate-select').value;
                            const sessionId = document.getElementById('session-select').value;
                            if (!gateId || !sessionId) {
                                Swal.showValidationMessage('Please select both gate and session');
                                return false;
                            }
                            return { gateId, sessionId };
                        }
                    }) : Promise.resolve({ isConfirmed: true, value: { gateId: selectedGateId, sessionId: selectedSessionId } })).then((result) => {
                        if (result.isConfirmed && result.value) {
                            selectedGateId = result.value.gateId;
                            selectedSessionId = result.value.sessionId;
                            sessionStorage.setItem('verification_gate_id', selectedGateId);
                            sessionStorage.setItem('verification_session_id', selectedSessionId);
                            updateGateSessionDisplay();
                            setScanEnabled(true);
                        }
                        resolve();
                    });
                });
            }

            function updateGateSessionDisplay() {
                const displayEl = document.getElementById('gate-session-display');
                if (displayEl && selectedGateId && selectedSessionId) {
                    const gates = @json($gates);
                    const selectedGate = gates.find(g => g.id == selectedGateId);
                    if (selectedGate) {
                        displayEl.textContent = `Gate: ${selectedGate.name} | Session: Loading...`;
                        // Load session name
                        fetch(`{{ route('verification.gate.sessions') }}?gate_id=${selectedGateId}`)
                            .then(r => r.json())
                            .then(sessions => {
                                const session = sessions.find(s => s.id == selectedSessionId);
                                if (session) {
                                    displayEl.textContent = `Gate: ${selectedGate.name} | Session: ${session.name}`;
                                }
                            });
                    }
                }
            }

            function postJson(url, payload) {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                return fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': token
                    },
                    body: JSON.stringify(payload)
                }).then(r => r.json());
            }

            function handleVerification(payload) {
                if (!requireGateSession()) {
                    return Promise.resolve();
                }
                const selectedTemplateId = templateSelect?.value || null;

                return postJson("{{ route('verification.verify') }}", {
                    payload,
                    template_id: selectedTemplateId
                })
                .then(data => {
                    if (data.result === 'success') {
                        awaitingPrompt = true;
                        startBtn.disabled = true;
                        playSound(successAudio);
                        showPrintPrompt(
                            'success',
                            'Verified',
                            data.message || 'Verified successfully',
                            data.print_url || null
                        );
                    } else if (data.result === 'already_verified') {
                        playSound(errorAudio);
                        showAlert(
                            'info',
                            'Already verified',
                            data.message || 'This attendee was already verified earlier.',
                            { showCancelButton: false, confirmButtonText: 'OK' }
                        );
                    } else {
                        playSound(errorAudio);
                        showAlert('error', 'Verification failed', data.message || 'No match found');
                    }
                })
                .catch(err => {
                    console.error(err);
                    playSound(errorAudio);
                    showAlert('error', 'Error', 'Unable to verify. Try manual submission.');
                });
            }

            function lookupAndConfirm(payload) {
                if (!requireGateSession()) {
                    return Promise.resolve();
                }
                return postJson("{{ route('verification.lookup') }}", { payload })
                    .then(data => {
                        if (data.result === 'found') {
                            // Check if gate/session is selected and matches (unless all-session access)
                            if (selectedSessionId && data.registration?.gate_session_id != selectedSessionId && !data.registration?.all_session_access && !data.registration?.priority_access) {
                                const name = data.registration?.full_name || 'Unknown';
                                const idNo = data.registration?.id ? `ID No: ${data.registration.id}` : 'ID No: —';
                                playSound(errorAudio);
                                showAlert('warning', 'Session mismatch', `${name}\n${idNo}\n\nThis registration is not assigned to the selected session. Please scan registrations for the selected gate/session only.`);
                                return;
                            }

                            return showDeliveryPrompt(data.registration).then((result) => {
                                if (result?.isConfirmed) {
                                    return handleVerification(payload);
                                }
                                releaseScanControl();
                                restartScanIfPossible();
                            });
                        }

                        if (data.result === 'not_approved') {
                            playSound(errorAudio);
                            showAlert('warning', 'Not approved', data.message || 'Registration not approved yet.');
                            return;
                        }

                        playSound(errorAudio);
                        showAlert('error', 'Not found', data.message || 'No match found');
                    })
                    .catch(err => {
                        console.error(err);
                        playSound(errorAudio);
                        showAlert('error', 'Error', 'Unable to lookup. Try manual submission.');
                    });
            }

            function lookupAndConfirmDevice(payload) {
                if (!requireGateSession()) {
                    return Promise.resolve();
                }
                return postJson("{{ route('verification.lookup') }}", { payload })
                    .then(data => {
                        if (data.result === 'found') {
                            if (selectedSessionId && data.registration?.gate_session_id != selectedSessionId && !data.registration?.all_session_access && !data.registration?.priority_access) {
                                const name = data.registration?.full_name || 'Unknown';
                                const idNo = data.registration?.id ? `ID No: ${data.registration.id}` : 'ID No: —';
                                playSound(errorAudio);
                                showAlert('warning', 'Session mismatch', `${name}\n${idNo}\n\nThis registration is not assigned to the selected session. Please scan registrations for the selected gate/session only.`);
                                return;
                            }

                            return showVerifyNowPrompt(data.registration).then((result) => {
                                if (result?.isConfirmed) {
                                    return handleVerification(payload);
                                }
                                releaseScanControl();
                                restartScanIfPossible();
                            });
                        }

                        if (data.result === 'not_approved') {
                            playSound(errorAudio);
                            showAlert('warning', 'Not approved', data.message || 'Registration not approved yet.');
                            return;
                        }

                        playSound(errorAudio);
                        showAlert('error', 'Not found', data.message || 'No match found');
                    })
                    .catch(err => {
                        console.error(err);
                        playSound(errorAudio);
                        showAlert('error', 'Error', 'Unable to lookup. Try manual submission.');
                    });
            }

            async function onScanSuccess(decodedText) {
                // Stop scanning to avoid duplicate reads
                try {
                    await html5QrCode.stop();
                } catch (e) {
                    // ignore
                }
                isScanning = false;
                releaseScanControl();

                // populate and send via AJAX for instant feedback
                payloadEl.value = decodedText;
                lookupAndConfirm(decodedText);
            }

            function onScanFailure(error) {
                // noop for now; could show a small status
            }

            function isMobileDevice() {
                return /Mobi|Android|iPhone|iPad|iPod|Windows Phone/i.test(navigator.userAgent) || navigator.maxTouchPoints && navigator.maxTouchPoints > 1;
            }

            async function populateCameraList(cameras) {
                cameraSelect.innerHTML = '';
                cameras.forEach((cam, idx) => {
                    const opt = document.createElement('option');
                    opt.value = cam.id;
                    opt.text = cam.label || `Camera ${idx + 1}`;
                    cameraSelect.appendChild(opt);
                });
                cameraControls.style.display = 'block';
            }

            async function startWithCameraId(cameraId) {
                const config = { fps: 10, qrbox: { width: 250, height: 250 } };
                if (!html5QrCode) html5QrCode = new Html5Qrcode(qrRegionId, /* verbose= */ false);
                await html5QrCode.start(cameraId, config, onScanSuccess, onScanFailure);
                isScanning = true;
                startBtn.disabled = true;
                stopBtn.disabled = false;
            }

            startBtn.addEventListener('click', async function(e) {
                e.preventDefault();
                if (isScanning) return;
                if (!requireGateSession()) return;

                try {
                    const cameras = await Html5Qrcode.getCameras();

                    if (!cameras || cameras.length === 0) {
                        showAlert('error', 'No camera', 'No camera found on this device. Use manual input.');
                        return;
                    }

                    // populate camera list so laptops/desktops can choose
                    await populateCameraList(cameras);

                    const mobile = isMobileDevice();

                    let preferredCameraId = cameras[0].id;
                    for (const cam of cameras) {
                        const label = (cam.label || '').toLowerCase();
                        if (mobile) {
                            // prefer rear camera on mobile
                            if (label.includes('back') || label.includes('rear') || label.includes('environment')) {
                                preferredCameraId = cam.id;
                                break;
                            }
                        } else {
                            // on desktop prefer front camera named 'camera' or just pick first
                            if (label.includes('front') || label.includes('integrated') || label.includes('camera')) {
                                preferredCameraId = cam.id;
                                break;
                            }
                        }
                    }

                    // set selection to preferred camera
                    cameraSelect.value = preferredCameraId;
                    cameraHint.textContent = mobile ? 'Using rear camera on phone when available.' : 'Select a camera for scanning (laptops/desktops).';

                    await startWithCameraId(preferredCameraId);
                } catch (err) {
                    console.error(err);
                    showAlert('error', 'Camera error', 'Unable to access camera. Please grant permission or use manual input.');
                }
            });

            cameraSelect.addEventListener('change', async function() {
                const id = cameraSelect.value;
                if (!id) return;
                if (!requireGateSession()) return;
                if (isScanning && html5QrCode) {
                    try {
                        await html5QrCode.stop();
                    } catch (e) {
                        // ignore
                    }
                    isScanning = false;
                }
                try {
                    await startWithCameraId(id);
                } catch (e) {
                    console.error('Failed to start selected camera', e);
                    showAlert('error', 'Camera error', 'Unable to start the selected camera.');
                }
            });

            stopBtn.addEventListener('click', async function(e) {
                e.preventDefault();
                if (!isScanning || !html5QrCode) return;
                try {
                    await html5QrCode.stop();
                } catch (e) {
                    console.warn('stop error', e);
                }
                isScanning = false;
                startBtn.disabled = false;
                stopBtn.disabled = true;
            });

            // show flash messages via SweetAlert when page reloads
            document.addEventListener('DOMContentLoaded', function() {
                @if(session('status'))
                    @if(session('verification_id'))
                        // If we have a verification id in session, show a success dialog with Print option
                        (swal?.fire ? swal.fire({
                            icon: 'success',
                            title: 'Verified',
                            text: @json(session('status')),
                            showCancelButton: true,
                            confirmButtonText: 'Print ID',
                            cancelButtonText: 'Close',
                        }) : Promise.resolve({ isConfirmed: true })).then((result) => {
                    if (result.isConfirmed) {
                        const urlTemplate = "{{ route('verification.print', 'VER_ID') }}";
                        const url = urlTemplate.replace('VER_ID', {{ session('verification_id') }});
                        const templateId = templateSelect?.value || @json(session('template_id'));
                        const finalUrl = templateId ? `${url}?template_id=${encodeURIComponent(templateId)}` : url;
                        window.open(finalUrl, '_blank');
                    }
                });
            @else
                showAlert('success', 'Success', @json(session('status')));
                    @endif
                @endif

                @if(session('error'))
                    showAlert('error', 'Error', @json(session('error')));
                @endif

                // Restore gate/session selection from local storage
                selectedGateId = sessionStorage.getItem('verification_gate_id');
                selectedSessionId = sessionStorage.getItem('verification_session_id');

                // Show gate/session selector if not selected
                if (!selectedGateId || !selectedSessionId) {
                    setScanEnabled(false);
                    showGateSessionSelector();
                } else {
                    updateGateSessionDisplay();
                    setScanEnabled(true);
                }

                // Add event listener for change button
                const changeBtn = document.getElementById('change-gate-session');
                if (changeBtn) {
                    changeBtn.addEventListener('click', function() {
                        showGateSessionSelector();
                    });
                }
            });

            function updateTemplateSelection() {
                if (templateInput && templateSelect) {
                    templateInput.value = templateSelect.value;
                }
                document.querySelectorAll('.print-link[data-print-base]').forEach((link) => {
                    const base = link.getAttribute('data-print-base') || link.getAttribute('href');
                    if (!base) return;
                    const templateId = templateSelect?.value;
                    link.setAttribute('href', templateId ? `${base}?template_id=${encodeURIComponent(templateId)}` : base);
                });
            }

            if (templateSelect) {
                templateSelect.addEventListener('change', updateTemplateSelection);
                updateTemplateSelection();
            }

            const manualForm = document.getElementById('manual-verify-form');
            if (manualForm) {
                manualForm.addEventListener('submit', function(e) {
                    e.preventDefault();
                    if (!requireGateSession()) return;
                    const payload = (payloadEl?.value || '').trim();
                    if (!payload) {
                        showAlert('error', 'Missing payload', 'Paste the QR payload, registration code, or mobile number.');
                        return;
                    }
                    lookupAndConfirm(payload);
                });
            }

            if (devicePayloadEl) {
                let deviceTimer = null;
                let lastDevicePayload = '';
                devicePayloadEl.addEventListener('input', function() {
                    const payload = (devicePayloadEl.value || '').trim();
                    if (!payload || payload === lastDevicePayload) {
                        return;
                    }
                    clearTimeout(deviceTimer);
                    deviceTimer = setTimeout(() => {
                        lastDevicePayload = payload;
                        lookupAndConfirmDevice(payload).finally(() => {
                            devicePayloadEl.value = '';
                            lastDevicePayload = '';
                        });
                    }, 250);
                });
            }
        })();
    </script>
@endpush
