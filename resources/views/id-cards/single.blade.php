<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>ID Card</title>
    <style>
        @page {
            margin: 0;
            size: A4;
        }
        * {
            box-sizing: border-box;
        }
        body {
            margin: 0;
            font-family: "DejaVu Sans", Helvetica, Arial, sans-serif;
            color: #1f2933;
            background: #ffffff;
        }
        .page {
            width: 210mm;
            height: 297mm;
            position: relative;
            overflow: hidden;
        }
        .header {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 148.5mm;
            background-image: url("{{ $templateImage }}");
            background-size: cover;
            background-position: center top;
        }
        .content {
            position: absolute;
            bottom: 0;
            left: 0;
            width: 100%;
            height: 148.5mm;
            /* padding: 18mm 20mm 14mm; */
            background: #ffffff;
            overflow: hidden;
            text-align: center;
        }
        .title {
            font-size: 17pt;
            font-weight: 700;
            letter-spacing: 0.02em;
            margin: 10mm 0 0mm;
        }
        .qr-box {
            display: inline-block;
            border: 1px solid #e5e7eb;
            padding: 5mm;
            background: #ffffff;
            margin-top: 10mm
        }
        .qr-box img {
            width: 50mm;
            height: 50mm;
            display: block;
        }
        .info-row {
            margin-bottom: 2mm;
            text-align: center;
        }
        .label {
            font-size: 9pt;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: #6b7280;
            margin-bottom: 1.5mm;
            text-align: center;
        }
        .value {
            font-size: 13.5pt;
            font-weight: 600;
            overflow-wrap: break-word;
            word-break: break-word;
            text-align: center;
        }
        .small-value {
            font-size: 10pt;
            font-weight: 600;
        }
    </style>
</head>
<body>
    <div class="page">
        <div class="header"></div>
        <div class="content">
            
            <div style="text-align: center; margin-bottom: 5mm;">
                
                <div class="qr-box">
                    <img src="data:image/png;base64,{{ $qrBase64 }}" alt="QR code">
                </div>
            </div>

            <div class="info-row">
                
                <div class="value">{{ $registration->full_name }}</div>
            </div>

            <div class="info-row">
               
                <div class="value">{{ $registration->designation ?? '—' }}</div>
            </div>

            <div class="info-row">
                
                <div class="value">{{ $registration->organization ?? '—' }}</div>
            </div>

            @if($registration->gate || $registration->gateSession)
            <div class="info-row">
                {{-- <div class="label">Gate / Session</div> --}}
                <div class="value small-value">{{ $registration->gate?->name ?? '—' }}{{ ($registration->gate?->name && $registration->gateSession?->name) ? ' / ' : '' }}{{ $registration->gateSession?->name ?? '' }}</div>
            </div>
            @endif

            @if(!empty($sessionTime))
            <div class="info-row">
                <div class="value small-value">{{ $sessionTime }}</div>
            </div>
            @endif

            <div class="info-row">
                {{-- <div class="label">Registration Code</div> --}}
                <div class="value">{{ $registration->registration_code }}</div>
            </div>

            <div class="info-row">
                {{-- <div class="label">ID No</div> --}}
                <div class="value">{{ $registration->id }}</div>
            </div>
            <div class="title">{{ strtoupper($participationType ?? 'Delegate') }} ID CARD</div>
        </div>
    </div>
</body>
</html>
