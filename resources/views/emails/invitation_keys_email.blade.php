{{--
Dear Sir/Madam

Greetings from Kerala State IT Mission.
@php
    $countWords = $count;
    if (class_exists(\NumberFormatter::class)) {
        $formatter = new \NumberFormatter('en', \NumberFormatter::SPELLOUT);
        $countWords = $formatter->format($count);
    }
@endphp

The Kerala State IT Mission is honoured to invite you to join us, an invitee at Kerala Regional AI Impact Conference 2026, the precursor event to the India-AI Impact Summit 2026. The summit is scheduled to be held on Friday, 23 January 2026, at The Leela Kovalam, Thiruvananthapuram.

The summit will bring together senior policymakers, global AI experts, and leaders from government, industry, and academia to deliberate on the transformative role of Artificial Intelligence across sectors, under the theme “From Innovation to Impact: Realising the Potential of AI Across Sectors”. Kerala Regional AI Impact Conference 2026 aims to highlight scalable AI-driven solutions, strengthen multi-stakeholder collaboration, and advance the objectives of the India AI Mission, with a strong emphasis on responsible, inclusive, and human-centric AI adoption. 

Your esteemed presence would greatly enrich the deliberations and inspire meaningful dialogue and collaboration among stakeholders. We would be honoured to welcome you to this landmark event.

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
Kerala State IT Mission
Government of Kerala
--}}