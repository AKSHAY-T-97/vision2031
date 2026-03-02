@extends('layouts.app')

@section('title', 'Invitation console')

@php
    $participationTypes = $participationTypes ?? collect();
    if ($participationTypes->isEmpty()) {
        $participationTypes = collect([
            (object) ['slug' => 'delegate', 'name' => 'Delegate'],
            (object) ['slug' => 'speaker', 'name' => 'Speaker'],
            (object) ['slug' => 'official', 'name' => 'Official'],
            (object) ['slug' => 'partner', 'name' => 'Partner'],
            (object) ['slug' => 'sponsor', 'name' => 'Sponsor'],
        ]);
    }
@endphp

@section('content')
    <div class="row g-4 py-3">
        @if(session('import_summary'))
            <div class="col-12">
                <div class="alert alert-info mb-0">
                    Imported {{ session('import_summary.created') }} invitation(s).
                    Skipped {{ session('import_summary.skipped') }} row(s).
                    @if(session('import_summary.report_url'))
                        <a class="alert-link ms-2" href="{{ session('import_summary.report_url') }}" target="_blank" rel="noopener">
                            Download error report
                        </a>
                    @endif
                </div>
            </div>
        @endif

        <div class="col-lg-5">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-semibold mb-0">Draft a new invitation</h5>
                        <a href="{{ route('invitation-keys.index') }}" class="btn btn-sm btn-outline-primary">
                            Invitation Keys
                        </a>
                    </div>
                    <form id="invitation-form" method="POST" action="{{ route('invitations.store') }}" class="needs-validation" novalidate>
                        @csrf
                        <div class="mb-3">
                            <label class="form-label">Invitee name</label>
                            <input type="text" name="invitee_name" value="{{ old('invitee_name') }}"
                                pattern="[A-Za-z0-9 .'&\-(),\/]+" title="Only English letters, numbers and basic punctuation allowed"
                                class="form-control @error('invitee_name') is-invalid @enderror" required>
                            @error('invitee_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        
                            <div class="mb-3">
                                <label class="form-label">Category</label>
                                <select name="category_id" class="form-select @error('category_id') is-invalid @enderror">
                                    <option value="">— Select category (optional) —</option>
                                    @foreach($categories as $category)
                                        <option value="{{ $category->id }}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                                            {{ $category->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('category_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label class="form-label">Participation Type</label>
                                <select name="participation_type" class="form-select @error('participation_type') is-invalid @enderror" required>
                                    <option value="">— Select participation type —</option>
                                    @foreach($participationTypes as $type)
                                        <option value="{{ $type->slug }}" {{ old('participation_type') == $type->slug ? 'selected' : '' }}>
                                            {{ $type->name }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('participation_type')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                        <div class="mb-3">
                            <label class="form-label">Mobile number</label>
                            <input type="text" name="mobile" value="{{ old('mobile') }}"
                                pattern="[0-9+\-\s]{4,20}" title="Mobile must contain only digits, spaces, + or - and be 4-20 characters long."
                                class="form-control @error('mobile') is-invalid @enderror" required>
                            @error('mobile')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Email (optional)</label>
                            <input type="email" name="email" value="{{ old('email') }}"
                                class="form-control @error('email') is-invalid @enderror">
                            @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Personal note</label>
                            <textarea name="message" pattern="[A-Za-z0-9 .'&\-(),\/\n\r]*" title="Only English letters, numbers and basic punctuation allowed" class="form-control @error('message') is-invalid @enderror" rows="3"
                                placeholder="Share context for the invite...">{{ old('message') }}</textarea>
                            @error('message')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <button class="btn btn-primary w-100">Generate invite link</button>
                    </form>
                </div>
            </div>

            <div class="card mt-4">
                <div class="card-body">
                    <h6 class="fw-semibold mb-3">Import invitations (Excel)</h6>
                    <form method="POST" action="{{ route('invitations.import') }}" enctype="multipart/form-data">
                        @csrf
                        <div class="mb-3">
                            <input class="form-control @error('import_file') is-invalid @enderror" type="file" name="import_file" accept=".xlsx,.xls,.csv" required>
                            @error('import_file')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="d-flex gap-2">
                            <button class="btn btn-primary">Import Excel</button>
                            <a class="btn btn-outline-secondary" href="{{ route('invitations.import.sample') }}">
                                Download sample
                            </a>
                        </div>
                    </form>
                    <small class="text-muted d-block mt-2">Headers: invitee_name, mobile, email, category_id, participation_type, message.</small>
                    @if(!empty($importReports))
                        <div class="mt-3">
                            <div class="fw-semibold small text-muted">Previous error reports</div>
                            <ul class="list-unstyled mb-0">
                                @foreach($importReports as $report)
                                    <li class="small">
                                        <a href="{{ $report['url'] }}" target="_blank" rel="noopener">{{ $report['name'] }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h5 class="fw-semibold mb-0">Your invitations</h5>
                            <small class="text-muted">Share the unique link per invitee</small>
                        </div>
                        <div>
                            <a href="{{ route('invitations.history') }}" class="btn btn-sm btn-outline-primary">View all</a>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr>
                                    <th>Invitee</th>
                                    <th>Mobile</th>
                                    <th>Status</th>
                                    {{-- <th>Link</th> --}}
                                    <th>Manual</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($invitations as $invitation)
                                    <tr>
                                        <td>
                                            <strong>{{ $invitation->invitee_name }}</strong><br>
                                            <small class="text-muted">{{ $invitation->email ?? '—' }}</small>
                                        </td>
                                        <td>{{ $invitation->mobile }}</td>
                                        <td>
                                            <span class="badge text-bg-{{ $invitation->status === 'registered' ? 'success' : 'secondary' }}">
                                                {{ ucfirst($invitation->status) }}
                                            </span>
                                        </td>
                                        {{-- <td>
                                            <small class="text-break">
                                                {{ route('registration.create', $invitation->token) }}
                                            </small>
                                        </td> --}}
                                        <td>
                                            @if($invitation->status === 'registered')
                                                <span class="text-muted small">Registered</span>
                                            @else
                                                <a class="btn btn-sm btn-outline-primary" href="{{ route('invitations.manual.create', $invitation) }}">Manual register</a>
                                            @endif
                                        </td>
                                        <td>
                                            <button type="button" class="btn btn-sm btn-outline-secondary js-copy-link" data-link="{{ route('registration.create', $invitation->token) }}">
                                                Copy link
                                            </button>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="text-center text-muted py-4">No invitations yet.</td>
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
    <script>
        (function(){
            const form = document.getElementById('invitation-form');
            if (!form) return;

            const englishRe = /^[A-Za-z0-9\s\.\-\'\,\&\(\)\/]*$/;
            const mobileRe = /^[0-9+\-\s]{4,20}$/;

            form.addEventListener('submit', function(e){
                // invitee_name and message must be english-only
                const name = form.elements['invitee_name'];
                const message = form.elements['message'];
                const mobile = form.elements['mobile'];

                if (name && name.value && !englishRe.test(name.value)) {
                    e.preventDefault(); name.focus();
                    name.setCustomValidity('Only English letters, numbers and basic punctuation are allowed.');
                    name.reportValidity();
                    return false;
                }
                if (message && message.value && !englishRe.test(message.value)) {
                    e.preventDefault(); message.focus();
                    message.setCustomValidity('Only English letters, numbers and basic punctuation are allowed.');
                    message.reportValidity();
                    return false;
                }
                if (mobile && mobile.value && !mobileRe.test(mobile.value)) {
                    e.preventDefault(); mobile.focus();
                    mobile.setCustomValidity('Mobile must contain only digits, spaces, + or - and be 4-20 characters long.');
                    mobile.reportValidity();
                    return false;
                }
            });
        })();
    </script>
    <script>
        (function(){
            document.addEventListener('click', function(e){
                const btn = e.target.closest('.js-copy-link');
                if (!btn) return;
                const link = btn.getAttribute('data-link');
                if (!link) return;
                const onSuccess = function() {
                    btn.textContent = 'Copied';
                    setTimeout(function(){ btn.textContent = 'Copy link'; }, 1200);
                };
                if (navigator.clipboard && navigator.clipboard.writeText) {
                    navigator.clipboard.writeText(link).then(onSuccess);
                    return;
                }
                const temp = document.createElement('input');
                temp.value = link;
                document.body.appendChild(temp);
                temp.select();
                document.execCommand('copy');
                document.body.removeChild(temp);
                onSuccess();
            });
        })();
    </script>
@endpush
