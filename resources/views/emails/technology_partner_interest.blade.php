{{--
@php
    $checked = function (string $key) use ($interest): string {
        return in_array($key, $interest->partnership_categories ?? [], true) ? '☑' : '☐';
    };

    $paid = function (string $key) use ($interest): string {
        return $interest->paid_partnership_option === $key ? '☑' : '☐';
    };

    $otherLabel = $interest->partnership_category_other ?: '—';
    $declarationDate = $interest->declaration_date ? $interest->declaration_date->format('d-m-Y') : '';

    $natureLabels = [
        'company' => 'Company',
        'startup' => 'Startup',
        'psu' => 'PSU',
        'academic' => 'Academic',
        'other' => 'Other',
    ];

    $organisationNature = $natureLabels[$interest->organisation_nature] ?? $interest->organisation_nature;
@endphp
Expression of Interest (EoI) Form
Kerala AI FutureCON – AI Impact Summit
23 January 2026
Organised by: Kerala State IT Mission (KSITM), Government of Kerala

Technology partners shall submit their Expression of Interest for paid partnership opportunities at Kerala AI FutureCON – AI Impact Summit.
Organisation Details

1. Name of Organisation: {{ $interest->organisation_name }}
2. Registered Address: {{ $interest->registered_address }}
3. Website URL: {{ $interest->website_url ?? '—' }}
4. Nature of Organisation (Company / Startup / PSU / Academic / Other): {{ $organisationNature }}
5. Year of Incorporation: {{ $interest->year_of_incorporation ?? '—' }}
6. Brief Organisation Profile (max 200 words): {{ $interest->organisation_profile ?? '—' }}
Authorised Contact Person

7. Name of Authorised Representative: {{ $interest->authorised_name }}
8. Designation: {{ $interest->authorised_designation }}
9. Email ID: {{ $interest->authorised_email }}
10. Mobile Number: {{ $interest->authorised_mobile }}
Area(s) of Partnership Interest

Please select the partnership category:
{{ $checked('ai_technology') }} AI Technology Partner
{{ $checked('cloud_infrastructure') }} Cloud & Infrastructure Partner
{{ $checked('data_analytics') }} Data Analytics Partner
{{ $checked('cyber_security') }} Cyber Security Partner
{{ $checked('telecom') }} Telecom Partner
{{ $checked('innovation_ecosystem') }} Innovation / Startup Ecosystem Partner
{{ $checked('other') }} Other (please specify): {{ $otherLabel }}
Paid Partnership Contribution

Please indicate your preferred paid partnership amount (tick one):
    {{ $paid('platinum') }} Platinum Category - ₹ 15,00,000 (excluding GST)
Partnership benefits
    • 10-minute keynote presentation slot on the Main Stage
    • One Senior Organizational representative featured in a curated Panel Discussion
    • Platinum Technology Partner designation with prominent logo and name placement across event collaterals and venue branding, official event website and digital platforms, promotional materials and pre-event marketing campaigns, media outreach and press releases, post-event publications and summary reports.
    • Premium exhibition stall (3m × 3m) at the AI Expo for showcasing products and services, prototypes and innovations, industry use cases and success stories.
    • Seven complimentary partner passes for organizational representatives

    {{ $paid('premium') }} Premium Category - ₹ 10,00,000 (exclusing GST)
Partnership benefits
    • 10-minute keynote presentation slot on the Second Stage
    • One Senior Organizational representative featured in a curated Panel Discussion
    • Premium Technology Partner designation with prominent logo and name placement across event collaterals and venue branding, official event website and digital platforms, promotional materials and pre-event marketing campaigns, media outreach and press releases, post-event publications and summary reports.
    • Premium exhibition stall (3m × 2m) at the AI Expo for showcasing products and services, prototypes and innovations, industry use cases and success stories.
    • Five complimentary partner passes for organizational representatives

    {{ $paid('associate') }} Associate Category - ₹ 5,00,000 (exclusing GST)
Partnership benefits
    • Associate Technology Partner designation with prominent logo and name placement across event collaterals and venue branding, official event website and digital platforms, promotional materials and pre-event marketing campaigns, media outreach and press releases, post-event publications and summary reports.
    • Premium exhibition stall (3m × 2m) at the AI Expo for showcasing products and services, prototypes and innovations, industry use cases and success stories.
    • Three complimentary partner passes for organizational representatives

Note: Partnership allotment will be on a first-come, first-served basis, subject to approval by KSITM.
Proposed AI Solutions / Offerings

11. Brief description of AI products, platforms, or solutions proposed for exhibition/presentation: {{ $interest->ai_solutions }}
Additional Requirements / Expectations

12. Any specific requirements, expectations, or support requested from the organiser (if any): {{ $interest->additional_requirements ?? '—' }}
Declaration

We hereby declare that the information provided above is true and correct to the best of our knowledge. We understand that submission of this Expression of Interest does not guarantee selection and that the final decision rests with KSITM.
Place: {{ $interest->declaration_place ?? '—' }}
Date: {{ $declarationDate ?: '—' }}
--}}