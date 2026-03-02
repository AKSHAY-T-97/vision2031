<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IdCardController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\InvitationKeyController;
use App\Http\Controllers\PrintManagerController;
use App\Http\Controllers\PrintTemplateController;
use App\Http\Controllers\PublicInterestController;
use App\Http\Controllers\QrCardController;
use App\Http\Controllers\RegistrationController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\TechnologyPartnerInterestController;
use App\Http\Controllers\UserManagementController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'landing')->name('landing');
Route::view('/official-login', 'official-login')->name('official-login');

Route::get('/php', function () {
    return response()->json([
        'php_version' => PHP_VERSION,
        'ini_loaded'  => php_ini_loaded_file(),
        'imagick'     => extension_loaded('imagick'),
        'sapi'        => php_sapi_name(),
    ]);
});

Route::middleware('guest')->group(function () {
    Route::get('/login/{type?}', [LoginController::class, 'show'])->name('login');
    Route::post('/login/{type}', [LoginController::class, 'authenticate'])->name('login.attempt');

    Route::get('/expression-of-interest', [TechnologyPartnerInterestController::class, 'create'])->name('expression-of-interest.create');
    Route::post('/expression-of-interest', [TechnologyPartnerInterestController::class, 'store'])->name('expression-of-interest.store');
    Route::get('/public-interest', [PublicInterestController::class, 'create'])->name('public-interest.create');
    Route::post('/public-interest', [PublicInterestController::class, 'store'])->name('public-interest.store');

    Route::get('/event-registration', [RegistrationController::class, 'eventCreate'])->name('event.registration');
    Route::post('/event-registration', [RegistrationController::class, 'eventStore'])->name('event.registration.store');
    Route::get('/event-registration/key', [RegistrationController::class, 'eventKeyLookup'])->name('event.registration.key');

    Route::get('/registrations/{token}', [RegistrationController::class, 'create'])->name('registration.create');
    Route::post('/registrations/{token}', [RegistrationController::class, 'store'])->name('registration.store');
});

Route::get('/registration-desk/gate-sessions', [RegistrationController::class, 'getGateSessions'])->name('registration.desk.gate.sessions');

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'logout'])->name('logout');
    Route::get('/dashboard', DashboardController::class)->name('dashboard')->middleware('not.attendee');

    Route::middleware('user.type:registration_desk')->group(function () {
        Route::get('/registration-desk', [RegistrationController::class, 'deskIndex'])->name('registration.desk.index');
        Route::get('/registration-desk/export', [RegistrationController::class, 'deskExport'])->name('registration.desk.export');
        Route::get('/registration-desk/create', [RegistrationController::class, 'deskCreate'])->name('registration.desk.create');
        Route::post('/registration-desk', [RegistrationController::class, 'deskStore'])->name('registration.desk.store');
        Route::get('/registration-desk/import', [RegistrationController::class, 'deskImportIndex'])
            ->name('registration.desk.import.index');
        Route::get('/registration-desk/import/sample', [RegistrationController::class, 'deskImportSample'])
            ->name('registration.desk.import.sample');
        Route::get('/registration-desk/import/sample.xlsx', [RegistrationController::class, 'deskImportSampleXlsx'])
            ->name('registration.desk.import.sample.xlsx');
        Route::get('/registration-desk/import/sample-simple.xlsx', [RegistrationController::class, 'deskImportSampleXlsxSimple'])
            ->name('registration.desk.import.sample.simple.xlsx');
        Route::post('/registration-desk/import', [RegistrationController::class, 'deskImport'])
            ->name('registration.desk.import');
        Route::get('/registration-desk/registrations/{registration}/edit', [RegistrationController::class, 'deskEdit'])
            ->name('registration.desk.edit');
        Route::put('/registration-desk/registrations/{registration}', [RegistrationController::class, 'deskUpdate'])
            ->name('registration.desk.update');
        Route::delete('/registration-desk/registrations/{registration}', [RegistrationController::class, 'deskDelete'])
            ->name('registration.desk.delete');
        Route::get('/registration-desk/registrations/{registration}/print', [ReportController::class, 'printRegistration'])
            ->name('registration.desk.registrations.print');
    });

    Route::middleware('user.type:report')->group(function () {
        Route::get('/reports', [ReportController::class, 'index'])->name('reports.index');
        Route::get('/reports/approvals', [ReportController::class, 'approvalsIndex'])->name('reports.approvals.index');
        Route::get('/reports/approved', [ReportController::class, 'approvedIndex'])->name('reports.approved.index');
        Route::get('/reports/registration-keys', [ReportController::class, 'registrationKeysIndex'])->name('reports.keys.index');
        Route::post('/reports/registration-keys', [ReportController::class, 'registrationKeysStore'])->name('reports.keys.store');
        Route::get('/reports/registration-keys/data', [ReportController::class, 'registrationKeysData'])->name('reports.keys.data');
        Route::get('/reports/registration-keys/export', [ReportController::class, 'registrationKeysExport'])->name('reports.keys.export');
        Route::put('/reports/registration-keys/{registrationKey}/deactivate', [ReportController::class, 'registrationKeysDeactivate'])->name('reports.keys.deactivate');
        Route::delete('/reports/registration-keys/{registrationKey}', [ReportController::class, 'registrationKeysDestroy'])->name('reports.keys.destroy');
        Route::get('/reports/undelivered', [ReportController::class, 'undeliveredIndex'])->name('reports.undelivered.index');
        Route::post('/reports/undelivered', [ReportController::class, 'undeliveredStore'])->name('reports.undelivered.store');
        Route::get('/reports/public-interest', [ReportController::class, 'publicInterestIndex'])->name('reports.public-interest.index');
        Route::get('/reports/public-interest/data', [ReportController::class, 'publicInterestData'])->name('reports.public-interest.data');
        Route::get('/reports/public-interest/export', [ReportController::class, 'publicInterestExport'])->name('reports.public-interest.export');
        Route::get('/reports/public-interest/{publicInterest}', [ReportController::class, 'publicInterestShow'])->name('reports.public-interest.show');
        Route::post('/reports/public-interest/{publicInterest}/approve', [ReportController::class, 'publicInterestApprove'])->name('reports.public-interest.approve');
        Route::get('/reports/export', [ReportController::class, 'export'])->name('reports.export');
        Route::get('/reports/data', [ReportController::class, 'data'])->name('reports.data');
        Route::get('/reports/session-stats', [ReportController::class, 'sessionStats'])->name('reports.session-stats');
        Route::get('/reports/approvals/data', [ReportController::class, 'approvalsData'])->name('reports.approvals.data');
        Route::get('/reports/approved/data', [ReportController::class, 'approvedData'])->name('reports.approved.data');
        Route::get('/reports/approved/export', [ReportController::class, 'approvedExport'])->name('reports.approved.export');
        Route::get('/reports/approved/stats', [ReportController::class, 'approvedStats'])->name('reports.approved.stats');
        Route::post('/reports/approved/whatsapp-invitations/bulk', [ReportController::class, 'approvedInvitationBulk'])
            ->name('reports.approved.whatsapp-invitations.bulk');
        Route::post('/reports/approved/whatsapp-invitations/{registration}', [ReportController::class, 'approvedInvitationSend'])
            ->name('reports.approved.whatsapp-invitations.send');
        Route::get('/reports/registrations/{registration}/edit', [ReportController::class, 'editRegistration'])->name('reports.registrations.edit');
        Route::get('/reports/registrations/{registration}/print', [ReportController::class, 'printRegistration'])->name('reports.registrations.print');
        Route::put('/reports/registrations/{registration}/approve', [ReportController::class, 'approveRegistration'])->name('reports.registrations.approve');
        Route::put('/reports/registrations/{registration}', [ReportController::class, 'updateRegistration'])->name('reports.registrations.update');
        Route::put('/reports/registrations/{registration}/priority', [ReportController::class, 'togglePriority'])
            ->name('reports.registrations.priority');
        Route::get('/reports/registrations/{registration}/speaker-details', [ReportController::class, 'editSpeakerDetails'])->name('reports.speaker-details.edit');
        Route::post('/reports/registrations/{registration}/speaker-details', [ReportController::class, 'updateSpeakerDetails'])->name('reports.speaker-details.update');
        Route::get('/id-cards/{registration}/generate', [IdCardController::class, 'generate'])->name('id-cards.generate');
        Route::get('/id-cards/registration/{registration_code}/generate', [IdCardController::class, 'generateByCode'])
            ->name('id-cards.generate.by-code');
        Route::post('/id-cards/bulk-generate', [IdCardController::class, 'bulkGenerate'])
            ->name('id-cards.bulk-generate');
        Route::post('/id-cards/{registration}/whatsapp', [IdCardController::class, 'sendWhatsApp'])
            ->name('id-cards.whatsapp');
        Route::get('/print-manager/templates', [PrintTemplateController::class, 'index'])
            ->name('print-manager.templates.index');
        Route::post('/print-manager/templates', [PrintTemplateController::class, 'store'])
            ->name('print-manager.templates.store');
        Route::put('/print-manager/templates/{printTemplate}', [PrintTemplateController::class, 'update'])
            ->name('print-manager.templates.update');
        Route::put('/print-manager/templates/{printTemplate}/default', [PrintTemplateController::class, 'setDefault'])
            ->name('print-manager.templates.default');
        // All invitations view with advanced filters (for report users)
        Route::get('/invitations/all', [InvitationController::class, 'all'])->name('invitations.all');

        Route::get('/users', [UserManagementController::class, 'index'])->name('users.index');
        Route::get('/users/data', [UserManagementController::class, 'data'])->name('users.data');
        Route::post('/users', [UserManagementController::class, 'store'])->name('users.store');
        Route::put('/users/{user}', [UserManagementController::class, 'update'])->name('users.update');
    });

    Route::middleware('user.type:print_manager')->group(function () {
        Route::get('/print-manager', [PrintManagerController::class, 'index'])->name('print-manager.index');
        Route::get('/print-manager/data', [PrintManagerController::class, 'data'])->name('print-manager.data');
        Route::get('/print-manager/registrations/{registration}/print', [PrintManagerController::class, 'printSingle'])
            ->name('print-manager.registrations.print');
        Route::post('/print-manager/registrations/print', [PrintManagerController::class, 'printBulk'])
            ->name('print-manager.registrations.print.bulk');
        Route::post('/print-manager/registrations/print-filtered', [PrintManagerController::class, 'printFiltered'])
            ->name('print-manager.registrations.print.filtered');
    });


    Route::middleware('user.type:inviter,report')->group(function () {
        Route::get('/invitation-keys', [InvitationKeyController::class, 'index'])->name('invitation-keys.index');
        Route::post('/invitation-keys/import', [InvitationKeyController::class, 'import'])->name('invitation-keys.import');
        Route::get('/invitation-keys/data', [InvitationKeyController::class, 'data'])->name('invitation-keys.data');
        Route::get('/invitation-keys/sample', [InvitationKeyController::class, 'downloadSample'])->name('invitation-keys.sample');
        Route::get('/invitation-keys/export', [InvitationKeyController::class, 'export'])->name('invitation-keys.export');
        Route::get('/invitation-keys/batch/{batchCode}', [InvitationKeyController::class, 'batchDetails'])->name('invitation-keys.batch');
    });

    Route::middleware('user.type:attendee')->group(function () {
        Route::get('/my-qr', [QrCardController::class, 'show'])->name('qr.card');
        Route::get('/my-qr/download', [QrCardController::class, 'download'])->name('qr.download');
    });

    Route::middleware('user.type:verifier')->group(function () {
        Route::get('/verification', [VerificationController::class, 'index'])->name('verification.index');
        Route::post('/verification', [VerificationController::class, 'verify'])->name('verification.verify');
        Route::post('/verification/lookup', [VerificationController::class, 'lookup'])->name('verification.lookup');
        Route::get('/verification/print/{verification}', [VerificationController::class, 'print'])->name('verification.print');
        Route::get('/verification/all', [VerificationController::class, 'all'])->name('verification.all');
        Route::get('/verification/mobile', [VerificationController::class, 'mobileIndex'])->name('verification.mobile');
        Route::post('/verification/registrations/{registration}/verify', [VerificationController::class, 'verifyRegistration'])
            ->name('verification.verify-registration');
        Route::get('/verification/registrations/{registration}/print', [ReportController::class, 'printRegistration'])
            ->name('verification.registrations.print');
        Route::get('/verification/gate-sessions', [VerificationController::class, 'getGateSessions'])->name('verification.gate.sessions');
    });

    // Gate scanning: dedicated scanner users operate devices at different gates (food, sessions, etc.)
    Route::middleware('user.type:scanner,report')->group(function () {
        Route::get('/gates/{gate}/scan', [\App\Http\Controllers\GateScanController::class, 'scanView'])->name('gates.scan');
        Route::post('/gates/{gate}/scan', [\App\Http\Controllers\GateScanController::class, 'scan'])->name('gates.scan.post');
        Route::get('/gates/{gate}/scans', [\App\Http\Controllers\GateScanController::class, 'history'])->name('gates.scans.history');
        Route::get('/gates/{gate}/scans/data', [\App\Http\Controllers\GateScanController::class, 'historyData'])->name('gates.scans.data');
    });

    // Gate master (create/list) and reports
    // Allow scanners to view the gates list so they can open scanners; only report users may create gates or view gate reports.
    Route::get('/gates', [\App\Http\Controllers\GateController::class, 'index'])->middleware('user.type:report,scanner')->name('gates.index');
    Route::post('/gates', [\App\Http\Controllers\GateController::class, 'store'])->middleware('user.type:report')->name('gates.store');
    Route::get('/gates/{gate}/edit', [\App\Http\Controllers\GateController::class, 'edit'])->middleware('user.type:report')->name('gates.edit');
    Route::put('/gates/{gate}', [\App\Http\Controllers\GateController::class, 'update'])->middleware('user.type:report')->name('gates.update');
    Route::delete('/gates/{gate}', [\App\Http\Controllers\GateController::class, 'destroy'])->middleware('user.type:report')->name('gates.destroy');

    // Sessions management under gate
    Route::post('/gates/{gate}/sessions', [\App\Http\Controllers\GateController::class, 'storeSession'])->middleware('user.type:report')->name('gates.sessions.store');
    Route::put('/gates/{gate}/sessions/{session}', [\App\Http\Controllers\GateController::class, 'updateSession'])->middleware('user.type:report')->name('gates.sessions.update');
    Route::delete('/gates/{gate}/sessions/{session}', [\App\Http\Controllers\GateController::class, 'destroySession'])->middleware('user.type:report')->name('gates.sessions.destroy');
    Route::get('/gates/reports', [\App\Http\Controllers\GateScanController::class, 'all'])->middleware('user.type:report')->name('gates.reports');
    Route::get('/gates/data', [\App\Http\Controllers\GateScanController::class, 'all'])->middleware('user.type:report')->name('gates.data');
    Route::get('/gates/stats', [\App\Http\Controllers\GateScanController::class, 'stats'])->middleware('user.type:report')->name('gates.stats');
    Route::get('/gates/export', [\App\Http\Controllers\GateScanController::class, 'export'])->middleware('user.type:report')->name('gates.export');

    // API endpoint for fetching gate sessions (used by report filters)
    Route::get('/api/gates/{gate}/sessions', [\App\Http\Controllers\GateController::class, 'sessionsJson'])->middleware('auth')->name('api.gate.sessions');
});
