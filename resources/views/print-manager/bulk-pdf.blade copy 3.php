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
        body { margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #111; }
        .grid { width: 100%; border-collapse: collapse; }
        .cell { width: 50%; padding: 8px; vertical-align: top; }
        .card { border: 1px solid #ddd; padding: 12px; position: relative; overflow: hidden; }
        .card.full-page { border: 0; padding: 0; }
        .card-wrapper { position: relative; overflow: hidden; }
        .card-wrapper.full-page { width: 100%; height: 100%; min-height: 100%; }
        .card-template { position: absolute; top: 0; right: 0; bottom: 0; left: 0; width: 100%; height: 100%; z-index: 0; object-fit: cover; }
        .card-content { position: relative; z-index: 1; }
        .card-content.with-margins { padding: {{ $template->marginTop() }}mm {{ $template->marginRight() }}mm {{ $template->marginBottom() }}mm {{ $template->marginLeft() }}mm; box-sizing: border-box; }
        .page-break { page-break-after: always; }
        .card.one-per-page { height: 100%; box-sizing: border-box; }
        .header { display: table; width: 100%; }
        .title { display: table-cell; vertical-align: top; }
        .title h3 { margin: 0; font-size: 14px; }
        .title small { color: #666; }
        .qr { display: table-cell; vertical-align: top; text-align: right; padding: 1px; }
        .qr img { width: 80px; height: 80px; margin-top: 10px; }
        .meta { margin-top: 2px; }
        .meta h2 { margin: 0 0 2px 0; font-size: 10px; }
        .meta p { margin: 2px 0; }
    </style>
    @if($useCategoryTemplateImage ?? false)
        <style>
            html, body { height: 100%; }
            body { margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #111; }
            .grid { width: 100%; border-collapse: collapse; }
            .cell { width: 50%; padding: 8px; vertical-align: top; }
            .card { border: 1px solid #ddd; padding: 12px; position: relative; overflow: hidden; }
            .card.full-page { border: 0; padding: 0; }
            .card-wrapper { position: relative; overflow: hidden; }
            .card-wrapper.full-page { width: 100%; height: 100vh; }
            .card-wrapper.full-page.page-break { page-break-after: always; }
            .card-template { position: absolute; top: 0; right: 0; bottom: 0; left: 0; width: 100%; height: 100%; z-index: 0; object-fit: cover; }
            .card-content { position: relative; z-index: 1; }
            .card-content.with-margins { padding: {{ $template->marginTop() }}mm {{ $template->marginRight() }}mm {{ $template->marginBottom() }}mm {{ $template->marginLeft() }}mm; box-sizing: border-box; }
            .page-break { page-break-after: always; }
            .card.one-per-page { height: 100%; box-sizing: border-box; }
            .header { display: table; width: 100%; }
            .title { display: table-cell; vertical-align: top; padding-left: 10px;margin-top: 10px}
            .title h3 { margin: 0px ; font-size: 14px; }
            .title h2 { margin: 0; padding-bottom: 0px; font-size: 13px; }
            .title h5 { margin: 0; font-size: 8px; }
            .title small { color: #666; }
            .qr { display: table-cell; vertical-align: top; text-align: right; padding: 1px; }
            .qr img { width: 100px; height: 100px; margin-top: 0px; }
            .meta { margin-top: 2px; }
            .meta h2 { margin: 0 0 2px 0; font-size: 10px; }
            .meta p { margin: 2px 0; }
            .header { display: flex; flex-direction: column; align-items: center; }
            .qr { order: 1; text-align: center; display: block; }
            .title { order: 2; display: block; padding-left: 0; text-align: center; }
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
                    <img class="card-template" src="data:{{ $templateImageMime }};base64,{{ $templateImageBase64 }}" alt="">
                @endif
                <div class="card-content{{ ($useCategoryTemplateImage ?? false) ? ' with-margins' : '' }}">
                    <div class="header">

                        <div class="qr">
                            <img src="data:image/png;base64,{{ $card['qr_base64'] }}" alt="QR">
                        </div>

                        <div class="title">
                            {{-- <h3>{{ $eventName }}</h3> --}}
                            {{-- <small>Attendee ID</small> --}}
                            <h2>{{ \Illuminate\Support\Str::ucfirst($card['registration']->full_name) }}</h2>
                            <h5>{{ \Illuminate\Support\Str::ucfirst($card['registration']->designation ?? '—') }} <br>
                            {{ \Illuminate\Support\Str::ucfirst($card['registration']->organization ?? '—') }} <br>
                            {{-- {{ \Illuminate\Support\Str::ucfirst($card['registration']->organization_type ?? '—') }} -  {{ $card['participation'] ?? '—' }} --}}
                            {{ $card['registration']->registration_code }}
                            <br>
                            SL_NO : {{ $card['registration']->id }}
                        </h5>
                            {{-- <h1> {{ $card['participation'] ?? '—' }}</h1> --}}
                        </div>
                        
                    </div>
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
                                    <div class="header">
                                        <div class="title">
                                            {{-- <h3>{{ $eventName }}</h3>
                                            <small>Attendee ID</small> --}}
                                            <h2>{{ $card['registration']->full_name }}</h2>
                                            <h1> {{ $card['participation'] ?? '—' }}</h1>
                                        </div>
                                        <div class="qr">
                                            <img src="data:image/png;base64,{{ $card['qr_base64'] }}" alt="QR">
                                        </div>
                                    </div>
                                    <div class="meta">
                                        {{-- <h2>{{ $card['registration']->full_name }}</h2> --}}
                                        <p><strong>Code:</strong> {{ $card['registration']->registration_code }}</p>
                                        <p><strong>Mobile:</strong> {{ $card['registration']->mobile }}</p>
                                        <p><strong>Organization:</strong> {{ $card['registration']->organization ?? '—' }}</p>
                                        {{-- <p><strong>Participation:</strong> {{ $card['participation'] ?? '—' }}</p> --}}
                                    </div>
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
