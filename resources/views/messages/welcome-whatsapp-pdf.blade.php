<!doctype html>
<html>
    <head>
        <meta charset="utf-8">
        <title>Welcome</title>
        <style>
            body { font-family: DejaVu Sans, sans-serif; font-size: 14px; color: #111; }
            .title { font-size: 22px; font-weight: 700; margin-bottom: 6px; }
            .muted { color: #555; }
            .block { margin-top: 16px; }
        </style>
    </head>
    <body>
        <div class="title">Welcome to {{ $eventName }}</div>
        <div class="muted">Your registration is confirmed.</div>

        <div class="block">
            <strong>Name:</strong> {{ $registration->full_name }}<br>
            <strong>Registration Code:</strong> {{ $registration->registration_code }}
        </div>

        <div class="block">
            Please keep this document for your records. We look forward to seeing you at the event.
        </div>
    </body>
</html>
