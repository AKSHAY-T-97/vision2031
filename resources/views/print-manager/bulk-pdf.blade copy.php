<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Bulk ID Cards</title>
    <style>
        @page {
            margin: {{ $template->marginTop() }}mm {{ $template->marginRight() }}mm {{ $template->marginBottom() }}mm {{ $template->marginLeft() }}mm;
        }
        body { margin: 0; font-family: Arial, Helvetica, sans-serif; font-size: 12px; color: #111; }
        .grid { width: 100%; border-collapse: collapse; }
        .cell { width: 50%; padding: 8px; vertical-align: top; }
        .card { border: 1px solid #ddd; padding: 12px; }
        .page-break { page-break-before: always; }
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
</head>
<body>
    @if($template->page_size === 'custom')
        @foreach($cards as $card)
            @if(!$loop->first)
                {{-- <div class="page-break"></div> --}}
            @endif
            <div class="">
                <div class="header">
                    <div class="title">
                        {{-- <h3>{{ $eventName }}</h3> --}}
                        {{-- <small>Attendee ID</small> --}}
                        <h2>{{ \Illuminate\Support\Str::ucfirst($card['registration']->full_name) }}</h2>
                        <h5>{{ \Illuminate\Support\Str::ucfirst($card['registration']->designation ?? '—') }} <br>
                        {{ \Illuminate\Support\Str::ucfirst($card['registration']->organization ?? '—') }} <br>
                        {{-- {{ \Illuminate\Support\Str::ucfirst($card['registration']->organization_type ?? '—') }} -  {{ $card['participation'] ?? '—' }} --}}
                        {{ $card['registration']->registration_code }} 
                    </h5>
                        {{-- <h1> {{ $card['participation'] ?? '—' }}</h1> --}}
                    </div>
                    <div class="qr">
                        <img src="data:image/png;base64,{{ $card['qr_base64'] }}" alt="QR">
                    </div>
                </div>
                <div class="meta">
                    {{-- <h2></h2> --}}
                    {{-- <p><strong>Code:</strong> {{ $card['registration']->registration_code }}</p>
                    <p><strong>Mobile:</strong> {{ $card['registration']->mobile }}</p> --}}
                    
                    {{-- <p><strong>Participation:</strong> {{ $card['participation'] ?? '—' }}</p> --}}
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
