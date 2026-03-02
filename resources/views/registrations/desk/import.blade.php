@extends('layouts.app')

@section('title', 'Import Registrations')

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div>
            <h3 class="fw-semibold mb-1">Import registrations</h3>
            <p class="text-muted mb-0">Upload CSV to create registrations from the desk module.</p>
        </div>
        <div>
            <a class="btn btn-outline-secondary" href="{{ route('registration.desk.index') }}">
                Back to registrations
            </a>
        </div>
    </div>

    @if(session('import_summary'))
        <div class="alert alert-info">
            Imported {{ session('import_summary.created') }} registration(s).
            Skipped {{ session('import_summary.skipped') }} row(s).
            @if(session('import_summary.report_url'))
                <a class="alert-link ms-2" href="{{ session('import_summary.report_url') }}" target="_blank" rel="noopener">
                    Download error log
                </a>
            @endif
        </div>
    @endif

    <div class="card mb-3">
        <div class="card-body">
            <h5 class="fw-semibold mb-2">Sample file</h5>
            <p class="text-muted mb-3">Download the sample CSV format before uploading.</p>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-outline-secondary" href="{{ route('registration.desk.import.sample') }}">
                    Download sample CSV
                </a>
                <a class="btn btn-outline-secondary" href="{{ route('registration.desk.import.sample.xlsx') }}">
                    Download Excel template (dependent)
                </a>
                <a class="btn btn-outline-secondary" href="{{ route('registration.desk.import.sample.simple.xlsx') }}">
                    Download Excel template (compatible)
                </a>
            </div>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <h5 class="fw-semibold mb-2">Upload CSV</h5>
            <form method="POST" action="{{ route('registration.desk.import') }}" enctype="multipart/form-data" class="row g-2 align-items-end">
                @csrf
                <div class="col-md-4">
                    <label class="form-label">Participation type *</label>
                    <select name="default_participation_type" class="form-select @error('default_participation_type') is-invalid @enderror" required>
                        <option value="">-- Select --</option>
                        @foreach($participationTypes as $type)
                            <option value="{{ $type->slug }}" {{ old('default_participation_type') === $type->slug ? 'selected' : '' }}>
                                {{ $type->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('default_participation_type')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label">Gate *</label>
                    <select name="default_gate_id" id="import-gate" class="form-select @error('default_gate_id') is-invalid @enderror" required>
                        <option value="">-- Select --</option>
                        @foreach($gates as $gate)
                            <option value="{{ $gate->id }}" {{ old('default_gate_id') == $gate->id ? 'selected' : '' }}>
                                {{ $gate->name }}
                            </option>
                        @endforeach
                    </select>
                    @error('default_gate_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label">Session *</label>
                    <select name="default_gate_session_id" id="import-session" class="form-select @error('default_gate_session_id') is-invalid @enderror" required>
                        <option value="">-- Select --</option>
                    </select>
                    @error('default_gate_session_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-12">
                    <label class="form-label">CSV file</label>
                    <div id="csv-dropzone" class="border rounded-3 p-4 text-center bg-light">
                        <div class="fw-semibold mb-1">Drag & drop your CSV here</div>
                        <div class="text-muted small mb-3">or click to browse</div>
                        <input id="import-file" class="form-control d-none @error('import_file') is-invalid @enderror" type="file" name="import_file" accept=".csv" required>
                        <button type="button" class="btn btn-outline-primary" id="browse-csv">Choose CSV</button>
                        <div id="csv-file-name" class="small text-muted mt-2">No file selected</div>
                    </div>
                    <div class="form-text mt-2">
                        Select participation type, gate, and session above. CSV accepts slugs. Use the Excel template for master dropdowns.
                    </div>
                    @error('import_file')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-3 ms-auto">
                    <button class="btn btn-primary w-100">Import</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card mb-3">
        <div class="card-body">
            <h5 class="fw-semibold mb-2">Upload Excel (Advanced)</h5>
            <p class="text-muted mb-3">Use the Excel template with dropdowns. No defaults are required.</p>
            <form method="POST" action="{{ route('registration.desk.import') }}" enctype="multipart/form-data" class="row g-2 align-items-end">
                @csrf
                <div class="col-12">
                    <label class="form-label">Excel file</label>
                    <div id="xlsx-dropzone" class="border rounded-3 p-4 text-center bg-light">
                        <div class="fw-semibold mb-1">Drag & drop your Excel here</div>
                        <div class="text-muted small mb-3">or click to browse</div>
                        <input id="import-xlsx-file" class="form-control d-none @error('import_file') is-invalid @enderror" type="file" name="import_file" accept=".xlsx" required>
                        <button type="button" class="btn btn-outline-primary" id="browse-xlsx">Choose Excel</button>
                        <div id="xlsx-file-name" class="small text-muted mt-2">No file selected</div>
                    </div>
                    @error('import_file')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-3 ms-auto">
                    <button class="btn btn-primary w-100">Import</button>
                </div>
            </form>
        </div>
    </div>
    @if(!empty($importLogs) && $importLogs->count())
        <div class="card">
            <div class="card-body">
                <h5 class="fw-semibold mb-3">Recent import logs</h5>
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>File</th>
                                <th>Created</th>
                                <th>Skipped</th>
                                <th>Error log</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($importLogs as $log)
                                <tr>
                                    <td>{{ $log->created_at?->format('d M Y H:i') ?? '—' }}</td>
                                    <td>{{ $log->original_file_name ?? '—' }}</td>
                                    <td>{{ $log->created_count ?? 0 }}</td>
                                    <td>{{ $log->skipped_count ?? 0 }}</td>
                                    <td>
                                        @if($log->error_report_url)
                                            <a href="{{ $log->error_report_url }}" target="_blank" rel="noopener">Download</a>
                                        @else
                                            —
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    @endif
@endsection

@push('scripts')
    <script>
        (function(){
            const dropzone = document.getElementById('csv-dropzone');
            const fileInput = document.getElementById('import-file');
            const browseBtn = document.getElementById('browse-csv');
            const fileName = document.getElementById('csv-file-name');
            const gateSelect = document.getElementById('import-gate');
            const sessionSelect = document.getElementById('import-session');
            const preselectedSessionId = @json(old('default_gate_session_id'));
            const xlsxInput = document.getElementById('import-xlsx-file');
            const xlsxBrowse = document.getElementById('browse-xlsx');
            const xlsxName = document.getElementById('xlsx-file-name');
            const xlsxDrop = document.getElementById('xlsx-dropzone');

            function updateFileName() {
                if (!fileInput || !fileName) return;
                fileName.textContent = fileInput.files?.length ? fileInput.files[0].name : 'No file selected';
            }

            if (browseBtn && fileInput) {
                browseBtn.addEventListener('click', function() {
                    fileInput.click();
                });
            }

            if (dropzone && fileInput) {
                dropzone.addEventListener('click', function(e) {
                    if (e.target === browseBtn) return;
                    fileInput.click();
                });
                dropzone.addEventListener('dragover', function(e) {
                    e.preventDefault();
                    dropzone.classList.add('border-primary');
                });
                dropzone.addEventListener('dragleave', function() {
                    dropzone.classList.remove('border-primary');
                });
                dropzone.addEventListener('drop', function(e) {
                    e.preventDefault();
                    dropzone.classList.remove('border-primary');
                    if (e.dataTransfer?.files?.length) {
                        fileInput.files = e.dataTransfer.files;
                        updateFileName();
                    }
                });
            }

            if (fileInput) {
                fileInput.addEventListener('change', updateFileName);
                updateFileName();
            }

            function updateXlsxName() {
                if (!xlsxInput || !xlsxName) return;
                xlsxName.textContent = xlsxInput.files?.length ? xlsxInput.files[0].name : 'No file selected';
            }

            if (xlsxBrowse && xlsxInput) {
                xlsxBrowse.addEventListener('click', function() {
                    xlsxInput.click();
                });
            }

            if (xlsxDrop && xlsxInput) {
                xlsxDrop.addEventListener('click', function(e) {
                    if (e.target === xlsxBrowse) return;
                    xlsxInput.click();
                });
                xlsxDrop.addEventListener('dragover', function(e) {
                    e.preventDefault();
                    xlsxDrop.classList.add('border-primary');
                });
                xlsxDrop.addEventListener('dragleave', function() {
                    xlsxDrop.classList.remove('border-primary');
                });
                xlsxDrop.addEventListener('drop', function(e) {
                    e.preventDefault();
                    xlsxDrop.classList.remove('border-primary');
                    if (e.dataTransfer?.files?.length) {
                        xlsxInput.files = e.dataTransfer.files;
                        updateXlsxName();
                    }
                });
            }

            if (xlsxInput) {
                xlsxInput.addEventListener('change', updateXlsxName);
                updateXlsxName();
            }

            function loadSessions(gateId) {
                if (!sessionSelect) return;
                if (!gateId) {
                    sessionSelect.innerHTML = '<option value="">-- Select --</option>';
                    return;
                }
                fetch('{{ route("registration.desk.gate.sessions") }}?gate_id=' + gateId)
                    .then(response => response.json())
                    .then(data => {
                        sessionSelect.innerHTML = '<option value="">-- Select --</option>';
                        data.forEach(session => {
                            const option = document.createElement('option');
                            option.value = session.id;
                            option.textContent = session.name;
                            if (preselectedSessionId && String(session.id) === String(preselectedSessionId)) {
                                option.selected = true;
                            }
                            sessionSelect.appendChild(option);
                        });
                    })
                    .catch(() => {
                        sessionSelect.innerHTML = '<option value="">-- Select --</option>';
                    });
            }

            if (gateSelect) {
                gateSelect.addEventListener('change', function() {
                    loadSessions(this.value);
                });
                if (gateSelect.value) {
                    loadSessions(gateSelect.value);
                }
            }
        })();
    </script>
@endpush
