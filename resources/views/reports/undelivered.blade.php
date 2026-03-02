@extends('layouts.app')

@section('title', 'Undelivered Numbers')

@section('content')
    <div class="d-flex flex-wrap gap-3 align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">Undelivered Numbers</h3>
            <p class="text-muted mb-0">Upload a CSV of mobile/WhatsApp numbers to export matching registrations.</p>
        </div>
        <div class="ms-auto">
            <a href="{{ route('reports.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i> Back to reports
            </a>
        </div>
    </div>

    @if(session('undelivered_stats'))
        @php($stats = session('undelivered_stats'))
        <div class="alert alert-success">
            <div class="fw-semibold mb-1">Report generated.</div>
            <div class="small text-muted">
                Total: {{ $stats['total_numbers'] ?? 0 }},
                Unique: {{ $stats['unique_numbers'] ?? 0 }},
                Matched: {{ $stats['matched'] ?? 0 }},
                Duplicates: {{ $stats['duplicates'] ?? 0 }},
                Not found: {{ $stats['not_found'] ?? 0 }}
            </div>
            <div class="mt-2">
                @if(session('undelivered_report_url'))
                    <a class="btn btn-primary btn-sm" href="{{ session('undelivered_report_url') }}" target="_blank" rel="noopener">
                        <i class="bi bi-download me-1"></i> Download CSV
                    </a>
                @endif
                @if(session('undelivered_duplicate_url'))
                    <a class="btn btn-outline-danger btn-sm" href="{{ session('undelivered_duplicate_url') }}" target="_blank" rel="noopener">
                        <i class="bi bi-exclamation-triangle me-1"></i> Duplicate Log
                    </a>
                @endif
            </div>
        </div>
    @endif

    <div class="card">
        <div class="card-body">
            <h5 class="fw-semibold">Upload CSV</h5>
            <p class="text-muted small mb-3">CSV should contain mobile numbers in any column. Non-numeric characters are ignored.</p>

            <form method="POST" action="{{ route('reports.undelivered.store') }}" enctype="multipart/form-data" class="row g-3">
                @csrf
                <div class="col-md-6">
                    <label class="form-label">Numbers CSV *</label>
                    <input type="file" name="numbers_csv" accept=".csv,text/csv" class="form-control @error('numbers_csv') is-invalid @enderror" required>
                    @error('numbers_csv')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <button class="btn btn-primary">Process CSV</button>
                </div>
            </form>
        </div>
    </div>
@endsection
