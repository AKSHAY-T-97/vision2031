Registration confirmed for: {{ $registration->full_name }}

Registration code: {{ $registration->registration_code }}

@if($idcard_url)
You can download your ID card here: {{ $idcard_url }}
@endif

@if(!empty($gate) || !empty($gate_session))
Gate: {{ $gate ?? 'N/A' }}

Session: {{ $gate_session ?? 'N/A' }}
@endif

Thank you.
