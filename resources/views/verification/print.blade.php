<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Print ID - {{ $registration->registration_code }}</title>
    <style>
        body { font-family: Arial, Helvetica, sans-serif; padding: 24px; }
        .card { width: 350px; border: 1px solid #ddd; padding: 16px; }
        .qr { text-align: center; margin-top: 8px; }
        /* Ensure the embedded SVG scales to the container width */
        .qr svg { width: 120px; height: auto; display: block; }
        .meta { margin-top: 12px; }
        .meta h2 { margin: 0 0 6px 0; font-size: 18px; }
        .meta p { margin: 2px 0; font-size: 14px; }
    </style>
</head>
<body>
    <div class="card">
        <div style="display:flex;gap:12px;align-items:center;">
            <div style="flex:1;">
                <h3 style="margin:0">{{ config('app.name') }}</h3>
                <div style="font-size:13px;color:#666">Attendee ID</div>
            </div>
            <div class="qr">{!! $qrSvg !!}</div>
        </div>

        <div class="meta">
            <h2>{{ $registration->full_name }}</h2>
            <p><strong>Code:</strong> {{ $registration->registration_code }}</p>
            <p><strong>Mobile:</strong> {{ $registration->mobile }}</p>
            <p><strong>Organization:</strong> {{ $registration->organization ?? '—' }}</p>
        </div>
    </div>

    <script>
        // Auto-print and close after print
        window.addEventListener('load', function() {
            setTimeout(function() {
                window.print();
                // close the window after a short delay
                setTimeout(function() { window.close(); }, 500);
            }, 300);
        });
    </script>
</body>
</html>
