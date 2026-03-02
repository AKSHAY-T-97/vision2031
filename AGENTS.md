# Agent Update Log

Date: 2026-01-10

Summary
- Added registration approval flow for self registrations; report users can approve and attendees see pending status until approved.
- Introduced registration keys for self registrations, including participation-type matching, key generation, status tracking, and CSV export.
- Added report module pages for approvals and registration keys, with DataTables and action buttons (approve/deactivate).

Key Files Updated
- app/Http/Controllers/RegistrationController.php
- app/Http/Controllers/ReportController.php
- app/Http/Controllers/QrCardController.php
- app/Listeners/SendRegistrationNotifications.php
- app/Models/Registration.php
- app/Models/RegistrationKey.php
- routes/web.php
- resources/views/qr/show.blade.php
- resources/views/reports/index.blade.php
- resources/views/reports/approvals.blade.php
- resources/views/reports/registration-keys.blade.php
- resources/views/registrations/event.blade.php
- database/migrations/2026_01_10_000000_add_approval_fields_to_registrations_table.php
- database/migrations/2026_01_10_010000_create_registration_keys_table.php
- database/migrations/2026_01_10_020000_add_participation_type_to_registration_keys_table.php
