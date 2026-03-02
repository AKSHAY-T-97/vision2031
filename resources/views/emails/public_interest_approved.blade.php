{{--

Dear Sir/Madam,

@dd($password)

Greetings from the Kerala AI FUTURECON 2026 team.

We are pleased to inform you that your Expression of Interest (EOI) submitted through the official website of Kerala AI FUTURECON – Kerala Regional AI Impact Conference 2026, expressing your interest to participate in the event as a Delegate, has been confirmed.

Please note the following important guidelines regarding participation:

1. This confirmation is strictly valid only for the individual whose EOI has been approved.

2. No accompanying persons will be permitted to attend the event.

3. Spot registrations will not be allowed under any circumstances.

Login for guidelines:
1. login link: {{ url('/login/attendee') }}
2. Username: Your registered email or mobile number
3. Password: {{ $password }}

Your cooperation in adhering to the above guidelines is highly appreciated and will help us ensure smooth event operations.

We look forward to your participation in Kerala AI FUTURECON 2026.

-------------------------------------------------------------------------------------------------
Registration Details

Name: {{ $registration->full_name }}
Registration Code: {{ $registration->registration_code }}
SlNo: {{ $registration->id }}
Participation Type: {{ $registration->participation_type }}
-------------------------------------------------------------------------------------------------

Warm regards,
Team Kerala AI FUTURECON 2026

--}}