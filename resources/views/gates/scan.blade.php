@extends('layouts.app_scan')

@section('title', 'Gate scanner')

@section('content')
    <div class="row g-4 py-3">
        <div class="col-lg-6">
            <div class="card">
                <div class="card-body">
                    <h5 class="fw-semibold mb-3">Scan - {{ $gate->name }}</h5>
                    <div id="qr-reader" style="width:100%"></div>
                    <div class="d-flex gap-2 mt-2">
                        <button id="start-scan" class="btn btn-outline-primary">Start camera</button>
                        <button id="stop-scan" class="btn btn-outline-secondary" disabled>Stop camera</button>
                         @if(auth()->user()->isType('scanner'))
                            <a href="{{ route('gates.scans.history', $gate->id) }}" class="btn btn-sm btn-outline-warning">Past scans</a>
                        @endif
                    </div>
                    <div id="camera-controls" class="mt-2" style="display:none">
                        <label for="camera-select" class="form-label small">Choose camera</label>
                        <select id="camera-select" class="form-select form-select-sm"></select>
                        <div class="form-text small text-muted mt-1" id="camera-hint">If you're on a phone the rear camera will be preferred.</div>
                    </div>
                    <div id="session-select-wrap" class="mt-2">
                        <div class="d-flex align-items-center gap-2">
                            <div class="flex-grow-1">
                                <label for="session-select" class="form-label small mb-1">Session</label>
                                <select id="session-select" class="form-select form-select-sm">
                                    <option value="">-- Select session --</option>
                                    @foreach($sessions as $s)
                                        <option value="{{ $s->id }}" data-entry-limit="{{ $s->entry_limit ?? '' }}">
                                            {{ $s->name ? $s->name . ' — ' : '' }}
                                            @if(!empty($s->entry_limit))
                                                (Entry limit: {{ $s->entry_limit }}) 
                                            @endif
                                            {{ optional($s->start_at)->format('d M H:i') }} to {{ optional($s->end_at)->format('d M H:i') }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="align-self-end pb-1">
                                <button id="change-session" type="button" class="btn btn-outline-secondary btn-sm" disabled>Change</button>
                            </div>
                        </div>
                        <div id="session-limit-hint" class="form-text small text-muted mt-1"></div>
                        <div class="form-text small text-muted mt-1">
                            Select a session once; it stays locked for faster scanning. Use "Change" to pick a different session.
                        </div>
                        @if($sessions->isEmpty())
                            <div class="alert alert-warning mt-2 mb-0 p-2 small">No live sessions are available for this gate. Mark a session as Live in Gate management to start scanning.</div>
                        @endif
                    </div>
                    <div id="activity-select-wrap" class="mt-2">
                        <div class="d-flex align-items-center gap-2">
                            <div class="flex-grow-1">
                                <label for="activity-select" class="form-label small mb-1">Activity</label>
                                <select id="activity-select" class="form-select form-select-sm">
                                    <option value="">-- Select activity --</option>
                                    @foreach($activities as $activity)
                                        <option value="{{ $activity->id }}">
                                            {{ $activity->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="align-self-end pb-1">
                                <button id="change-activity" type="button" class="btn btn-outline-secondary btn-sm" disabled>Change</button>
                            </div>
                        </div>
                        <div class="form-text small text-muted mt-1">
                            Select an activity once; it stays locked for faster scanning. Use "Change" to pick a different activity.
                        </div>
                        @if($activities->isEmpty())
                            <div class="alert alert-warning mt-2 mb-0 p-2 small">No activities are available. Add activities before scanning.</div>
                        @endif
                    </div>
                    <hr>
                    <form id="manual-scan-form">
                        <div class="mb-3">
                            <label for="manual-payload" class="form-label">QR payload / registration code / mobile</label>
                            <textarea id="manual-payload" rows="3" class="form-control" placeholder="Paste the scanned QR text or type the registration code"></textarea>
                        </div>
                        <button class="btn btn-success w-100" id="manual-scan-btn">Verify</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card h-100">
                <div class="card-body">
                    <h5 class="fw-semibold mb-3">Gate info</h5>
                    <p class="text-muted mb-0">
                        Scan attendee QR for gate: <strong>{{ $gate->name }}</strong>.
                        @if($gate->once_per_qr)
                            Each QR is allowed to be scanned once for this gate.
                        @else
                            Each QR may be scanned multiple times for this gate.
                        @endif
                    </p>
                    
                    <hr>

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h5 class="fw-semibold mb-0">Recent scans</h5>
                            <small class="text-muted">Last 20 scans by you for this gate</small>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Registration</th>
                                    <th>Session</th>
                                    <th>Activity</th>
                                    <th>When</th>
                                    <th>Result</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($recentScans as $scan)
                                    <tr>
                                        <td>
                                            @if($scan->registration)
                                                <strong>{{ $scan->registration->registration_code }}</strong><br>
                                                <small class="text-muted">{{ $scan->registration->full_name }}</small>
                                            @else
                                                <span class="text-muted">{{ \Illuminate\Support\Str::limit($scan->qr_payload, 18) }}</span>
                                            @endif
                                        </td>
                                        <td>{{ $scan->session?->name ?? '—' }}</td>
                                        <td>{{ $scan->activity?->name ?? '—' }}</td>
                                        <td>{{ optional($scan->scanned_at)->format('d M H:i') ?? '—' }}</td>
                                        <td>
                                            <span class="badge text-bg-{{ $scan->result === 'success' ? 'success' : ($scan->result === 'already_scanned' ? 'info' : 'warning') }}">
                                                {{ ucfirst(str_replace('_',' ', $scan->result)) }}
                                            </span>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">No scans yet for this gate.</td>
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
    <!-- SweetAlert2 (local) -->
    <script src="{{ asset('sweetalert2.all.min.js') }}"></script>
    <script>
        (function(){
            if (typeof Swal === 'undefined') {
                console.error('SweetAlert2 failed to load; falling back to native alert. Check CDN/network or jQuery conflicts.');
                window.Swal = {
                    fire: ({ icon, title, text }) => {
                        alert([title, text].filter(Boolean).join('\n'));
                        return Promise.resolve({ isConfirmed: true, isDismissed: false });
                    }
                };
            }

            const swal = window.Swal;
            const startBtn = document.getElementById('start-scan');
            const stopBtn = document.getElementById('stop-scan');
            const qrRegionId = 'qr-reader';
            const cameraControls = document.getElementById('camera-controls');
            const cameraSelect = document.getElementById('camera-select');
            const cameraHint = document.getElementById('camera-hint');
            const sessionSelect = document.getElementById('session-select');
            const changeSessionBtn = document.getElementById('change-session');
            const sessionLimitHint = document.getElementById('session-limit-hint');
            const activitySelect = document.getElementById('activity-select');
            const changeActivityBtn = document.getElementById('change-activity');
            const manualForm = document.getElementById('manual-scan-form');
            const manualPayload = document.getElementById('manual-payload');
            let html5QrCode = null;
            let isScanning = false;
            let awaitingPrompt = false;
            const sessionKey = `gate_session_{{ $gate->id }}`;
            const activityKey = `gate_activity_{{ $gate->id }}`;
            let autoStarted = false;
            const successAudio = new Audio("{{ asset('success.mp3') }}");
            const errorAudio = new Audio("{{ asset('error.mp3') }}");

            function playSound(sound) {
                if (!sound) return;
                sound.currentTime = 0;
                sound.play().catch(() => {});
            }

            function lockSession() {
                sessionSelect.disabled = true;
                changeSessionBtn.disabled = false;
            }

            function unlockSession() {
                sessionSelect.disabled = false;
                changeSessionBtn.disabled = true;
            }

            function lockActivity() {
                if (activitySelect) activitySelect.disabled = true;
                if (changeActivityBtn) changeActivityBtn.disabled = false;
            }

            function unlockActivity() {
                if (activitySelect) activitySelect.disabled = false;
                if (changeActivityBtn) changeActivityBtn.disabled = true;
            }

            function persistSession() {
                const val = sessionSelect.value;
                if (val) {
                    localStorage.setItem(sessionKey, val);
                    lockSession();
                } else {
                    localStorage.removeItem(sessionKey);
                    unlockSession();
                }
                updateSessionLimitHint();
            }

            function persistActivity() {
                if (!activitySelect) return;
                const val = activitySelect.value;
                if (val) {
                    localStorage.setItem(activityKey, val);
                    lockActivity();
                } else {
                    localStorage.removeItem(activityKey);
                    unlockActivity();
                }
            }

            function updateSessionLimitHint() {
                if (!sessionLimitHint || !sessionSelect) return;
                const option = sessionSelect.options[sessionSelect.selectedIndex];
                if (!option || !option.value) {
                    sessionLimitHint.textContent = '';
                    return;
                }
                const limit = option.dataset.entryLimit;
                sessionLimitHint.textContent = limit
                    ? `Entry limit for this session: ${limit}`
                    : 'Entry limit for this session: not set';
            }

            // Restore session selection on load
            (function restoreSession() {
                const saved = localStorage.getItem(sessionKey);
                if (saved) {
                    const option = sessionSelect.querySelector(`option[value="${saved}"]`);
                    if (option) {
                        sessionSelect.value = saved;
                        lockSession();
                    } else {
                        localStorage.removeItem(sessionKey);
                        unlockSession();
                    }
                } else {
                    unlockSession();
                }
                updateSessionLimitHint();
            })();

            (function restoreActivity() {
                if (!activitySelect) return;
                const saved = localStorage.getItem(activityKey);
                if (saved) {
                    const option = activitySelect.querySelector(`option[value="${saved}"]`);
                    if (option) {
                        activitySelect.value = saved;
                        lockActivity();
                    } else {
                        localStorage.removeItem(activityKey);
                        unlockActivity();
                    }
                } else {
                    unlockActivity();
                }
            })();

            function releaseScanControl() {
                if (!isScanning && !awaitingPrompt) {
                    startBtn.disabled = false;
                }
                stopBtn.disabled = true;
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
                }) : Promise.resolve({ isConfirmed: true })).then((result) => {
                    if (result?.isConfirmed) {
                        window.location.reload();
                    }
                }).finally(() => {
                    awaitingPrompt = false;
                    releaseScanControl();
                });
            }

            function submitPayload(payload) {
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                const sessionId = sessionSelect?.value || null;
                const activityId = activitySelect?.value || null;
                if (!sessionId) {
                    showAlert('error', 'Session required', 'Please select a session before scanning.');
                    return;
                }
                if (!activityId) {
                    showAlert('error', 'Activity required', 'Please select an activity before scanning.');
                    return;
                }

                fetch("{{ route('gates.scan.post', $gate->id) }}", {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': token },
                    body: JSON.stringify({ payload: payload, session_id: sessionId, activity_id: activityId })
                })
                .then(r => r.json())
                .then(data => {
                    if (data.result === 'success'){
                        playSound(successAudio);
                        showAlert('success', 'Scanned', data.message || 'Scanned successfully', { showCancelButton: false, confirmButtonText: 'OK' });
                    } else if (data.result === 'already_scanned'){
                        playSound(errorAudio);
                        showAlert('info', 'Already scanned', data.message || 'This QR was already scanned', { showCancelButton: false, confirmButtonText: 'OK' });
                    } else {
                        playSound(errorAudio);
                        showAlert('error', 'Not found', data.message || 'Attendee not found');
                    }
                })
                .catch(err => {
                    console.error(err);
                    playSound(errorAudio);
                    showAlert('error','Error','Unable to scan');
                });
            }

            async function onScanSuccess(decodedText){
                try{ await html5QrCode.stop(); }catch(e){}
                isScanning=false; releaseScanControl();
                submitPayload(decodedText);
            }

            function onScanFailure(err){}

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
                const config = { fps:10, qrbox: { width:250, height:250 } };
                if (!html5QrCode) html5QrCode = new Html5Qrcode(qrRegionId, false);
                await html5QrCode.start(cameraId, config, onScanSuccess, onScanFailure);
                isScanning=true; startBtn.disabled=true; stopBtn.disabled=false;
            }

            async function startScanning() {
                if (isScanning) return;
                try {
                    const cameras = await Html5Qrcode.getCameras();
                    if (!cameras || cameras.length === 0) {
                        showAlert('error', 'No camera', 'No camera found on this device. Use manual input.');
                        return;
                    }

                    await populateCameraList(cameras);

                    const mobile = isMobileDevice();
                    let preferredCameraId = cameras[0].id;
                    for (const cam of cameras) {
                        const label = (cam.label || '').toLowerCase();
                        if (mobile) {
                            if (label.includes('back') || label.includes('rear') || label.includes('environment')) { preferredCameraId = cam.id; break; }
                        } else {
                            if (label.includes('front') || label.includes('integrated') || label.includes('camera')) { preferredCameraId = cam.id; break; }
                        }
                    }

                    cameraSelect.value = preferredCameraId;
                    cameraHint.textContent = mobile ? 'Using rear camera on phone when available.' : 'Select a camera for scanning (laptops/desktops).';

                    await startWithCameraId(preferredCameraId);
                } catch (e) {
                    console.error(e); showAlert('error','Camera error','Unable to access camera.');
                }
            }

            startBtn.addEventListener('click', async function(e){
                e.preventDefault();
                await startScanning();
            });

            cameraSelect.addEventListener('change', async function() {
                const id = cameraSelect.value; if (!id) return;
                if (isScanning && html5QrCode) { try{ await html5QrCode.stop(); }catch(e){} isScanning=false; }
                try{ await startWithCameraId(id); } catch (e) { console.error('Failed to start selected camera', e); showAlert('error','Camera error','Unable to start the selected camera.'); }
            });

            stopBtn.addEventListener('click', async function(e){ e.preventDefault(); if(!isScanning||!html5QrCode) return; try{ await html5QrCode.stop(); }catch(e){} isScanning=false; startBtn.disabled=false; stopBtn.disabled=true; });

            manualForm.addEventListener('submit', function(e) {
                e.preventDefault();
                const payload = (manualPayload?.value || '').trim();
                if (!payload) {
                    showAlert('error', 'Missing payload', 'Paste the QR payload, registration code, or mobile number.');
                    return;
                }
                submitPayload(payload);
            });

            sessionSelect.addEventListener('change', function() {
                persistSession();
                if (!autoStarted && sessionSelect.value && activitySelect?.value) {
                    autoStarted = true;
                    startScanning();
                }
            });

            changeSessionBtn.addEventListener('click', function() {
                unlockSession();
                sessionSelect.focus();
            });

            activitySelect?.addEventListener('change', function() {
                persistActivity();
                if (!autoStarted && activitySelect.value && sessionSelect?.value) {
                    autoStarted = true;
                    startScanning();
                }
            });

            changeActivityBtn?.addEventListener('click', function() {
                unlockActivity();
                activitySelect?.focus();
            });

            // Auto-start camera if a session is already selected (persisted)
            if (sessionSelect.value && activitySelect?.value) {
                autoStarted = true;
                startScanning();
            }
        })();
    </script>
@endpush
