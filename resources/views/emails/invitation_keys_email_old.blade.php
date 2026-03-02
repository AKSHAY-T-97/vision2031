Dear Sir/Madam

Greetings from Kerala State IT Mission.
@php
    $countWords = $count;
    if (class_exists(\NumberFormatter::class)) {
        $formatter = new \NumberFormatter('en', \NumberFormatter::SPELLOUT);
        $countWords = $formatter->format($count);
    }
@endphp

Thank you for expressing interest in participating the Kerala Regional AI Impact Conference 2026, scheduled to be held on Friday, 23 January 2026, at The Leela Kovalam, Thiruvananthapuram.

In this regard, we kindly request you to nominate {{ $countWords }} officials from your organisation to participate in the event.

The nominations may please be submitted through the registration link shared below, on or before 21.01.2026.

https://registration.keralaaifuturecon.in/event-registration


Access Keys For {{ $countWords }} Nominations

@foreach ($keys as $key)
{{ $key['code'] }}
@endforeach

Registration Guidelines

    1. Each access key allows one successful registration only.
    2. Use any available key for registering a nominee.
    3. Do not reuse a key once registration is completed.
    4. Enter the key exactly as provided (case-sensitive).
    5. Used keys will be automatically deactivated after registration


Your cooperation is highly appreciated,


Kindly acknowledge this email

Warm regards,
Team Kerala Regional AI Impact Conference 2026