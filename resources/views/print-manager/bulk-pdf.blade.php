<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bulk ID Cards</title>
    <style>
        @page {
            margin: {{ ($useCategoryTemplateImage ?? false) ? 0 : $template->marginTop() }}mm
                    {{ ($useCategoryTemplateImage ?? false) ? 0 : $template->marginRight() }}mm
                    {{ ($useCategoryTemplateImage ?? false) ? 0 : $template->marginBottom() }}mm
                    {{ ($useCategoryTemplateImage ?? false) ? 0 : $template->marginLeft() }}mm;
        }
        * {
            -webkit-font-smoothing: none;
            font-smooth: never;
        }
        /* body { margin: 0; font-family: "Liberation Sans", Arial, sans-serif; font-size: 12px; color: #111; } */
         body { margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #111; }
        .grid { width: 100%; border-collapse: collapse; }
        .cell { width: 50%; padding: 8px; vertical-align: top; }
        .card { border: 1px solid #ddd; padding: 12px; position: relative; overflow: hidden; }
        .card.full-page { border: 0; padding: 0; }
        .card-wrapper { position: relative; overflow: hidden; page-break-inside: avoid; }
        .card-wrapper.full-page { width: 100%; height: 100%; min-height: 100%; }
        .card-template { position: absolute; top: 0; right: 0; bottom: 0; left: 0; width: 100%; height: 100%; z-index: 0; object-fit: cover; }
        .card-content { position: relative; z-index: 1; padding-top: 6px; box-sizing: border-box; page-break-inside: avoid; }
        .card-content.with-margins { padding: calc({{ $template->marginTop() }}mm + 3mm) {{ $template->marginRight() }}mm {{ $template->marginBottom() }}mm {{ $template->marginLeft() }}mm; box-sizing: border-box; }
        .page-break { page-break-after: always; }
        .card.one-per-page { height: 100%; box-sizing: border-box; }
        .header-table { width: 100%; border-collapse: collapse; page-break-inside: avoid; }
        .header-table tr,
        .header-table td { page-break-inside: avoid; }
        .details-cell { width: auto; text-align: left;font-family: Arial, Helvetica, sans-serif; vertical-align: top; padding: 0 8px 0 10px; }
        .details-cell .name { font-size: 20px; font-family: Arial, Helvetica, sans-serif;font-weight: 700; margin: 10px 0 6px; }
        .details-cell .details { font-size: 20px;  }
        .title h3 { margin: 0; font-size: 14px; }
        .title small { color: #666; }
        .qr-cell { text-align: right; padding: 1px; width: 120px; vertical-align: top; }
        .qr-cell img { width: 120px; height: 120px; margin-top: 6px; margin-bottom: 5px; padding-right: 8px}
        .meta { margin-top: 2px; }
        .meta h2 { margin: 0 0 2px 0; font-size: 10px; }
        .meta p { margin: 2px 0; }
    </style>
    @if($useCategoryTemplateImage ?? false)
        <style>
            * {
                -webkit-font-smoothing: none;
                font-smooth: never;
            }
            html, body { height: 100%; }
            /* body { margin: 0; font-family: "Liberation Sans", Arial, sans-serif; font-size: 12px; color: #111; } */
             body { margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #111; }
             .grid { width: 100%; border-collapse: collapse; }
            .cell { width: 50%; padding: 8px; vertical-align: top; }
            .card { border: 1px solid #ddd; padding: 12px; position: relative; overflow: hidden; }
            .card.full-page { border: 0; padding: 0; }
            .card-wrapper { position: relative; overflow: hidden; page-break-inside: avoid; }
            .card-wrapper.full-page { width: 100%; height: 100vh; }
            .card-wrapper.full-page.page-break { page-break-after: always; }
            .card-template { position: absolute; top: 0; right: 0; bottom: 0; left: 0; width: 100%; height: 100%; z-index: 0; object-fit: cover; }
            .card-content { position: relative; z-index: 1; padding-top: 6px; box-sizing: border-box; page-break-inside: avoid; }
            .card-content.with-margins { padding: calc({{ $template->marginTop() }}mm + 3mm) {{ $template->marginRight() }}mm {{ $template->marginBottom() }}mm {{ $template->marginLeft() }}mm; box-sizing: border-box; }
            .page-break { page-break-after: always; }
            .card.one-per-page { height: 100%; box-sizing: border-box; }
            .header-table { width: 100%; border-collapse: collapse; page-break-inside: avoid; }
            .header-table tr,
            .header-table td { page-break-inside: avoid; }
            .details-cell { width: auto; font-family: Arial, Helvetica, sans-serif; text-align: left; padding-left: 10px; vertical-align: top; padding-right: 8px; font-size: 13px; font-weight: 900; }
            .details-cell .name { font-size: 18px; font-family: Arial, Helvetica, sans-serif; font-weight: 900; margin: 0 0 8px;color: #111; }
            .details-cell .designation { font-size: 12px; font-family: Arial, Helvetica, sans-serif; font-weight: 400; margin: 0 0 8px;color: #111; }
            .details-cell .id_no { font-size: 12px; font-family: Arial, Helvetica, sans-serif; font-weight: 400; margin: 10px 0 8px;color: #111; }
            .title h3 { margin: 0px ; font-size: 14px;color: #111; }
            .title h2 { margin: 0; padding-bottom: 0px; font-size: 13px;color: #111; }
            .title h5 { margin: 4px 0 0; font-size: 8px;color: #111; }
            .title small { color: #666; }
            .qr-cell { text-align: right; padding: 1px; width: 120px; vertical-align: top; padding-right: 8px}
            .qr-cell img { width: 120px; height: 120px; }
            .meta { margin-top: 2px; }
            .meta h2 { margin: 0 0 2px 0; font-size: 10px; }
            .meta p { margin: 2px 0; }
            </style>
    @endif
</head>
<body>
    @php
        $cards = $cards->sortBy(function ($card) {
            return $card['registration']->id ?? 0;
        })->values();
    @endphp
    @if($template->page_size === 'custom')
        @foreach($cards as $card)
            @if(!$loop->first)
                {{-- <div class="page-break"></div> --}}
            @endif
            <div class="card-wrapper full-page{{ $loop->last ? '' : ' page-break' }}">
                @php
                    $participationValue = $card['registration']->participation_type ?? null;
                    $templateImagePath = null;
                    if ($participationValue) {
                        $extension = $templateImageExtension ?? 'png';
                        $candidates = [$participationValue];
                        $slugCandidate = \Illuminate\Support\Str::slug($participationValue);
                        if ($slugCandidate && $slugCandidate !== $participationValue) {
                            $candidates[] = $slugCandidate;
                        }
                        foreach ($candidates as $candidate) {
                            $candidatePath = public_path('template/' . $candidate . '.' . $extension);
                            if (file_exists($candidatePath)) {
                                $templateImagePath = $candidatePath;
                                break;
                            }
                        }
                    }
                    if (!$templateImagePath) {
                        $fallbackExtension = $templateImageExtension ?? 'png';
                        $fallbackPath = public_path('template/default.' . $fallbackExtension);
                        if (file_exists($fallbackPath)) {
                            $templateImagePath = $fallbackPath;
                        }
                    }
                    $templateImageBase64 = $templateImagePath ? base64_encode(file_get_contents($templateImagePath)) : null;
                    $templateImageMime = $templateImagePath
                        ? ('image/' . (pathinfo($templateImagePath, PATHINFO_EXTENSION) ?: 'png'))
                        : 'image/png';
                @endphp
                @if(($useCategoryTemplateImage ?? false) && $templateImageBase64)
                    {{-- <img class="card-template" src="data:{{ $templateImageMime }};base64,{{ $templateImageBase64 }}" alt=""> --}}
                @endif
                <div class="card-content{{ ($useCategoryTemplateImage ?? false) ? ' with-margins' : '' }}">
                    <table class="header-table">
                        <tr>
                            <td class="details-cell">
                                @php
                                    $designationValue = $card['registration']->designation ?? null;
                                    $organizationValue = $card['registration']->organization ?? null;
                                    $designationNormalized = $designationValue ? \Illuminate\Support\Str::lower(trim($designationValue)) : null;
                                    $organizationNormalized = $organizationValue ? \Illuminate\Support\Str::lower(trim($organizationValue)) : null;
                                    $designationLength = $designationValue ? \Illuminate\Support\Str::length($designationValue) : 0;
                                    $showDesignation = $designationValue
                                        && $designationLength <= 100
                                        && (!$organizationValue || $designationNormalized !== $organizationNormalized);
                                @endphp
                                <div class="name">{{ \Illuminate\Support\Str::ucfirst($card['registration']->full_name) }}</div>
                                @if($showDesignation)
                                    <div class="designation">{{ \Illuminate\Support\Str::ucfirst($designationValue) }}</div>
                                @endif
                                <div class="">{{ \Illuminate\Support\Str::ucfirst($organizationValue ?? '—') }}</div>
                                @php
                                    $gateName = $card['gate_name'] ?? ($card['registration']->gate?->name ?? null);
                                    $sessionName = $card['session_name'] ?? ($card['registration']->gateSession?->name ?? null);
                                    $sessionTime = $card['session_time'] ?? null;
                                @endphp
                                <div style="margin-top: 4px">{{ $gateName ?? '—' }}</div>
                                <div>
                                    {{ $sessionName ?? '—' }}
                                </div>
                                <div>
                                     @if($sessionTime)
                                        {{ $sessionTime }}
                                    @endif
                                </div>
                                
                                
                            </td>
                            <td class="qr-cell">
                                <img src="data:image/png;base64,{{ $card['qr_base64'] }}" alt="QR">
                                <div style="text-align: center">{{ $card['registration']->registration_code }}</div>
                                <div style="text-align: center">{{ \Illuminate\Support\Str::ucfirst($card['participation'] ?? '—') }}</div>
                                <div style="text-align: center" class="id_no">ID No : {{ $card['registration']->id }}</div>
                            </td>
                        </tr>
                    </table>
                    {{-- <div class="meta"> --}}
                        {{-- <h2></h2> --}}
                        {{-- <p><strong>Code:</strong> {{ $card['registration']->registration_code }}</p>
                        <p><strong>Mobile:</strong> {{ $card['registration']->mobile }}</p> --}}
                        
                        {{-- <p><strong>Participation:</strong> {{ $card['participation'] ?? '—' }}</p> --}}
                    {{-- </div> --}}
                </div>
            </div>
            {{-- <div class="page-break"></div> --}}
        @endforeach
    @else
        @php
            $rows = $cards->chunk(2);
        @endphp
        <table class="grid">
            @foreach($rows as $row)
                <tr>
                    @foreach($row as $card)
                        <td class="cell">
                            <div class="card">
                                @php
                                    $participationValue = $card['registration']->participation_type ?? null;
                                    $templateImagePath = null;
                                    if ($participationValue) {
                                        $extension = $templateImageExtension ?? 'png';
                                        $candidates = [$participationValue];
                                        $slugCandidate = \Illuminate\Support\Str::slug($participationValue);
                                        if ($slugCandidate && $slugCandidate !== $participationValue) {
                                            $candidates[] = $slugCandidate;
                                        }
                                        foreach ($candidates as $candidate) {
                                            $candidatePath = public_path('template/' . $candidate . '.' . $extension);
                                            if (file_exists($candidatePath)) {
                                                $templateImagePath = $candidatePath;
                                                break;
                                            }
                                        }
                                    }
                                    if (!$templateImagePath) {
                                        $fallbackExtension = $templateImageExtension ?? 'png';
                                        $fallbackPath = public_path('template/default.' . $fallbackExtension);
                                        if (file_exists($fallbackPath)) {
                                            $templateImagePath = $fallbackPath;
                                        }
                                    }
                                    $templateImageBase64 = $templateImagePath ? base64_encode(file_get_contents($templateImagePath)) : null;
                                    $templateImageMime = $templateImagePath
                                        ? ('image/' . (pathinfo($templateImagePath, PATHINFO_EXTENSION) ?: 'png'))
                                        : 'image/png';
                                @endphp
                                @if(($useCategoryTemplateImage ?? false) && $templateImageBase64)
                                    <img class="card-template" src="data:{{ $templateImageMime }};base64,{{ $templateImageBase64 }}" alt="">
                                @endif
                                <div class="card-content{{ ($useCategoryTemplateImage ?? false) ? ' with-margins' : '' }}">
                                    <table class="header-table">
                                        <tr>
                                            <td class="details-cell">
                                                <div class="name">{{ $card['registration']->full_name }}</div>
                                                <div>{{ \Illuminate\Support\Str::ucfirst($card['participation'] ?? '—') }}</div>
                                                <div><strong>Code:</strong> {{ $card['registration']->registration_code }}</div>
                                                <div><strong>Mobile:</strong> {{ $card['registration']->mobile }}</div>
                                                <div><strong>Organization:</strong> {{ $card['registration']->organization ?? '—' }}</div>
                                                @php
                                                    $gateName = $card['gate_name'] ?? ($card['registration']->gate?->name ?? null);
                                                    $sessionName = $card['session_name'] ?? ($card['registration']->gateSession?->name ?? null);
                                                    $sessionTime = $card['session_time'] ?? null;
                                                @endphp
                                                <div><strong>Venue:</strong> {{ $gateName ?? '—' }}</div>
                                                <div>
                                                    <strong>Session:</strong> {{ $sessionName ?? '—' }}
                                                    @if($sessionTime)
                                                        ({{ $sessionTime }})
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="qr-cell">
                                                <img src="data:image/png;base64,{{ $card['qr_base64'] }}" alt="QR">
                                            </td>
                                        </tr>
                                    </table>
                                </div>
                            </div>
                        </td>
                    @endforeach
                    @if($row->count() < 2)
                        <td class="cell"></td>
                    @endif
                </tr>
            @endforeach
        </table>
    @endif
</body>
</html>
