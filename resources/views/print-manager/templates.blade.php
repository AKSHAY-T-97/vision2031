@extends('layouts.app')

@section('title', 'Print Templates')

@section('content')
    <div class="d-flex flex-wrap gap-3 align-items-center mb-4">
        <div>
            <h3 class="fw-bold mb-1">Print Templates</h3>
            <p class="text-muted mb-0">Manage page size, orientation, and margins for ID card PDFs.</p>
        </div>
        <div class="ms-auto">
            @php
                $backUrl = auth()->user()?->isType('report')
                    ? route('reports.index')
                    : route('print-manager.index');
            @endphp
            <a href="{{ $backUrl }}" class="btn btn-outline-secondary">
                Back
            </a>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="card mb-4">
        <div class="card-body">
            <h5 class="fw-semibold">Create template</h5>
            <hr>
            <form method="POST" action="{{ route('print-manager.templates.store') }}" class="row g-3">
                @csrf
                <div class="col-md-4">
                    <label class="form-label">Template name</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Page size</label>
                    <select name="page_size" class="form-select" required>
                        @foreach($pageSizes as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Orientation</label>
                    <select name="orientation" class="form-select" required>
                        @foreach($orientations as $value => $label)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Width (mm)</label>
                    <input type="number" step="0.01" name="width_mm" class="form-control" placeholder="Custom only">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Height (mm)</label>
                    <input type="number" step="0.01" name="height_mm" class="form-control" placeholder="Custom only">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Top margin (mm)</label>
                    <input type="number" step="0.01" name="margin_top_mm" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Right margin (mm)</label>
                    <input type="number" step="0.01" name="margin_right_mm" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Bottom margin (mm)</label>
                    <input type="number" step="0.01" name="margin_bottom_mm" class="form-control">
                </div>
                <div class="col-md-2">
                    <label class="form-label">Left margin (mm)</label>
                    <input type="number" step="0.01" name="margin_left_mm" class="form-control">
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="is_default" value="1" id="is_default">
                        <label class="form-check-label" for="is_default">Set as default</label>
                    </div>
                </div>
                <div class="col-12 text-end">
                    <button class="btn btn-primary">Save template</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <h5 class="fw-semibold">Existing templates</h5>
            <hr>
            <div class="table-responsive">
                <table class="table table-striped align-middle">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Page size</th>
                            <th>Orientation</th>
                            <th>Custom size (mm)</th>
                            <th>Margins (mm)</th>
                            <th>Default</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($templates as $template)
                            <tr>
                                <td>{{ $template->name }}</td>
                                <td>{{ $pageSizes[$template->page_size] ?? $template->page_size }}</td>
                                <td>{{ $orientations[$template->orientation] ?? $template->orientation }}</td>
                                <td>
                                    @if($template->page_size === 'custom')
                                        {{ $template->width_mm }} x {{ $template->height_mm }}
                                    @else
                                        —
                                    @endif
                                </td>
                                <td>
                                    {{ $template->margin_top_mm ?? 10 }},
                                    {{ $template->margin_right_mm ?? 10 }},
                                    {{ $template->margin_bottom_mm ?? 10 }},
                                    {{ $template->margin_left_mm ?? 10 }}
                                </td>
                                <td>
                                    @if($template->is_default)
                                        <span class="badge text-bg-success">Default</span>
                                    @else
                                        <span class="badge text-bg-secondary">No</span>
                                    @endif
                                </td>
                                <td style="min-width:300px;">
                                    <form method="POST" action="{{ route('print-manager.templates.update', $template) }}" class="row g-2">
                                        @csrf
                                        @method('PUT')
                                        <div class="col-12">
                                            <input type="text" name="name" class="form-control form-control-sm" value="{{ $template->name }}" required>
                                        </div>
                                        <div class="col-6">
                                            <select name="page_size" class="form-select form-select-sm" required>
                                                @foreach($pageSizes as $value => $label)
                                                    <option value="{{ $value }}" {{ $template->page_size === $value ? 'selected' : '' }}>
                                                        {{ $label }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-6">
                                            <select name="orientation" class="form-select form-select-sm" required>
                                                @foreach($orientations as $value => $label)
                                                    <option value="{{ $value }}" {{ $template->orientation === $value ? 'selected' : '' }}>
                                                        {{ $label }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-6">
                                            <input type="number" step="0.01" name="width_mm" class="form-control form-control-sm"
                                                value="{{ $template->width_mm }}" placeholder="Width">
                                        </div>
                                        <div class="col-6">
                                            <input type="number" step="0.01" name="height_mm" class="form-control form-control-sm"
                                                value="{{ $template->height_mm }}" placeholder="Height">
                                        </div>
                                        <div class="col-3">
                                            <input type="number" step="0.01" name="margin_top_mm" class="form-control form-control-sm"
                                                value="{{ $template->margin_top_mm }}" placeholder="Top">
                                        </div>
                                        <div class="col-3">
                                            <input type="number" step="0.01" name="margin_right_mm" class="form-control form-control-sm"
                                                value="{{ $template->margin_right_mm }}" placeholder="Right">
                                        </div>
                                        <div class="col-3">
                                            <input type="number" step="0.01" name="margin_bottom_mm" class="form-control form-control-sm"
                                                value="{{ $template->margin_bottom_mm }}" placeholder="Bottom">
                                        </div>
                                        <div class="col-3">
                                            <input type="number" step="0.01" name="margin_left_mm" class="form-control form-control-sm"
                                                value="{{ $template->margin_left_mm }}" placeholder="Left">
                                        </div>
                                        <div class="col-12 d-flex align-items-center justify-content-between">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" name="is_default" value="1" id="default-{{ $template->id }}"
                                                    {{ $template->is_default ? 'checked' : '' }}>
                                                <label class="form-check-label" for="default-{{ $template->id }}">Default</label>
                                            </div>
                                            <button class="btn btn-sm btn-outline-primary">Update</button>
                                        </div>
                                    </form>
                                    @if(!$template->is_default)
                                        <form method="POST" action="{{ route('print-manager.templates.default', $template) }}" class="mt-2">
                                            @csrf
                                            @method('PUT')
                                            <button class="btn btn-sm btn-outline-success">Make Default</button>
                                        </form>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
@endsection
