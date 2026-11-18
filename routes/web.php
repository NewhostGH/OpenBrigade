<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AdminController;
use App\Http\Controllers\AlertController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\AttestationController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\AvailabilityController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\BillableElementController;
use App\Http\Controllers\BillingReportController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\CompanyController;
use App\Http\Controllers\ConsumableController;
use App\Http\Controllers\ContextController;
use App\Http\Controllers\CustomFieldController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DiplomaController;
use App\Http\Controllers\DocumentAclController;
use App\Http\Controllers\DocumentController;
use App\Http\Controllers\DocumentTemplateController;
use App\Http\Controllers\DocumentTypeController;
use App\Http\Controllers\DuesController;
use App\Http\Controllers\DutyBoardController;
use App\Http\Controllers\DutyController;
use App\Http\Controllers\DutyRosterController;
use App\Http\Controllers\DutyStaffingController;
use App\Http\Controllers\DutyTypeController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\EventBillingController;
use App\Http\Controllers\EventController;
use App\Http\Controllers\EventConventionController;
use App\Http\Controllers\EventDocumentController;
use App\Http\Controllers\EventDpsController;
use App\Http\Controllers\EventFeedController;
use App\Http\Controllers\EventSeatController;
use App\Http\Controllers\EventStatisticsController;
use App\Http\Controllers\EventTypeStatisticsController;
use App\Http\Controllers\ExpenseNoteController;
use App\Http\Controllers\ExpenseTypeController;
use App\Http\Controllers\FeatureController;
use App\Http\Controllers\FinancialReportController;
use App\Http\Controllers\GeolocationController;
use App\Http\Controllers\HealthController;
use App\Http\Controllers\Legacy\LegacyBridgeController;
use App\Http\Controllers\ListBulkController;
use App\Http\Controllers\ListSearchController;
use App\Http\Controllers\LoginBannerController;
use App\Http\Controllers\MainCouranteController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\MapController;
use App\Http\Controllers\MapSourceController;
use App\Http\Controllers\MessageComposeController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\MyPermissionsController;
use App\Http\Controllers\NotificationAdminController;
use App\Http\Controllers\OnCallController;
use App\Http\Controllers\OrganizationController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PersonalDataController;
use App\Http\Controllers\PersonnelController;
use App\Http\Controllers\PhotoController;
use App\Http\Controllers\PlanningController;
use App\Http\Controllers\PluginController;
use App\Http\Controllers\PostalCodeController;
use App\Http\Controllers\QualificationBulkController;
use App\Http\Controllers\ReferenceController;
use App\Http\Controllers\ReplacementController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ReposController;
use App\Http\Controllers\SelfRegistrationController;
use App\Http\Controllers\SetupController;
use App\Http\Controllers\ShortcutController;
use App\Http\Controllers\SitacController;
use App\Http\Controllers\SmsHistoryController;
use App\Http\Controllers\StatisticsController;
use App\Http\Controllers\TimesheetController;
use App\Http\Controllers\TotpController;
use App\Http\Controllers\TrainingResultController;
use App\Http\Controllers\UiPreferenceController;
use App\Http\Controllers\UnavailabilityController;
use App\Http\Controllers\VehicleController;
use App\Http\Controllers\VehicleKeyController;
use App\Http\Controllers\VictimController;
use App\Routing\Tabs;
use App\Services\NavigationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Routes are migrated here from the legacy flat-file layout incrementally.
| Each domain area (auth, personnel, events, …) gets its own route group
| once the corresponding controller and Blade views exist.
|
*/

// Record ids are numbers: keeps /personnel/{personnel} away from /personnel/dues and the like.
Route::patterns(['personnel' => '[0-9]+', 'document' => '[0-9]+']);

Route::get('/', function () {
    return auth()->check()
        ? redirect()->route('dashboard')
        : redirect()->route('login');
})->name('home');

// Public health-check for uptime probes / load balancers. JSON, no auth: it
// reports service availability only, never data. (Laravel's bare /up stays.)
Route::get('/health', HealthController::class)->name('health');

// Public RSS 2.0 feed of upcoming events (legacy rss.php). No auth: it exposes
// only events explicitly flagged visible outside the organisation, never member
// data. Optional filters: ?section={S_ID} (+ descendants), ?types=FOR,INT.
Route::get('/feeds/events', EventFeedController::class)->name('feed.events');

Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt')->middleware('throttle:auth');

    // Compatibility for middleware redirects generated from /index.php/* requests.
    Route::get('/index.php/login', [AuthController::class, 'showLogin'])->name('login.compat');
    Route::post('/index.php/login', [AuthController::class, 'login'])->name('login.attempt.compat')->middleware('throttle:auth');

    // Legacy scripts sometimes point to login.php explicitly.
    Route::get('/index.php/login.php', fn () => redirect('/login'));
    Route::get('/login.php', fn () => redirect('/login'));

    // TOTP challenge: shown after correct password when 2FA is enabled.
    // Intentionally inside 'guest' so already-authenticated users are bounced.
    Route::get('/totp/challenge', [TotpController::class, 'showChallenge'])->name('totp.challenge');
    Route::post('/totp/challenge', [TotpController::class, 'verifyChallenge'])->name('totp.challenge.verify');

    // Self-service password reset (no auth required)
    Route::get('/password/reset', [PasswordResetController::class, 'showRequestForm'])->name('password.request');
    Route::post('/password/reset', [PasswordResetController::class, 'sendResetToken'])->name('password.email')->middleware('throttle:auth');
    Route::get('/password/reset/{token}', [PasswordResetController::class, 'confirmToken'])->name('password.reset');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::post('/dashboard/layout', [DashboardController::class, 'saveLayout'])->name('dashboard.layout.save');
    Route::get('/operations/events', [EventController::class, 'index'])->name('event.index')->middleware('permission:41');
    // List exports (static segments before the {code} wildcard).
    Route::get('/operations/events/export/xls', [EventController::class, 'exportListXls'])->name('event.export.xls')->middleware('permission:41');
    Route::get('/operations/events/export/csv', [EventController::class, 'exportListCsv'])->name('event.export.csv')->middleware('permission:41');
    Route::get('/operations/events/export/pdf', [EventController::class, 'exportListPdf'])->name('event.export.pdf')->middleware('permission:41');
    Route::get('/operations/events/create', [EventController::class, 'create'])->name('event.create')->middleware('permission:15');
    Route::post('/operations/events', [EventController::class, 'store'])->name('event.store')->middleware('permission:15');
    Route::get('/operations/events/{code}', [EventController::class, 'show'])->name('event.show')->middleware('permission:0');
    Route::get('/operations/events/{code}/edit', [EventController::class, 'edit'])->name('event.edit')->middleware('permission:15');
    Route::put('/operations/events/{code}', [EventController::class, 'update'])->name('event.update')->middleware('permission:15');
    Route::delete('/operations/events/{code}', [EventController::class, 'destroy'])->name('event.destroy')->middleware('permission:19');
    Route::post('/operations/events/{code}/duplicate', [EventController::class, 'duplicate'])->name('event.duplicate')->middleware('permission:15');
    Route::post('/operations/events/{code}/notify/{action}', [EventController::class, 'notify'])->whereIn('action', ['enroll', 'closed', 'canceled'])->name('event.notify')->middleware('permission:15');
    // Victims, centres and interventions (#56): rights checked in VictimService.
    Route::prefix('/operations/events/{code}')->whereNumber('code')->middleware('permission:0')->group(function (): void {
        Route::get('/victims', [VictimController::class, 'index'])->name('victim.index');
        Route::get('/victims/create', [VictimController::class, 'create'])->name('victim.create');
        Route::post('/victims', [VictimController::class, 'store'])->name('victim.store');
        Route::get('/victims/scan', [VictimController::class, 'scan'])->name('victim.scan');
        Route::get('/cav/create', [VictimController::class, 'cavForm'])->name('victim.cav.create');
        Route::post('/cav', [VictimController::class, 'cavSave'])->name('victim.cav.store');
        Route::get('/cav/{cav}', [VictimController::class, 'cavForm'])->whereNumber('cav')->name('victim.cav.edit');
        Route::put('/cav/{cav}', [VictimController::class, 'cavSave'])->whereNumber('cav')->name('victim.cav.update');
        Route::delete('/cav/{cav}', [VictimController::class, 'cavDestroy'])->whereNumber('cav')->name('victim.cav.destroy');
        Route::get('/interventions/create', [VictimController::class, 'interventionForm'])->name('victim.intervention.create');
        Route::post('/interventions', [VictimController::class, 'interventionSave'])->name('victim.intervention.store');
        Route::get('/interventions/{intervention}', [VictimController::class, 'interventionForm'])->whereNumber('intervention')->name('victim.intervention.edit');
        Route::put('/interventions/{intervention}', [VictimController::class, 'interventionSave'])->whereNumber('intervention')->name('victim.intervention.update');
        Route::delete('/interventions/{intervention}', [VictimController::class, 'interventionDestroy'])->whereNumber('intervention')->name('victim.intervention.destroy');
    });
    Route::get('/operations/victims/{victim}', [VictimController::class, 'edit'])->whereNumber('victim')->name('victim.edit')->middleware('permission:0');
    Route::put('/operations/victims/{victim}', [VictimController::class, 'update'])->whereNumber('victim')->name('victim.update')->middleware('permission:0');
    Route::put('/operations/victims/{victim}/assessment/{page}', [VictimController::class, 'saveAssessment'])->whereNumber('victim')->whereIn('page', ['pse', 'pssp'])->name('victim.assessment')->middleware('permission:0');
    Route::delete('/operations/victims/{victim}', [VictimController::class, 'destroy'])->whereNumber('victim')->name('victim.destroy')->middleware('permission:0');
    // Maps: caching tile proxy and OpenStreetMap lookup (MapSourceService).
    Route::get('/maps/proxy/{source}/{rest}', [MapController::class, 'proxy'])->whereNumber('source')->where('rest', '.*')->name('maps.proxy')->middleware('permission:0');
    Route::get('/maps/lookup', [MapController::class, 'lookup'])->name('maps.lookup')->middleware(['permission:0', 'throttle:60,1']);
    // SITAC tactical board (#55): view 76 or managers; edit 15 / chiefs (checked in SitacService).
    Route::get('/operations/events/{code}/sitac', [SitacController::class, 'show'])->whereNumber('code')->name('event.sitac')->middleware('permission:0');
    Route::get('/operations/events/{code}/sitac/board', [SitacController::class, 'board'])->whereNumber('code')->name('event.sitac.board')->middleware('permission:0');
    Route::post('/operations/events/{code}/sitac', [SitacController::class, 'action'])->whereNumber('code')->name('event.sitac.action')->middleware(['permission:0', 'throttle:120,1']);
    Route::middleware(['permission:0', 'throttle:240,1'])->prefix('/operations/events/{code}/sitac')->whereNumber('code')->name('event.sitac.')->controller(SitacController::class)->group(function (): void {
        Route::post('/features', 'featureStore')->name('features.store');
        Route::patch('/features/{feature}', 'featureUpdate')->whereNumber('feature')->name('features.update');
        Route::delete('/features/{feature}', 'featureDestroy')->whereNumber('feature')->name('features.destroy');
        Route::post('/features/{feature}/restore', 'featureRestore')->whereNumber('feature')->name('features.restore');
        Route::get('/snapshots', 'snapshots')->name('snapshots');
        Route::post('/snapshots', 'snapshotStore')->name('snapshots.store');
        Route::get('/snapshots/{snapshot}', 'snapshotShow')->whereNumber('snapshot')->name('snapshots.show');
        Route::post('/print', 'print')->name('print');
    });
    // DPS sizing (#54): rights checked in the controller.
    Route::post('/operations/events/{code}/dps/preview', [EventDpsController::class, 'preview'])->whereNumber('code')->name('event.dps.preview')->middleware('permission:0');
    Route::put('/operations/events/{code}/dps', [EventDpsController::class, 'save'])->whereNumber('code')->name('event.dps.save')->middleware('permission:0');
    // Statistics and consumables of an activity (#123): rights checked in the controller.
    Route::put('/operations/events/{code}/statistics', [EventStatisticsController::class, 'saveStatistics'])->whereNumber('code')->name('event.statistics.save')->middleware('permission:0');
    Route::post('/operations/events/{code}/consumables', [EventStatisticsController::class, 'addConsumable'])->whereNumber('code')->name('event.consumable.store')->middleware('permission:0');
    Route::patch('/operations/events/{code}/consumables/{line}', [EventStatisticsController::class, 'updateConsumable'])->whereNumber(['code', 'line'])->name('event.consumable.update')->middleware('permission:0');
    Route::delete('/operations/events/{code}/consumables/{line}', [EventStatisticsController::class, 'removeConsumable'])->whereNumber(['code', 'line'])->name('event.consumable.destroy')->middleware('permission:0');
    // Opérations ▸ Main courante: the day logs (MC activities); rebuilt as one log per section and day in phase 5.
    Route::get('/operations/main-courante', [MainCouranteController::class, 'index'])->name('main-courante.index')->middleware(['permission:52', 'feature:main_courante']);
    Route::get('/operations/main-courante/history', [MainCouranteController::class, 'history'])->name('main-courante.history')->middleware(['permission:52', 'feature:main_courante']);
    Route::post('/operations/main-courante/entries', [MainCouranteController::class, 'store'])->name('main-courante.store')->middleware(['permission:52', 'feature:main_courante']);
    Route::post('/operations/main-courante/close', [MainCouranteController::class, 'close'])->name('main-courante.close')->middleware(['permission:52', 'feature:main_courante']);
    // Self-registration (permission 39 "S'inscrire"; rules in SelfRegistrationService).
    Route::post('/operations/events/{code}/registration', [SelfRegistrationController::class, 'store'])->whereNumber('code')->name('event.registration.store')->middleware('permission:39');
    Route::delete('/operations/events/{code}/registration', [SelfRegistrationController::class, 'destroy'])->whereNumber('code')->name('event.registration.destroy')->middleware('permission:0');
    // Participant management: inscription, fonction, équipe (permission 10 = inscrire)
    Route::post('/operations/events/{code}/participants', [EventController::class, 'participantStore'])->name('event.participant.store')->middleware('permission:10');
    Route::patch('/operations/events/{code}/participants/{pid}', [EventController::class, 'participantUpdate'])->name('event.participant.update')->middleware('permission:10');
    Route::patch('/operations/events/{code}/participants/{pid}/team', [EventController::class, 'participantTeam'])->name('event.participant.team')->middleware('permission:10');
    Route::delete('/operations/events/{code}/participants/{pid}', [EventController::class, 'participantDestroy'])->name('event.participant.destroy')->middleware('permission:10');
    // Équipes CRUD: teams within an event (permission 15 = gérer activité)
    Route::post('/operations/events/{code}/teams', [EventController::class, 'teamStore'])->name('event.team.store')->middleware('permission:15');
    Route::put('/operations/events/{code}/teams/{ee}', [EventController::class, 'teamUpdate'])->name('event.team.update')->middleware('permission:15');
    Route::delete('/operations/events/{code}/teams/{ee}', [EventController::class, 'teamDestroy'])->name('event.team.destroy')->middleware('permission:15');
    Route::post('/operations/events/{code}/teams/{ee}/participants', [EventController::class, 'teamAddParticipant'])->name('event.team.participant.add')->middleware('permission:10');
    Route::post('/operations/events/{code}/teams/{ee}/equipment', [EventController::class, 'teamAddEquipment'])->name('event.team.equipment.add')->middleware('permission:15');
    // Renforts: attach/detach reinforcement sub-events (permission 15)
    Route::post('/operations/events/{code}/reinforcements', [EventController::class, 'reinforcementAttach'])->name('event.reinforcement.attach')->middleware('permission:15');
    Route::delete('/operations/events/{code}/reinforcements/{reinforcement}', [EventController::class, 'reinforcementDetach'])->name('event.reinforcement.detach')->middleware('permission:15');
    // Véhicules: attach/detach vehicles (permission 15)
    Route::post('/operations/events/{code}/vehicles', [EventController::class, 'vehicleAttach'])->name('event.vehicle.attach')->middleware('permission:15');
    // Équipages: vehicle seats per shift (replaces save_piquet.php / automaticPiquet.php)
    Route::post('/operations/events/{code}/seats', [EventSeatController::class, 'assign'])->name('event.seat.assign')->middleware('permission:0');
    Route::post('/operations/events/{code}/seats/auto', [EventSeatController::class, 'auto'])->name('event.seat.auto')->middleware('permission:0');
    // Facturation (replaces evenement_facturation*.php / save_detail_facture.php); access checked in the controller
    // Training results (#119)
    Route::get('/operations/events/{code}/results', [TrainingResultController::class, 'show'])->whereNumber('code')->name('event.results')->middleware('permission:0');
    Route::put('/operations/events/{code}/results', [TrainingResultController::class, 'update'])->whereNumber('code')->name('event.results.update')->middleware('permission:0');
    // Convention (#14)
    Route::get('/operations/events/{code}/convention', [EventConventionController::class, 'show'])->whereNumber('code')->name('event.convention')->middleware('permission:0');
    Route::put('/operations/events/{code}/convention', [EventConventionController::class, 'update'])->whereNumber('code')->name('event.convention.update')->middleware('permission:0');
    Route::delete('/operations/events/{code}/convention', [EventConventionController::class, 'reset'])->whereNumber('code')->name('event.convention.reset')->middleware('permission:0');
    Route::get('/operations/events/{code}/documents/{kind}', [EventDocumentController::class, 'show'])->whereNumber('code')->where('kind', '[a-z-]+')->name('event.document')->middleware('permission:0');
    Route::get('/operations/events/{code}/convention/pdf-data', [EventConventionController::class, 'pdf'])->whereNumber('code')->name('event.convention.pdf')->middleware('permission:0');
    Route::get('/operations/events/{code}/billing', [EventBillingController::class, 'show'])->name('event.billing')->middleware(['permission:0', 'feature:client']);
    Route::patch('/operations/events/{code}/billing/{part}', [EventBillingController::class, 'savePart'])->whereIn('part', ['devis', 'facture', 'relance', 'paiement'])->name('event.billing.part')->middleware(['permission:0', 'feature:client']);
    Route::put('/operations/events/{code}/billing/lines/{type}', [EventBillingController::class, 'saveLines'])->whereIn('type', ['devis', 'facture'])->name('event.billing.lines')->middleware(['permission:0', 'feature:client']);
    Route::post('/operations/events/{code}/billing/copy', [EventBillingController::class, 'copyQuote'])->name('event.billing.copy')->middleware(['permission:0', 'feature:client']);
    Route::get('/operations/events/{code}/billing/pdf-data', [EventBillingController::class, 'pdfData'])->name('event.billing.pdf')->middleware(['permission:0', 'feature:client']);
    Route::delete('/operations/events/{code}/vehicles/{vehicle}', [EventController::class, 'vehicleDetach'])->name('event.vehicle.detach')->middleware('permission:15');
    // Matériel: assign/update-qty/detach equipment (permission 15)
    Route::post('/operations/events/{code}/equipment', [EventController::class, 'equipmentAttach'])->name('event.equipment.attach')->middleware('permission:15');
    Route::patch('/operations/events/{code}/equipment/{ma}', [EventController::class, 'equipmentUpdateQty'])->name('event.equipment.qty')->middleware('permission:15');
    Route::delete('/operations/events/{code}/equipment/{ma}', [EventController::class, 'equipmentDetach'])->name('event.equipment.detach')->middleware('permission:15');
    // Exports
    Route::get('/operations/events/{code}/export/participants', [EventController::class, 'exportParticipants'])->name('event.export.participants')->middleware('permission:0');
    Route::get('/operations/events/{code}/export/vehicles', [EventController::class, 'exportVehicles'])->name('event.export.vehicles')->middleware('permission:0');
    Route::get('/operations/events/{code}/ical', [EventController::class, 'exportIcal'])->name('event.ical')->middleware('permission:0');
    Route::get('/operations/events/{code}/trombinoscope', [EventController::class, 'trombinoscope'])->name('event.trombinoscope')->middleware('permission:0');
    // Event report: printable summary (replaces evenement_rapport.php); chef-or-15 gated in-controller
    Route::get('/operations/events/{code}/report', [EventController::class, 'report'])->name('event.report')->middleware('permission:0');
    // Required positions (postes requis)
    Route::post('/operations/events/{code}/required-positions', [EventController::class, 'storeRequiredPosition'])->name('event.required-position.store')->middleware('permission:15');
    Route::patch('/operations/events/{code}/required-positions/{psId}', [EventController::class, 'updateRequiredPosition'])->name('event.required-position.update')->middleware('permission:15');
    Route::delete('/operations/events/{code}/required-positions/{psId}', [EventController::class, 'destroyRequiredPosition'])->name('event.required-position.destroy')->middleware('permission:15');
    // Reinforcement request (demande de renfort)
    Route::get('/operations/events/{code}/renfort-request', [EventController::class, 'reinforcementRequest'])->name('event.renfort-request')->middleware('permission:0');
    Route::post('/operations/events/{code}/renfort-request', [EventController::class, 'reinforcementRequestUpdate'])->name('event.renfort-request.update')->middleware('permission:15');
    Route::post('/operations/events/{code}/renfort-request/transmit', [EventController::class, 'reinforcementTransmit'])->name('event.renfort-request.transmit')->middleware('permission:15');
    // Event options: option groups, options, dropdown choices (permission 15)
    Route::post('/operations/events/{code}/option-groups', [EventController::class, 'optionGroupStore'])->name('event.option-group.store')->middleware('permission:15');
    Route::patch('/operations/events/{code}/option-groups/{groupId}', [EventController::class, 'optionGroupUpdate'])->name('event.option-group.update')->middleware('permission:15');
    Route::delete('/operations/events/{code}/option-groups/{groupId}', [EventController::class, 'optionGroupDestroy'])->name('event.option-group.destroy')->middleware('permission:15');
    Route::post('/operations/events/{code}/options', [EventController::class, 'optionStore'])->name('event.option.store')->middleware('permission:15');
    Route::patch('/operations/events/{code}/options/{optionId}', [EventController::class, 'optionUpdate'])->name('event.option.update')->middleware('permission:15');
    Route::delete('/operations/events/{code}/options/{optionId}', [EventController::class, 'optionDestroy'])->name('event.option.destroy')->middleware('permission:15');
    Route::post('/operations/events/{code}/options/{optionId}/choices', [EventController::class, 'dropdownChoiceStore'])->name('event.option.choice.store')->middleware('permission:15');
    Route::delete('/operations/events/{code}/options/{optionId}/choices/{choiceId}', [EventController::class, 'dropdownChoiceDestroy'])->name('event.option.choice.destroy')->middleware('permission:15');
    // Participant choices (perm 15, event chef, or self: checked in controller)
    Route::post('/operations/events/{code}/participant-choices/{pid}', [EventController::class, 'participantChoicesSave'])->name('event.participant-choices.save');
    // Main courante (incident log)
    Route::post('/operations/events/{code}/log', [EventController::class, 'logStore'])->name('event.log.store')->middleware('permission:15');
    Route::patch('/operations/events/{code}/log/{logId}', [EventController::class, 'logUpdate'])->name('event.log.update')->middleware('permission:15');
    Route::delete('/operations/events/{code}/log/{logId}', [EventController::class, 'logDestroy'])->name('event.log.destroy')->middleware('permission:15');
    // Guard views: Garde du jour, then the Tableau de garde tabs Journée / Semaine / Mois / Tableau du mois.
    // /duty is the Journée board (route duty.day); the week is /duty/weekly.
    Route::get('/operations/duty/today', [DutyController::class, 'today'])->name('duty.today')->middleware('permission:61');
    Route::get('/operations/duty/weekly', [DutyController::class, 'index'])->name('duty.index')->middleware('permission:61');
    Route::get('/operations/duty', [DutyController::class, 'day'])->name('duty.day')->middleware('permission:61');
    // Magnetic boards: one magnet moved, saved at once (rights checked per place)
    Route::post('/operations/duty/board/move', [DutyBoardController::class, 'move'])->name('duty.board.move')->middleware('permission:61');
    Route::post('/operations/duty/monthly', [OnCallController::class, 'store'])->name('duty.on-call.store')->middleware('permission:26');
    Route::get('/operations/duty/monthly/{id}/edit', [OnCallController::class, 'edit'])->whereNumber('id')->name('duty.on-call.edit')->middleware('permission:26');
    Route::put('/operations/duty/monthly/{id}', [OnCallController::class, 'update'])->whereNumber('id')->name('duty.on-call.update')->middleware('permission:26');
    Route::delete('/operations/duty/monthly/{id}', [OnCallController::class, 'destroy'])->whereNumber('id')->name('duty.on-call.destroy')->middleware('permission:26');
    Route::get('/operations/duty/monthly', [DutyController::class, 'onCall'])->name('duty.on-call')->middleware('permission:52');
    Route::get('/operations/duty/monthly/print', [DutyController::class, 'printOnCall'])->name('duty.on-call.print')->middleware('permission:52');
    Route::get('/operations/duty/monthly/export/xls', [DutyController::class, 'exportOnCallXls'])->name('duty.on-call.export.xls')->middleware('permission:52');
    Route::get('/operations/duty/monthly/export/csv', [DutyController::class, 'exportOnCallCsv'])->name('duty.on-call.export.csv')->middleware('permission:52');
    Route::get('/operations/duty/monthly/export/pdf', [DutyController::class, 'exportOnCallPdf'])->name('duty.on-call.export.pdf')->middleware('permission:52');
    // Tableau de garde (replaces tableau_garde.php / _create / _status)
    Route::get('/operations/duty/staffing/{code}', [DutyStaffingController::class, 'edit'])->whereNumber('code')->name('duty.staffing')->middleware('permission:0');
    Route::post('/operations/duty/staffing/{code}', [DutyStaffingController::class, 'update'])->whereNumber('code')->name('duty.staffing.update')->middleware('permission:0');
    Route::get('/operations/duty/roster', [DutyRosterController::class, 'index'])->name('duty.roster')->middleware('permission:61');
    Route::post('/operations/duty/roster', [DutyRosterController::class, 'store'])->name('duty.roster.store')->middleware('permission:5');
    Route::post('/operations/duty/roster/publish', [DutyRosterController::class, 'publish'])->name('duty.roster.publish')->middleware('permission:5');
    Route::post('/operations/duty/roster/hide', [DutyRosterController::class, 'hide'])->name('duty.roster.hide')->middleware('permission:5');
    Route::post('/operations/duty/roster/fill', [DutyRosterController::class, 'fill'])->name('duty.roster.fill')->middleware('permission:6');
    Route::delete('/operations/duty/roster', [DutyRosterController::class, 'destroy'])->name('duty.roster.destroy')->middleware('permission:5');
    Route::get('/admin/references/duty-types', [DutyTypeController::class, 'index'])->name('duty.types.index')->middleware('permission:5');
    Route::post('/admin/references/duty-types', [DutyTypeController::class, 'store'])->name('duty.types.store')->middleware('permission:5');
    Route::patch('/admin/references/duty-types/{id}', [DutyTypeController::class, 'update'])->name('duty.types.update')->middleware('permission:5');
    Route::delete('/admin/references/duty-types/{id}', [DutyTypeController::class, 'destroy'])->name('duty.types.destroy')->middleware('permission:5');
    Route::get('/planning/absences', [UnavailabilityController::class, 'index'])->name('unavailability.index')->middleware(['permission:11', 'feature:disponibilites']);
    Route::get('/planning/absences/export/xls', [UnavailabilityController::class, 'exportXls'])->name('unavailability.export.xls')->middleware(['permission:11', 'feature:disponibilites']);
    Route::get('/planning/absences/export/csv', [UnavailabilityController::class, 'exportCsv'])->name('unavailability.export.csv')->middleware(['permission:11', 'feature:disponibilites']);
    Route::get('/planning/absences/export/pdf', [UnavailabilityController::class, 'exportPdf'])->name('unavailability.export.pdf')->middleware(['permission:11', 'feature:disponibilites']);
    Route::get('/planning/absences/create', [UnavailabilityController::class, 'create'])->name('unavailability.create')->middleware(['permission:11', 'feature:disponibilites']);
    Route::post('/planning/absences', [UnavailabilityController::class, 'store'])->name('unavailability.store')->middleware(['permission:11', 'feature:disponibilites']);
    Route::post('/planning/absences/{code}/decide', [UnavailabilityController::class, 'decide'])->name('unavailability.decide')->middleware(['permission:12', 'feature:disponibilites'])->whereNumber('code');
    Route::post('/planning/absences/{code}/cancel', [UnavailabilityController::class, 'cancel'])->name('unavailability.cancel')->middleware(['permission:11', 'feature:disponibilites'])->whereNumber('code');
    // Repos (régime de travail mixte): monthly Jour/Nuit half-day rest grid.
    Route::get('/planning/rest', [ReposController::class, 'index'])->name('repos.index')->middleware(['permission:11', 'feature:disponibilites']);
    Route::get('/planning/rest/pdf', [ReposController::class, 'pdf'])->name('repos.pdf')->middleware(['permission:11', 'feature:disponibilites']);
    Route::post('/planning/rest', [ReposController::class, 'save'])->name('repos.save')->middleware(['permission:0', 'feature:disponibilites']);
    Route::get('/planning/replacements/create', [ReplacementController::class, 'create'])->name('replacement.create')->middleware(['permission:41', 'feature:remplacements']);
    Route::post('/planning/replacements', [ReplacementController::class, 'store'])->name('replacement.store')->middleware(['permission:41', 'feature:remplacements']);
    Route::get('/planning/replacements/{id}', [ReplacementController::class, 'show'])->whereNumber('id')->name('replacement.show')->middleware(['permission:0', 'feature:remplacements']);
    Route::post('/planning/replacements/{id}/{action}', [ReplacementController::class, 'act'])->whereNumber('id')->whereIn('action', ['update', 'accept', 'refuse', 'approve', 'reject', 'delete'])->name('replacement.act')->middleware(['permission:0', 'feature:remplacements']);
    Route::get('/planning/replacements', [ReplacementController::class, 'index'])->name('replacement.index')->middleware(['permission:41', 'feature:remplacements']);
    Route::get('/planning/replacements/export/xls', [ReplacementController::class, 'exportXls'])->name('replacement.export.xls')->middleware(['permission:0', 'feature:remplacements']);
    Route::get('/planning/replacements/export/csv', [ReplacementController::class, 'exportCsv'])->name('replacement.export.csv')->middleware(['permission:0', 'feature:remplacements']);
    Route::get('/planning/replacements/export/pdf', [ReplacementController::class, 'exportPdf'])->name('replacement.export.pdf')->middleware(['permission:0', 'feature:remplacements']);
    Route::get('/planning/availability', [AvailabilityController::class, 'index'])->name('availability.index')->middleware(['permission:38', 'feature:disponibilites']);
    Route::post('/planning/availability/toggle', [AvailabilityController::class, 'toggle'])->name('availability.toggle')->middleware(['permission:38', 'feature:disponibilites']);
    Route::get('/planning/availability/print', [AvailabilityController::class, 'print'])->name('availability.print')->middleware(['permission:38', 'feature:disponibilites']);
    // Horaires de travail: weekly salaried-staff timesheet + validation workflow.
    Route::get('/planning/timesheet', [TimesheetController::class, 'index'])->name('timesheet.index')->middleware(['permission:0', 'feature:horaires']);
    Route::post('/planning/timesheet', [TimesheetController::class, 'save'])->name('timesheet.save')->middleware(['permission:0', 'feature:horaires']);
    Route::post('/planning/timesheet/submit', [TimesheetController::class, 'submit'])->name('timesheet.submit')->middleware(['permission:0', 'feature:horaires']);
    Route::post('/planning/timesheet/decide', [TimesheetController::class, 'decide'])->name('timesheet.decide')->middleware(['permission:13', 'feature:horaires']);
    Route::get('/planning/timesheet/print', [TimesheetController::class, 'print'])->name('timesheet.print')->middleware(['permission:0', 'feature:horaires']);
    Route::get('/admin/monitoring', [AdminController::class, 'monitoring'])->name('admin.monitoring')->middleware('permission:0');
    // Diagnostics: deliberately trigger an issue to verify the observability
    // pipeline (error tracking, error/performance canaux) end to end.
    Route::post('/admin/monitoring/simulate', [AdminController::class, 'simulateIssue'])->name('admin.monitoring.simulate')->middleware('permission:49');
    // Backup & restore
    Route::get('/admin/maintenance/backup', [BackupController::class, 'index'])->name('admin.backup')->middleware(['permission:14', 'tab-of:admin.maintenance,backup']);
    Route::post('/admin/backup', [BackupController::class, 'store'])->name('admin.backup.store')->middleware('permission:14');
    Route::get('/admin/backup/{filename}/download', [BackupController::class, 'download'])->name('admin.backup.download')->middleware('permission:14');
    Route::delete('/admin/backup/{filename}', [BackupController::class, 'destroy'])->name('admin.backup.destroy')->middleware('permission:14');
    Route::post('/admin/backup/restore', [BackupController::class, 'restore'])->name('admin.backup.restore')->middleware('permission:14');
    Route::patch('/admin/backup/settings', [BackupController::class, 'updateSettings'])->name('admin.backup.settings')->middleware('permission:14');
    // Maintenance (upgrade.php superseded by artisan migrate)
    Route::get('/admin/maintenance/general', [MaintenanceController::class, 'index'])->name('admin.maintenance.general')->middleware(['permission:14', 'tab-of:admin.maintenance,maintenance']);
    Tabs::page('/admin/maintenance', 'admin.maintenance', ['maintenance' => 'admin.maintenance.general', 'backup' => 'admin.backup'])->middleware('permission:14');
    Route::post('/admin/maintenance/clear-caches', [MaintenanceController::class, 'clearCaches'])->name('admin.maintenance.clear-caches')->middleware('permission:14');
    Route::post('/admin/maintenance/migrate', [MaintenanceController::class, 'migrate'])->name('admin.maintenance.migrate')->middleware('permission:14');
    Route::post('/admin/maintenance/optimize-db', [MaintenanceController::class, 'optimizeDatabase'])->name('admin.maintenance.optimize-db')->middleware('permission:14');
    Route::post('/admin/maintenance/prune-logs', [MaintenanceController::class, 'pruneLogs'])->name('admin.maintenance.prune-logs')->middleware('permission:14');
    Route::post('/admin/maintenance/telemetry', [MaintenanceController::class, 'sendTelemetry'])->name('admin.maintenance.telemetry')->middleware('permission:14');
    Route::get('/admin/security', [AdminController::class, 'security'])->name('admin.security')->middleware('permission:14');
    Route::patch('/admin/security/banner', [LoginBannerController::class, 'save'])->name('admin.security.banner.save')->middleware('permission:14');
    Route::get('/admin/security/politique/create', [AdminController::class, 'policyCreate'])->name('admin.policy.create')->middleware('permission:14');
    Route::post('/admin/security/politique', [AdminController::class, 'policyStore'])->name('admin.policy.store')->middleware('permission:14');
    Route::get('/admin/security/politique/{id}/edit', [AdminController::class, 'policyEdit'])->name('admin.policy.edit')->middleware('permission:14');
    Route::patch('/admin/security/politique/{id}', [AdminController::class, 'policyUpdate'])->name('admin.policy.update')->middleware('permission:14');
    Route::delete('/admin/security/politique/{id}', [AdminController::class, 'policyDestroy'])->name('admin.policy.destroy')->middleware('permission:14');
    Route::post('/admin/security/ldap', [AdminController::class, 'ldapStore'])->name('admin.ldap.store')->middleware('permission:14');
    Route::get('/admin/security/ldap/{id}/edit', [AdminController::class, 'ldapEdit'])->name('admin.ldap.edit')->middleware('permission:14');
    Route::patch('/admin/security/ldap/{id}', [AdminController::class, 'ldapUpdate'])->name('admin.ldap.update')->middleware('permission:14');
    Route::delete('/admin/security/ldap/{id}', [AdminController::class, 'ldapDestroy'])->name('admin.ldap.destroy')->middleware('permission:14');
    Route::post('/admin/security/ldap/{id}/test', [AdminController::class, 'ldapTest'])->name('admin.ldap.test')->middleware('permission:14');
    Route::post('/admin/security/ldap/{id}/attr', [AdminController::class, 'ldapAttrStore'])->name('admin.ldap.attr.store')->middleware('permission:14');
    Route::delete('/admin/security/ldap/{id}/attr/{attrId}', [AdminController::class, 'ldapAttrDestroy'])->name('admin.ldap.attr.destroy')->middleware('permission:14');
    Route::post('/admin/security/ldap/{id}/ou', [AdminController::class, 'ldapOuStore'])->name('admin.ldap.ou.store')->middleware('permission:14');
    Route::delete('/admin/security/ldap/{id}/ou/{ruleId}', [AdminController::class, 'ldapOuDestroy'])->name('admin.ldap.ou.destroy')->middleware('permission:14');
    Route::post('/admin/security/network/test-hibp', [AdminController::class, 'testHibp'])->name('admin.network.test-hibp')->middleware('permission:14');
    // Security hardening (Renforcement): CSP/HSTS, auth throttling, upload safety.
    // Toggle/value rows save via the generic admin.settings.save endpoint (per-row,
    // keyed by configuration ID), exactly like the other security tabs.
    Route::post('/admin/security/hardening/test-clamav', [AdminController::class, 'testClamav'])->name('admin.security.test-clamav')->middleware('permission:14');
    // Map sources (Configuration ▸ Localisation).
    Route::middleware('permission:14')->prefix('/admin/maps')->name('admin.maps.')->controller(MapSourceController::class)->group(function (): void {
        Route::post('/sources', 'store')->name('store');
        Route::patch('/sources/{source}', 'update')->whereNumber('source')->name('update');
        Route::delete('/sources/{source}', 'destroy')->whereNumber('source')->name('destroy');
        Route::post('/sources/{source}/move', 'move')->whereNumber('source')->name('move');
        Route::delete('/cache', 'clearCache')->name('cache');
    });
    Route::get('/admin/settings', [AdminController::class, 'settings'])->name('admin.settings')->middleware('permission:14');
    // Modèles de documents: conventions (permission 14) and diplomas (54), checked in the controllers.
    Route::get('/admin/document-templates', [DocumentTemplateController::class, 'index'])->name('admin.document-templates.index')->middleware('permission:0');
    Route::middleware('permission:54')->prefix('/admin/document-templates/diplomas')->name('admin.diplomas')->controller(DiplomaController::class)->group(function (): void {
        Route::get('/', 'edit');
        Route::put('/{ps}', 'update')->whereNumber('ps')->name('.update');
        Route::post('/{ps}/reset', 'reset')->whereNumber('ps')->name('.reset');
        Route::post('/{ps}/background', 'backgroundStore')->whereNumber('ps')->name('.background.store');
        Route::delete('/{ps}/background', 'backgroundDestroy')->whereNumber('ps')->name('.background.destroy');
    });
    Route::get('/admin/document-templates/diplomas/{ps}/background', [DiplomaController::class, 'background'])->whereNumber('ps')->name('admin.diplomas.background')->middleware('permission:0');
    Route::middleware('permission:14')->prefix('/admin/document-templates')->name('admin.document-templates.')->controller(DocumentTemplateController::class)->group(function (): void {
        Route::get('/{key}', 'edit')->name('edit');
        Route::put('/{key}', 'update')->name('update');
        Route::post('/{key}/reset', 'reset')->name('reset');
    });
    Route::get('/admin/notifications/settings', [AdminController::class, 'notifications'])->name('admin.notifications.settings')->middleware(['permission:14', 'tab-of:admin.notifications,settings']);
    Tabs::page('/admin/notifications', 'admin.notifications', ['settings' => 'admin.notifications.settings', 'notifications' => 'admin.notifications.list',
        'templates' => 'admin.notifications.templates', 'layout' => 'admin.notifications.layout', 'queue' => 'admin.notifications.queue'])->middleware('permission:14');
    // Notification engine (#116): notifications, templates, layout, mail queue.
    Route::middleware('permission:14')->prefix('/admin/notifications')->name('admin.notifications.')->controller(NotificationAdminController::class)->group(function (): void {
        Route::get('/list', 'index')->name('list')->middleware('tab-of:admin.notifications,notifications');
        Route::get('/list/create', 'create')->name('create');
        Route::post('/list', 'store')->name('store');
        Route::get('/list/{id}/edit', 'edit')->whereNumber('id')->name('edit');
        Route::put('/list/{id}', 'update')->whereNumber('id')->name('update');
        Route::patch('/list/{id}/toggle', 'toggle')->whereNumber('id')->name('toggle');
        Route::post('/list/{id}/reset', 'reset')->whereNumber('id')->name('reset');
        Route::delete('/list/{id}', 'destroy')->whereNumber('id')->name('destroy');
        Route::get('/templates', 'templates')->name('templates')->middleware('tab-of:admin.notifications,templates');
        Route::get('/templates/create', 'templateCreate')->name('templates.create');
        Route::post('/templates', 'templateStore')->name('templates.store');
        Route::get('/templates/{id}/edit', 'templateEdit')->whereNumber('id')->name('templates.edit');
        Route::put('/templates/{id}', 'templateUpdate')->whereNumber('id')->name('templates.update');
        Route::delete('/templates/{id}', 'templateDestroy')->whereNumber('id')->name('templates.destroy');
        Route::post('/preview', 'preview')->name('preview');
        Route::get('/layout', 'layout')->name('layout')->middleware('tab-of:admin.notifications,layout');
        Route::put('/layout', 'layoutUpdate')->name('layout.update');
        Route::get('/queue', 'queue')->name('queue')->middleware('tab-of:admin.notifications,queue');
        Route::get('/queue/{id}', 'queueShow')->whereNumber('id')->name('queue.show');
        Route::post('/queue/{id}/retry', 'queueRetry')->whereNumber('id')->name('queue.retry');
        Route::post('/queue/retry-failed', 'queueRetryFailed')->name('queue.retry-failed');
        Route::post('/queue/purge', 'queuePurge')->name('queue.purge');
    });
    Route::patch('/admin/settings/{id}', [AdminController::class, 'saveSetting'])->name('admin.settings.save')->middleware('permission:14');
    Route::post('/admin/settings/{id}/upload', [AdminController::class, 'uploadSetting'])->name('admin.settings.upload')->middleware('permission:14');
    Route::delete('/admin/settings/{id}/file', [AdminController::class, 'deleteSetting'])->name('admin.settings.delete-file')->middleware('permission:14');

    // ── First-run setup wizard + organisation-type management (perm 14) ────────
    Route::get('/setup', [SetupController::class, 'show'])->name('setup.show')->middleware('permission:14');
    Route::post('/setup', [SetupController::class, 'store'])->name('setup.store')->middleware('permission:14');
    Route::get('/admin/organisation-type', [SetupController::class, 'editOrgType'])->name('setup.org-type')->middleware('permission:14');
    Route::patch('/admin/organisation-type', [SetupController::class, 'updateOrgType'])->name('setup.org-type.update')->middleware('permission:14');
    Route::post('/admin/organisation-type/reset-roles', [SetupController::class, 'resetRoles'])->name('setup.org-type.reset-roles')->middleware('permission:14');
    Route::post('/admin/organisation-type/delete-custom-roles', [SetupController::class, 'deleteCustomRoles'])->name('setup.org-type.delete-custom-roles')->middleware('permission:14');

    // ── Fonctionnalités & Modules : unified feature registry (ob_feature) ──────
    Route::get('/admin/features', [FeatureController::class, 'index'])->name('admin.features')->middleware('permission:14');
    Route::patch('/admin/features/{feature}', [FeatureController::class, 'toggle'])->name('admin.features.toggle')->middleware('permission:14');

    // ── Plugins : community plugin marketplace (WIP placeholder) ──────────────
    Route::middleware('permission:14')->group(function () {
        Route::get('/admin/plugins', [PluginController::class, 'index'])->name('admin.plugins');
        Route::post('/admin/plugins/{slug}/install', [PluginController::class, 'install'])->name('admin.plugins.install')->where('slug', '[a-z0-9-]+');
        Route::post('/admin/plugins/{slug}/enable', [PluginController::class, 'enable'])->name('admin.plugins.enable')->where('slug', '[a-z0-9-]+');
        Route::post('/admin/plugins/{slug}/disable', [PluginController::class, 'disable'])->name('admin.plugins.disable')->where('slug', '[a-z0-9-]+');
        Route::delete('/admin/plugins/{slug}', [PluginController::class, 'uninstall'])->name('admin.plugins.uninstall')->where('slug', '[a-z0-9-]+');
        Route::post('/admin/plugins/registries', [PluginController::class, 'storeRegistry'])->name('admin.plugins.registries.store');
        Route::post('/admin/plugins/registries/{registry}/toggle', [PluginController::class, 'toggleRegistry'])->name('admin.plugins.registries.toggle');
        Route::delete('/admin/plugins/registries/{registry}', [PluginController::class, 'destroyRegistry'])->name('admin.plugins.registries.destroy');
    });

    // ── Paramétrage : reference table CRUD ────────────────────────────────────
    Route::get('/admin/references', [ReferenceController::class, 'index'])->name('admin.references')->middleware('permission:0');
    // Type événement
    Route::get('/admin/references/event-type', [ReferenceController::class, 'eventTypeIndex'])->name('admin.references.event-type')->middleware('permission:5');
    Route::post('/admin/references/event-type', [ReferenceController::class, 'eventTypeStore'])->name('admin.references.event-type.store')->middleware('permission:5');
    Route::patch('/admin/references/event-type/{code}', [ReferenceController::class, 'eventTypeUpdate'])->name('admin.references.event-type.update')->middleware('permission:5');
    Route::get('/admin/references/event-type/{code}/statistics', [EventTypeStatisticsController::class, 'edit'])->name('admin.references.event-type.statistics')->middleware('permission:5');
    Route::post('/admin/references/event-type/{code}/statistics', [EventTypeStatisticsController::class, 'store'])->name('admin.references.event-type.statistics.store')->middleware('permission:5');
    Route::put('/admin/references/event-type/{code}/statistics', [EventTypeStatisticsController::class, 'update'])->name('admin.references.event-type.statistics.update')->middleware('permission:5');
    Route::delete('/admin/references/event-type/{code}/statistics', [EventTypeStatisticsController::class, 'destroy'])->name('admin.references.event-type.statistics.destroy')->middleware('permission:5');
    Route::delete('/admin/references/event-type/{code}', [ReferenceController::class, 'eventTypeDestroy'])->name('admin.references.event-type.destroy')->middleware('permission:5');
    // Type participation
    Route::get('/admin/references/participation-type', [ReferenceController::class, 'participationTypeIndex'])->name('admin.references.participation-type')->middleware('permission:5');
    Route::post('/admin/references/participation-type', [ReferenceController::class, 'participationTypeStore'])->name('admin.references.participation-type.store')->middleware('permission:5');
    Route::patch('/admin/references/participation-type/{id}', [ReferenceController::class, 'participationTypeUpdate'])->name('admin.references.participation-type.update')->middleware('permission:5');
    Route::delete('/admin/references/participation-type/{id}', [ReferenceController::class, 'participationTypeDestroy'])->name('admin.references.participation-type.destroy')->middleware('permission:5');
    // Type matériel
    Route::get('/admin/references/equipment-type', [ReferenceController::class, 'equipmentTypeIndex'])->name('admin.references.equipment-type')->middleware('permission:5');
    Route::post('/admin/references/equipment-type', [ReferenceController::class, 'equipmentTypeStore'])->name('admin.references.equipment-type.store')->middleware('permission:5');
    Route::patch('/admin/references/equipment-type/{id}', [ReferenceController::class, 'equipmentTypeUpdate'])->name('admin.references.equipment-type.update')->middleware('permission:5');
    Route::delete('/admin/references/equipment-type/{id}', [ReferenceController::class, 'equipmentTypeDestroy'])->name('admin.references.equipment-type.destroy')->middleware('permission:5');
    // Catégorie matériel
    Route::get('/admin/references/equipment-category', [ReferenceController::class, 'equipmentCategoryIndex'])->name('admin.references.equipment-category')->middleware('permission:5');
    Route::post('/admin/references/equipment-category', [ReferenceController::class, 'equipmentCategoryStore'])->name('admin.references.equipment-category.store')->middleware('permission:5');
    Route::patch('/admin/references/equipment-category/{usage}', [ReferenceController::class, 'equipmentCategoryUpdate'])->name('admin.references.equipment-category.update')->middleware('permission:5');
    Route::delete('/admin/references/equipment-category/{usage}', [ReferenceController::class, 'equipmentCategoryDestroy'])->name('admin.references.equipment-category.destroy')->middleware('permission:5');
    // Type consommable
    Route::get('/admin/references/consumable-type', [ReferenceController::class, 'consumableTypeIndex'])->name('admin.references.consumable-type')->middleware('permission:5');
    Route::post('/admin/references/consumable-type', [ReferenceController::class, 'consumableTypeStore'])->name('admin.references.consumable-type.store')->middleware('permission:5');
    Route::patch('/admin/references/consumable-type/{id}', [ReferenceController::class, 'consumableTypeUpdate'])->name('admin.references.consumable-type.update')->middleware('permission:5');
    Route::delete('/admin/references/consumable-type/{id}', [ReferenceController::class, 'consumableTypeDestroy'])->name('admin.references.consumable-type.destroy')->middleware('permission:5');
    // Catégorie consommable
    Route::get('/admin/references/consumable-category', [ReferenceController::class, 'consumableCategoryIndex'])->name('admin.references.consumable-category')->middleware('permission:5');
    Route::post('/admin/references/consumable-category', [ReferenceController::class, 'consumableCategoryStore'])->name('admin.references.consumable-category.store')->middleware('permission:5');
    Route::patch('/admin/references/consumable-category/{code}', [ReferenceController::class, 'consumableCategoryUpdate'])->name('admin.references.consumable-category.update')->middleware('permission:5');
    Route::delete('/admin/references/consumable-category/{code}', [ReferenceController::class, 'consumableCategoryDestroy'])->name('admin.references.consumable-category.destroy')->middleware('permission:5');
    // Type véhicule
    Route::get('/admin/references/vehicle-type', [ReferenceController::class, 'vehicleTypeIndex'])->name('admin.references.vehicle-type')->middleware('permission:5');
    Route::post('/admin/references/vehicle-type', [ReferenceController::class, 'vehicleTypeStore'])->name('admin.references.vehicle-type.store')->middleware('permission:5');
    Route::patch('/admin/references/vehicle-type/{code}', [ReferenceController::class, 'vehicleTypeUpdate'])->name('admin.references.vehicle-type.update')->middleware('permission:5');
    Route::delete('/admin/references/vehicle-type/{code}', [ReferenceController::class, 'vehicleTypeDestroy'])->name('admin.references.vehicle-type.destroy')->middleware('permission:5');
    Route::put('/admin/references/vehicle-type/{code}/roles', [ReferenceController::class, 'vehicleTypeRoles'])->name('admin.references.vehicle-type.roles')->middleware('permission:5');
    // Permissions: full ACL: section ceilings + group/role grants + per-user overrides
    Route::get('/admin/permissions', [PermissionController::class, 'index'])->name('admin.permissions')->middleware('permission:9');
    Route::post('/admin/permissions/grant', [PermissionController::class, 'setGrant'])->name('admin.permissions.grant.set')->middleware('permission:9');
    Route::post('/admin/permissions/override', [PermissionController::class, 'setUserGrant'])->name('admin.permissions.user.set')->middleware('permission:9');
    Route::post('/admin/permissions/ceiling', [PermissionController::class, 'toggleCeiling'])->name('admin.permissions.ceiling.toggle')->middleware('permission:9');
    Route::post('/admin/permissions/group', [PermissionController::class, 'groupStore'])->name('admin.permissions.group.store')->middleware('permission:9');
    Route::patch('/admin/permissions/group/{gpId}', [PermissionController::class, 'groupUpdate'])->name('admin.permissions.group.update')->middleware('permission:9');
    Route::delete('/admin/permissions/group/{gpId}', [PermissionController::class, 'groupDestroy'])->name('admin.permissions.group.destroy')->middleware('permission:9');
    Route::get('/admin/permissions/group/{gpId}/export', [PermissionController::class, 'exportGroup'])->name('admin.permissions.group.export')->middleware('permission:9');
    // Active section / role context switch (navbar)
    Route::get('/context/section', [ContextController::class, 'section'])->name('context.section')->middleware('permission:0');
    Route::get('/context/role', [ContextController::class, 'role'])->name('context.role')->middleware('permission:0');
    // User-facing "Mes droits" (effective permissions preview)
    Route::get('/account/permissions', [MyPermissionsController::class, 'index'])->name('my-permissions')->middleware('permission:0');
    // Vehicle function types
    Route::get('/admin/references/vehicle-function', [ReferenceController::class, 'vehicleFunctionIndex'])->name('admin.references.vehicle-function')->middleware('permission:5');
    Route::post('/admin/references/vehicle-function', [ReferenceController::class, 'vehicleFunctionStore'])->name('admin.references.vehicle-function.store')->middleware('permission:5');
    Route::patch('/admin/references/vehicle-function/{id}', [ReferenceController::class, 'vehicleFunctionUpdate'])->name('admin.references.vehicle-function.update')->middleware('permission:5');
    Route::delete('/admin/references/vehicle-function/{id}', [ReferenceController::class, 'vehicleFunctionDestroy'])->name('admin.references.vehicle-function.destroy')->middleware('permission:5');
    // Grade categories
    Route::get('/admin/references/grade-category', [ReferenceController::class, 'gradeCategoryIndex'])->name('admin.references.grade-category')->middleware('permission:5', 'feature:grades');
    Route::post('/admin/references/grade-category', [ReferenceController::class, 'gradeCategoryStore'])->name('admin.references.grade-category.store')->middleware('permission:5', 'feature:grades');
    Route::patch('/admin/references/grade-category/{code}', [ReferenceController::class, 'gradeCategoryUpdate'])->name('admin.references.grade-category.update')->middleware('permission:5', 'feature:grades');
    Route::delete('/admin/references/grade-category/{code}', [ReferenceController::class, 'gradeCategoryDestroy'])->name('admin.references.grade-category.destroy')->middleware('permission:5', 'feature:grades');
    // Grade icons
    Route::get('/admin/references/grade', [ReferenceController::class, 'gradeIndex'])->name('admin.references.grade')->middleware('permission:5', 'feature:grades');
    Route::post('/admin/references/grade', [ReferenceController::class, 'gradeStore'])->name('admin.references.grade.store')->middleware('permission:5', 'feature:grades');
    Route::post('/admin/references/grade/reorder', [ReferenceController::class, 'gradeReorder'])->name('admin.references.grade.reorder')->middleware('permission:5', 'feature:grades');
    Route::patch('/admin/references/grade/{grade}', [ReferenceController::class, 'gradeUpdate'])->name('admin.references.grade.update')->middleware('permission:5', 'feature:grades');
    Route::delete('/admin/references/grade/{grade}', [ReferenceController::class, 'gradeDestroy'])->name('admin.references.grade.destroy')->middleware('permission:5', 'feature:grades');
    Route::post('/admin/references/grade/{grade}/icon', [ReferenceController::class, 'gradeIconUpload'])->name('admin.references.grade.icon.upload')->middleware('permission:5', 'feature:grades');
    Route::delete('/admin/references/grade/{grade}/icon', [ReferenceController::class, 'gradeIconDestroy'])->name('admin.references.grade.icon.destroy')->middleware('permission:5', 'feature:grades');
    // Equipe (competence group) and Poste (position/competence definition)
    Route::get('/admin/references/team', [ReferenceController::class, 'teamIndex'])->name('admin.references.team')->middleware('permission:18');
    Route::post('/admin/references/team', [ReferenceController::class, 'teamStore'])->name('admin.references.team.store')->middleware('permission:18');
    Route::patch('/admin/references/team/{id}', [ReferenceController::class, 'teamUpdate'])->name('admin.references.team.update')->middleware('permission:18');
    Route::delete('/admin/references/team/{id}', [ReferenceController::class, 'teamDestroy'])->name('admin.references.team.destroy')->middleware('permission:18');
    Route::get('/admin/references/position', [ReferenceController::class, 'positionIndex'])->name('admin.references.position')->middleware('permission:18');
    Route::post('/admin/references/position', [ReferenceController::class, 'positionStore'])->name('admin.references.position.store')->middleware('permission:18');
    Route::patch('/admin/references/position/{id}', [ReferenceController::class, 'positionUpdate'])->name('admin.references.position.update')->middleware('permission:18');
    Route::delete('/admin/references/position/{id}', [ReferenceController::class, 'positionDestroy'])->name('admin.references.position.destroy')->middleware('permission:18');
    // Contact types (contact handles referential)
    // Diplomas (#8): editor under Modèles de documents; printing
    Route::get('/operations/events/{code}/diplomas/{mode}', [DiplomaController::class, 'print'])->whereNumber('code')->whereIn('mode', ['numbered', 'preprinted', 'full', 'preview'])->name('event.diplomas')->middleware('permission:0');
    Route::get('/personnel/{personnel}/diplomas/{code}', [DiplomaController::class, 'duplicata'])->whereNumber('personnel')->whereNumber('code')->name('personnel.diploma')->middleware('permission:0');

    Route::get('/admin/references/expense-type', [ExpenseTypeController::class, 'index'])->name('admin.references.expense-type')->middleware('permission:5');
    Route::post('/admin/references/expense-type', [ExpenseTypeController::class, 'store'])->name('admin.references.expense-type.store')->middleware('permission:5');
    Route::patch('/admin/references/expense-type/{code}', [ExpenseTypeController::class, 'update'])->name('admin.references.expense-type.update')->middleware('permission:5');
    Route::delete('/admin/references/expense-type/{code}', [ExpenseTypeController::class, 'destroy'])->name('admin.references.expense-type.destroy')->middleware('permission:5');

    Route::get('/admin/references/contact-type', [ReferenceController::class, 'contactTypeIndex'])->name('admin.references.contact-type')->middleware('permission:5');
    Route::post('/admin/references/contact-type', [ReferenceController::class, 'contactTypeStore'])->name('admin.references.contact-type.store')->middleware('permission:5');
    Route::patch('/admin/references/contact-type/{id}', [ReferenceController::class, 'contactTypeUpdate'])->name('admin.references.contact-type.update')->middleware('permission:5');
    Route::delete('/admin/references/contact-type/{id}', [ReferenceController::class, 'contactTypeDestroy'])->name('admin.references.contact-type.destroy')->middleware('permission:5');
    Route::get('/admin/references/custom-field', [CustomFieldController::class, 'index'])->name('admin.references.custom-field')->middleware('permission:5');
    Route::post('/admin/references/custom-field', [CustomFieldController::class, 'store'])->name('admin.references.custom-field.store')->middleware('permission:5');
    Route::patch('/admin/references/custom-field/{id}', [CustomFieldController::class, 'update'])->name('admin.references.custom-field.update')->middleware('permission:5');
    Route::delete('/admin/references/custom-field/{id}', [CustomFieldController::class, 'destroy'])->name('admin.references.custom-field.destroy')->middleware('permission:5');
    // Competence hierarchy (poste_hierarchie)
    Route::get('/admin/references/competence-hierarchy', [ReferenceController::class, 'competenceHierarchyIndex'])->name('admin.references.competence-hierarchy')->middleware('permission:18');
    Route::post('/admin/references/competence-hierarchy', [ReferenceController::class, 'competenceHierarchyStore'])->name('admin.references.competence-hierarchy.store')->middleware('permission:18');
    Route::post('/admin/references/competence-hierarchy/{code}/members', [ReferenceController::class, 'competenceHierarchyMemberAdd'])->name('admin.references.competence-hierarchy.member.add')->middleware('permission:18');
    Route::delete('/admin/references/competence-hierarchy/{code}/members/{psId}', [ReferenceController::class, 'competenceHierarchyMemberRemove'])->name('admin.references.competence-hierarchy.member.remove')->middleware('permission:18');
    Route::patch('/admin/references/competence-hierarchy/{code}', [ReferenceController::class, 'competenceHierarchyUpdate'])->name('admin.references.competence-hierarchy.update')->middleware('permission:18');
    Route::delete('/admin/references/competence-hierarchy/{code}', [ReferenceController::class, 'competenceHierarchyDestroy'])->name('admin.references.competence-hierarchy.destroy')->middleware('permission:18');
    Route::middleware('feature:cotisations')->group(function () {
        Route::get('/personnel/dues', [DuesController::class, 'index'])->name('dues.index')->middleware('permission:53');
        Route::post('/personnel/dues/rows', [DuesController::class, 'saveRows'])->name('dues.rows')->middleware('permission:53');
        Route::post('/personnel/dues/debits', [DuesController::class, 'recordDebits'])->name('dues.debits')->middleware('permission:53');
        Route::get('/personnel/dues/export', [DuesController::class, 'export'])->name('dues.export')->middleware('permission:53');
        Route::get('/personnel/dues/export/csv', [DuesController::class, 'exportCsv'])->name('dues.export.csv')->middleware('permission:53');
        Route::get('/personnel/dues/export/pdf', [DuesController::class, 'exportPdf'])->name('dues.export.pdf')->middleware('permission:53');
        Route::get('/personnel/dues/sepa', [DuesController::class, 'sepa'])->name('dues.sepa')->middleware('permission:53');
        Route::post('/personnel/dues/sepa/{kind}', [DuesController::class, 'sepaDownload'])->name('dues.sepa.download')
            ->whereIn('kind', ['debit', 'transfer'])->middleware('permission:53');
    });
    // Calendrier: shared calendar (activities + absences), multi-person for managers.
    Route::get('/planning/calendar', [PlanningController::class, 'index'])->name('planning.index')->middleware('permission:0');
    Route::get('/planning/calendar/events', [PlanningController::class, 'events'])->name('planning.events')->middleware('permission:0');
    Route::get('/planning/calendar/print', [PlanningController::class, 'print'])->name('planning.print')->middleware('permission:0');
    // Planning exports: monthly personnel × days matrix (managers only).
    Route::get('/planning/calendar/export/xls', [PlanningController::class, 'exportXls'])->name('planning.export.xls')->middleware('permission:56');
    Route::get('/planning/calendar/export/csv', [PlanningController::class, 'exportCsv'])->name('planning.export.csv')->middleware('permission:56');
    Route::middleware('feature:vehicules')->group(function () {
        Route::get('/logistics/vehicles', [VehicleController::class, 'index'])->name('vehicle.index')->middleware('permission:42');
        // List exports (static segments before the {vehicle} wildcard).
        Route::get('/logistics/vehicles/export/xls', [VehicleController::class, 'exportXls'])->name('vehicle.export.xls')->middleware('permission:42');
        Route::get('/logistics/vehicles/export/csv', [VehicleController::class, 'exportCsv'])->name('vehicle.export.csv')->middleware('permission:42');
        Route::get('/logistics/vehicles/export/pdf', [VehicleController::class, 'exportPdf'])->name('vehicle.export.pdf')->middleware('permission:42');
        Route::get('/logistics/vehicles/create', [VehicleController::class, 'create'])->name('vehicle.create')->middleware('permission:17');
        Route::post('/logistics/vehicles', [VehicleController::class, 'store'])->name('vehicle.store')->middleware('permission:17');
        Route::get('/logistics/vehicles/{vehicule}', [VehicleController::class, 'show'])->name('vehicle.show')->middleware('permission:42');
        Route::post('/logistics/vehicles/{vehicule}/key', [VehicleKeyController::class, 'move'])->name('vehicle.key')->middleware('permission:42');
        Route::get('/logistics/vehicles/{vehicule}/edit', [VehicleController::class, 'edit'])->name('vehicle.edit')->middleware('permission:17');
        Route::put('/logistics/vehicles/{vehicule}', [VehicleController::class, 'update'])->name('vehicle.update')->middleware('permission:17');
        Route::delete('/logistics/vehicles/{vehicule}', [VehicleController::class, 'destroy'])->name('vehicle.destroy')->middleware('permission:19');
        Route::post('/logistics/vehicles/{vehicule}/equipment', [VehicleController::class, 'equipmentAttach'])->name('vehicle.equipment.attach')->middleware('permission:17');
        Route::delete('/logistics/vehicles/{vehicule}/equipment/{maId}', [VehicleController::class, 'equipmentDetach'])->name('vehicle.equipment.detach')->middleware('permission:17');
    });
    Route::get('/logistics/equipment', [EquipmentController::class, 'index'])->name('equipment.index')->middleware(['permission:42', 'feature:materiel']);
    Route::get('/logistics/equipment/export/xls', [EquipmentController::class, 'exportXls'])->name('equipment.export.xls')->middleware(['permission:42', 'feature:materiel']);
    Route::get('/logistics/equipment/export/csv', [EquipmentController::class, 'exportCsv'])->name('equipment.export.csv')->middleware(['permission:42', 'feature:materiel']);
    Route::get('/logistics/equipment/export/pdf', [EquipmentController::class, 'exportPdf'])->name('equipment.export.pdf')->middleware(['permission:42', 'feature:materiel']);
    Route::get('/logistics/equipment/create', [EquipmentController::class, 'create'])->name('equipment.create')->middleware(['permission:70', 'feature:materiel']);
    Route::post('/logistics/equipment', [EquipmentController::class, 'store'])->name('equipment.store')->middleware(['permission:70', 'feature:materiel']);
    Route::get('/logistics/equipment/{id}', [EquipmentController::class, 'edit'])->whereNumber('id')->name('equipment.edit')->middleware(['permission:42', 'feature:materiel']);
    Route::put('/logistics/equipment/{id}', [EquipmentController::class, 'update'])->whereNumber('id')->name('equipment.update')->middleware(['permission:70', 'feature:materiel']);
    Route::delete('/logistics/equipment/{id}', [EquipmentController::class, 'destroy'])->whereNumber('id')->name('equipment.destroy')->middleware(['permission:70', 'feature:materiel']);
    Route::delete('/logistics/equipment/{id}/lot/{kind}/{child}', [EquipmentController::class, 'removeFromLot'])->whereNumber(['id', 'child'])->whereIn('kind', ['item', 'consumable'])->name('equipment.lot.remove')->middleware(['permission:70', 'feature:materiel']);
    Route::get('/logistics/consumables', [ConsumableController::class, 'index'])->name('consumable.index')->middleware(['permission:42', 'feature:consommables']);
    Route::get('/logistics/consumables/export/xls', [ConsumableController::class, 'exportXls'])->name('consumable.export.xls')->middleware(['permission:42', 'feature:consommables']);
    Route::get('/logistics/consumables/export/csv', [ConsumableController::class, 'exportCsv'])->name('consumable.export.csv')->middleware(['permission:42', 'feature:consommables']);
    Route::get('/logistics/consumables/export/pdf', [ConsumableController::class, 'exportPdf'])->name('consumable.export.pdf')->middleware(['permission:42', 'feature:consommables']);
    Route::get('/logistics/consumables/create', [ConsumableController::class, 'create'])->name('consumable.create')->middleware(['permission:71', 'feature:consommables']);
    Route::post('/logistics/consumables', [ConsumableController::class, 'store'])->name('consumable.store')->middleware(['permission:71', 'feature:consommables']);
    Route::get('/logistics/consumables/{id}', [ConsumableController::class, 'edit'])->whereNumber('id')->name('consumable.edit')->middleware(['permission:42', 'feature:consommables']);
    Route::put('/logistics/consumables/{id}', [ConsumableController::class, 'update'])->whereNumber('id')->name('consumable.update')->middleware(['permission:71', 'feature:consommables']);
    Route::delete('/logistics/consumables/{id}', [ConsumableController::class, 'destroy'])->whereNumber('id')->name('consumable.destroy')->middleware(['permission:71', 'feature:consommables']);
    Route::get('/documents', [DocumentController::class, 'index'])->name('document.index')->middleware('permission:44');
    Route::get('/documents/{document}/download', [DocumentController::class, 'download'])->name('document.download')->middleware('permission:44');
    Route::post('/documents/{document}/move', [DocumentController::class, 'move'])->name('document.move')->middleware('permission:44');
    Route::get('/documents/export/{format}', [DocumentController::class, 'export'])->name('document.export')->middleware('permission:44');
    // Per-object ACL ("Partager"): entry needs library access (44); the SHARE
    // right (or permission 47) is enforced in the controller.
    Route::get('/documents/acl/{type}/{id}', [DocumentAclController::class, 'show'])->name('document.acl')->middleware('permission:44')->whereIn('type', ['folder', 'document']);
    Route::post('/documents/acl/{type}/{id}', [DocumentAclController::class, 'store'])->name('document.acl.store')->middleware('permission:44')->whereIn('type', ['folder', 'document']);
    Route::delete('/documents/acl/ace/{ace}', [DocumentAclController::class, 'destroy'])->name('document.acl.destroy')->middleware('permission:44');
    // Document type & security configuration: permission 47
    Route::redirect('/documents/types', '/admin/references/document-type', 301);
    Route::get('/admin/references/document-type', [DocumentTypeController::class, 'index'])->name('admin.references.document-type')->middleware('permission:47');
    Route::post('/admin/references/document-type', [DocumentTypeController::class, 'store'])->name('admin.references.document-type.store')->middleware('permission:47');
    Route::patch('/admin/references/document-type/{type}', [DocumentTypeController::class, 'update'])->name('admin.references.document-type.update')->middleware('permission:47');
    Route::delete('/admin/references/document-type/{type}', [DocumentTypeController::class, 'destroy'])->name('admin.references.document-type.destroy')->middleware('permission:47');
    // Folder management (replaces save_folder.php / upd_folder.php). Entry needs
    // library access (44); the per-object ACL (or permission 47) is enforced in
    // the controller, so an ACL grant can authorise a non-manager.
    Route::post('/documents/folders', [DocumentController::class, 'folderStore'])->name('document.folder.store')->middleware('permission:44');
    Route::patch('/documents/folders/{folder}', [DocumentController::class, 'folderUpdate'])->name('document.folder.update')->middleware('permission:44');
    Route::post('/documents/folders/{folder}/move', [DocumentController::class, 'folderMove'])->name('document.folder.move')->middleware('permission:44');
    Route::delete('/documents/folders/{folder}', [DocumentController::class, 'folderDestroy'])->name('document.folder.destroy')->middleware('permission:44');
    // Document upload / edit / delete (replaces upd_document.php / save_documents.php).
    Route::post('/documents', [DocumentController::class, 'store'])->name('document.store')->middleware('permission:44');
    Route::patch('/documents/{document}', [DocumentController::class, 'update'])->name('document.update')->middleware('permission:44');
    Route::delete('/documents/{document}', [DocumentController::class, 'destroy'])->name('document.destroy')->middleware('permission:44');
    // Chat (#121): one room, permission 51; deleting a message needs 14.
    Route::get('/communication/chat', [ChatController::class, 'index'])->name('chat.index')->middleware(['permission:51', 'feature:chat']);
    Route::get('/communication/chat/messages', [ChatController::class, 'messages'])->name('chat.messages')->middleware(['permission:51', 'feature:chat', 'throttle:60,1']);
    Route::get('/communication/chat/rooms', [ChatController::class, 'rooms'])->name('chat.rooms')->middleware(['permission:51', 'feature:chat', 'throttle:60,1']);
    Route::get('/communication/chat/search', [ChatController::class, 'search'])->name('chat.search')->middleware(['permission:51', 'feature:chat', 'throttle:60,1']);
    Route::post('/communication/chat/messages', [ChatController::class, 'store'])->name('chat.store')->middleware(['permission:51', 'feature:chat', 'throttle:30,1']);
    Route::delete('/communication/chat/messages/{id}', [ChatController::class, 'destroy'])->whereNumber('id')->name('chat.destroy')->middleware(['permission:51', 'feature:chat']);
    // Files attached to members, vehicles, equipment, activities (#125): rights checked in AttachmentService.
    Route::post('/attachments/{kind}/{id}', [AttachmentController::class, 'store'])->whereIn('kind', ['personnel', 'vehicule', 'materiel', 'evenement', 'victime'])->whereNumber('id')->name('attachment.store')->middleware('permission:0');
    Route::get('/attachments/{doc}', [AttachmentController::class, 'download'])->whereNumber('doc')->name('attachment.download')->middleware('permission:0');
    Route::patch('/attachments/{doc}', [AttachmentController::class, 'update'])->whereNumber('doc')->name('attachment.update')->middleware('permission:0');
    Route::delete('/attachments/{doc}', [AttachmentController::class, 'destroy'])->whereNumber('doc')->name('attachment.destroy')->middleware('permission:0');
    Route::get('/communication/news', [MessageController::class, 'news'])->name('news.index')->middleware('permission:44');
    // Writing: permission 16 (news) or 8 (instructions) in the section, checked in the controller (#124).
    Route::get('/communication/news/create', [MessageController::class, 'create'])->name('message.create')->middleware('permission:0');
    Route::post('/communication/news', [MessageController::class, 'store'])->name('message.store')->middleware('permission:0');
    Route::get('/communication/news/{id}/edit', [MessageController::class, 'edit'])->whereNumber('id')->name('message.edit')->middleware('permission:0');
    Route::put('/communication/news/{id}', [MessageController::class, 'update'])->whereNumber('id')->name('message.update')->middleware('permission:0');
    Route::delete('/communication/news/{id}', [MessageController::class, 'destroy'])->whereNumber('id')->name('message.destroy')->middleware('permission:0');
    Route::get('/communication/news/{id}/file', [MessageController::class, 'file'])->whereNumber('id')->name('message.file')->middleware('permission:0');
    // Photo album (replaces legacy SPGM gallery). Entry: permission 44; upload/delete: 47.
    Route::get('/documents/photos', [PhotoController::class, 'index'])->name('photo.index')->middleware('permission:44');
    Route::get('/documents/photos/{album}', [PhotoController::class, 'albumShow'])->name('photo.album')->middleware('permission:44');
    Route::post('/documents/photos', [PhotoController::class, 'albumStore'])->name('photo.album.store')->middleware('permission:47');
    Route::patch('/documents/photos/{album}', [PhotoController::class, 'albumUpdate'])->name('photo.album.update')->middleware('permission:47');
    Route::delete('/documents/photos/{album}', [PhotoController::class, 'albumDestroy'])->name('photo.album.destroy')->middleware('permission:47');
    Route::post('/documents/photos/{album}/upload', [PhotoController::class, 'photoStore'])->name('photo.store')->middleware('permission:47');
    Route::post('/documents/photos/auto-albums', [PhotoController::class, 'autoAlbumCreate'])->name('photo.auto-albums')->middleware('permission:47');
    Route::get('/documents/photos/{album}/pick-docs', [PhotoController::class, 'pickDocuments'])->name('photo.pick-docs')->middleware('permission:47');
    Route::post('/documents/photos/{album}/from-docs', [PhotoController::class, 'storeFromDocuments'])->name('photo.from-docs')->middleware('permission:47');
    Route::patch('/documents/photos/{album}/cover', [PhotoController::class, 'setCover'])->name('photo.cover')->middleware('permission:47');
    Route::get('/documents/photo/{photo}/file', [PhotoController::class, 'photoServe'])->name('photo.serve')->middleware('permission:44');
    Route::delete('/documents/photos/{album}/photos', [PhotoController::class, 'photoBulkDestroy'])->name('photo.bulk-destroy')->middleware('permission:47');
    Route::patch('/documents/photos/{album}/reorder', [PhotoController::class, 'reorder'])->name('photo.reorder')->middleware('permission:47');
    Route::get('/documents/photo/{photo}/download', [PhotoController::class, 'photoDownload'])->name('photo.download')->middleware('permission:44');
    Route::get('/documents/photos/{album}/download', [PhotoController::class, 'albumDownload'])->name('photo.album.download')->middleware('permission:44');
    Route::patch('/documents/photo/{photo}', [PhotoController::class, 'photoUpdate'])->name('photo.update')->middleware('permission:47');
    Route::delete('/documents/photo/{photo}', [PhotoController::class, 'photoDestroy'])->name('photo.destroy')->middleware('permission:47');
    // Umbrella URLs (docs/dev/conventions.md §URLs): the bare group URL opens its first menu item the user may see.
    foreach (['planning', 'operations', 'logistics', 'communication', 'clients', 'organization' => 'organisation', 'admin'] as $path => $code) {
        $path = is_int($path) ? $code : $path;
        Route::get('/'.$path, function () use ($code) {
            return redirect(app(NavigationService::class)->groupUrl(auth()->user(), $code) ?? route('dashboard'));
        })->name($path === 'organization' ? 'organization.index' : 'umbrella.'.$path);
    }
    Route::get('/organization/org-chart', [OrganizationController::class, 'index'])->name('organization.org-chart')->middleware(['permission:52', 'feature:multi_site']);
    // Sections: native list + CRUD (replaces departement.php)
    Route::get('/organization/sections', [OrganizationController::class, 'sections'])->name('organization.sections')->middleware('permission:52');
    Route::get('/organization/sections/create', [OrganizationController::class, 'createSection'])->name('organization.sections.create')->middleware('permission:52');
    Route::post('/organization/sections', [OrganizationController::class, 'storeSection'])->name('organization.sections.store')->middleware('permission:52');
    Route::get('/organization/sections/{section}', [OrganizationController::class, 'showSection'])->name('organization.sections.show')->middleware('permission:52');
    Route::get('/organization/sections/{section}/edit', [OrganizationController::class, 'editSection'])->name('organization.sections.edit')->middleware('permission:52');
    Route::patch('/organization/sections/{section}', [OrganizationController::class, 'updateSection'])->name('organization.sections.update')->middleware('permission:52');
    Route::delete('/organization/sections/{section}', [OrganizationController::class, 'destroySection'])->name('organization.sections.destroy')->middleware('permission:52');
    Route::post('/organization/sections/{section}/roles', [OrganizationController::class, 'storeRole'])->name('organization.sections.roles.store')->middleware('permission:52');
    Route::delete('/organization/sections/{section}/roles/{group}/{person}', [OrganizationController::class, 'destroyRole'])->whereNumber(['group', 'person'])->name('organization.sections.roles.destroy')->middleware('permission:52');
    Route::patch('/organization/sections/{section}/deactivate', [OrganizationController::class, 'deactivateSection'])->name('organization.sections.deactivate')->middleware('permission:52');
    Route::patch('/organization/sections/{section}/reactivate', [OrganizationController::class, 'reactivateSection'])->name('organization.sections.reactivate')->middleware('permission:52');
    Route::post('/organization/sections/{section}/interdictions', [OrganizationController::class, 'storeInterdiction'])->name('organization.sections.interdictions.store')->middleware('permission:52');
    Route::patch('/organization/sections/{section}/interdictions/{interdiction}', [OrganizationController::class, 'updateInterdiction'])->name('organization.sections.interdictions.update')->middleware('permission:52');
    Route::delete('/organization/sections/{section}/interdictions/{interdiction}', [OrganizationController::class, 'destroyInterdiction'])->name('organization.sections.interdictions.destroy')->middleware('permission:52');
    Route::patch('/organization/sections/{section}/personalisation', [OrganizationController::class, 'updatePersonalisation'])->name('organization.sections.personalisation')->middleware('permission:52');
    // PDF assets: permission:0 because any member generating a livret/carte needs them
    Route::get('/organization/sections/{section}/letterhead', [OrganizationController::class, 'sectionLetterhead'])->name('organization.sections.letterhead')->middleware('permission:0');
    Route::delete('/organization/sections/{section}/letterhead', [OrganizationController::class, 'resetLetterhead'])->name('organization.sections.letterhead.reset')->middleware('permission:52');
    Route::get('/organization/sections/{section}/badge', [OrganizationController::class, 'sectionBadge'])->name('organization.sections.badge')->middleware('permission:0');
    Route::get('/organization/sections/{section}/signature', [OrganizationController::class, 'sectionSignature'])->name('organization.sections.signature')->middleware('permission:0');
    // Attestations (replaces pdf_attestation_formation.php / pdf_attestation_fiscale.php); access checked in the controller
    Route::get('/operations/events/{code}/attestations', [AttestationController::class, 'event'])->name('attestation.event')->middleware('permission:0');
    Route::get('/attestations/training/{record}', [AttestationController::class, 'record'])->whereNumber('record')->name('attestation.record')->middleware('permission:0');
    Route::get('/personnel/{personnel}/attestations/fiscal', [AttestationController::class, 'fiscal'])->whereNumber('personnel')->name('attestation.fiscal')->middleware('permission:0');
    Route::get('/personnel/{personnel}/attestations/membership', [AttestationController::class, 'membership'])->whereNumber('personnel')->name('attestation.membership')->middleware('permission:0');
    Route::get('/personnel/{personnel}/welcome-letter', [AttestationController::class, 'welcomeLetter'])->whereNumber('personnel')->name('attestation.welcome-letter')->middleware('permission:0');
    Route::get('/personnel/{personnel}/dues/{payment}/invoice', [AttestationController::class, 'duesInvoice'])->whereNumber(['personnel', 'payment'])->name('attestation.dues-invoice')->middleware('permission:0');
    Route::delete('/organization/sections/{section}/badge', [OrganizationController::class, 'resetBadge'])->name('organization.sections.badge.reset')->middleware('permission:52');
    Route::patch('/organization/sections/{section}/rib', [OrganizationController::class, 'updateRib'])->name('organization.sections.rib')->middleware('permission:52');
    Route::get('/organization/sections/{section}/rib/download', [OrganizationController::class, 'downloadRib'])->name('organization.sections.rib.download')->middleware('permission:52');
    Route::put('/organization/sections/{section}/agrement/{code}', [OrganizationController::class, 'upsertAgrement'])->name('organization.sections.agrement.upsert')->middleware('permission:52');
    Route::delete('/organization/sections/{section}/agrement/{code}', [OrganizationController::class, 'destroyAgrement'])->name('organization.sections.agrement.destroy')->middleware('permission:52');
    // Cartographie: native Leaflet map (replaces jvectormap.php)
    Route::get('/organization/map', [OrganizationController::class, 'map'])->name('organization.map')->middleware(['permission:27', 'feature:carte']);
    Route::get('/statistics', fn () => redirect()->route('statistics.dashboard'))->name('statistics.index');
    Route::get('/statistics/dashboard', [StatisticsController::class, 'index'])->name('statistics.dashboard')->middleware('permission:27');
    Tabs::page('/statistics/annual-report', 'statistics.annual-report', ['generalites' => 'statistics.annual-report.overview',
        'activites' => 'statistics.annual-report.activities', 'formations' => 'statistics.annual-report.training'])->middleware('permission:27');
    Route::get('/statistics/annual-report/overview', [StatisticsController::class, 'reportOverview'])->name('statistics.annual-report.overview')->middleware(['permission:27', 'tab-of:statistics.annual-report,generalites']);
    Route::get('/statistics/annual-report/activities', [StatisticsController::class, 'reportActivities'])->name('statistics.annual-report.activities')->middleware(['permission:27', 'tab-of:statistics.annual-report,activites']);
    Route::get('/statistics/annual-report/pdf/{sheet}', [StatisticsController::class, 'reportPdf'])->whereIn('sheet', ['generalites', 'activites', 'formations'])->name('statistics.annual-report.pdf')->middleware('permission:27');
    Route::get('/statistics/annual-report/training', [StatisticsController::class, 'reportTraining'])->name('statistics.annual-report.training')->middleware(['permission:27', 'tab-of:statistics.annual-report,formations']);
    // Financial report: "Cotisations par section" (replaces report_cotisations.php)
    Route::get('/statistics/financial-report/ledger', [FinancialReportController::class, 'index'])->name('statistics.financial-report.ledger')->middleware(['permission:0', 'tab-of:statistics.financial-report,ledger']);
    Tabs::page('/statistics/financial-report', 'statistics.financial-report', ['ledger' => 'statistics.financial-report.ledger',
        'billing' => 'statistics.financial-report.billing', 'expenses' => 'statistics.financial-report.expenses'])->middleware('permission:0');
    Route::get('/statistics/financial-report/export/xls', [FinancialReportController::class, 'exportXls'])->name('statistics.financial-report.export.xls')->middleware('permission:53');
    Route::get('/statistics/financial-report/export/csv', [FinancialReportController::class, 'exportCsv'])->name('statistics.financial-report.export.csv')->middleware('permission:53');
    // SMS history: "Historique SMS" (replaces histo_sms.php)
    Route::get('/communication/sms-history', [SmsHistoryController::class, 'index'])->name('communication.sms-history')->middleware('permission:23');
    // Écrire un message (replaces mail_create.php / mail_send.php / mail_create_input.php)
    Route::match(['GET', 'POST'], '/communication/compose', [MessageComposeController::class, 'create'])->name('communication.compose')->middleware('permission:43');
    Route::get('/communication/compose/recipients', [MessageComposeController::class, 'search'])->name('communication.compose.search')->middleware('permission:43');
    Route::post('/communication/compose/send', [MessageComposeController::class, 'send'])->name('communication.compose.send')->middleware('permission:43');
    // Alerte (replaces alerte_create.php / alerte_send.php)
    Route::get('/communication/alert', [AlertController::class, 'create'])->name('communication.alert')->middleware('permission:43');
    Route::get('/communication/alert/count', [AlertController::class, 'count'])->name('communication.alert.count')->middleware('permission:43');
    Route::post('/communication/alert/send', [AlertController::class, 'send'])->name('communication.alert.send')->middleware('permission:43');
    Route::get('personnel/{personnel}/photo', [PersonnelController::class, 'photo'])
        ->name('personnel.photo')
        ->middleware('permission:0');
    Route::get('personnel/grade/{grade}', [PersonnelController::class, 'gradeImage'])
        ->name('personnel.grade-image')
        ->where('grade', '[A-Z0-9]+')
        ->middleware('permission:0');
    // Personnel list exports (static segments before resource wildcard)
    Route::get('personnel/export/xls', [PersonnelController::class, 'exportXls'])
        ->name('personnel.export.xls')->middleware('permission:0');
    Route::get('personnel/export/csv', [PersonnelController::class, 'exportCsv'])
        ->name('personnel.export.csv')->middleware('permission:0');
    Route::get('personnel/export/pdf', [PersonnelController::class, 'exportPdf'])
        ->name('personnel.export.pdf')->middleware('permission:0');
    Route::post('personnel/export/emails', [PersonnelController::class, 'exportEmailList'])
        ->name('personnel.export.emails')->middleware('permission:0');
    Route::post('personnel/export/contacts', [PersonnelController::class, 'exportContactsCsv'])
        ->name('personnel.export.contacts')->middleware('permission:0');
    Route::post('personnel/badges-data', [PersonnelController::class, 'badgesData'])
        ->name('personnel.badges')->middleware('permission:0');
    Route::get('personnel/create', [PersonnelController::class, 'create'])
        ->name('personnel.create')->middleware('permission:1');
    Route::post('personnel', [PersonnelController::class, 'store'])
        ->name('personnel.store')->middleware('permission:1');
    // Before the resource: /personnel/{personnel} would catch it.
    Route::get('/personnel/photos', [PersonnelController::class, 'trombinoscope'])->name('personnel.photo-directory')->middleware('permission:0');
    Route::resource('personnel', PersonnelController::class)
        ->only(['index', 'show', 'edit', 'update'])
        ->middleware('permission:0');
    // Qualifications (competences) CRUD: nested under personnel
    Route::post('personnel/{personnel}/qualifications', [PersonnelController::class, 'storeQualification'])
        ->name('personnel.qualification.store')->middleware('permission:0');
    Route::patch('personnel/{personnel}/qualifications/{psId}', [PersonnelController::class, 'updateQualification'])
        ->name('personnel.qualification.update')->middleware('permission:0');
    Route::delete('personnel/{personnel}/qualifications/{psId}', [PersonnelController::class, 'destroyQualification'])
        ->name('personnel.qualification.destroy')->middleware('permission:0');
    // Contact handles (social/communication identifiers)
    Route::post('personnel/{personnel}/contacts', [PersonnelController::class, 'updateContacts'])
        ->name('personnel.contacts.update')->middleware('permission:0');
    Route::patch('personnel/{personnel}/bank-account', [PersonnelController::class, 'updateBankAccount'])
        ->name('personnel.bank-account.update')->middleware('permission:53');
    Route::post('personnel/{personnel}/custom-fields', [PersonnelController::class, 'updateCustomFields'])
        ->name('personnel.custom-fields.update')->middleware('permission:0');
    Route::post('personnel/{personnel}/salarie', [PersonnelController::class, 'updateSalarie'])
        ->name('personnel.salarie.update')->middleware('permission:2');
    // Duess CRUD: nested under personnel
    Route::post('personnel/{personnel}/dues', [PersonnelController::class, 'storeDues'])
        ->name('personnel.dues.store')->middleware('permission:0');
    Route::patch('personnel/{personnel}/dues/{pcId}', [PersonnelController::class, 'updateDues'])
        ->name('personnel.dues.update')->middleware('permission:0');
    Route::delete('personnel/{personnel}/dues/{pcId}', [PersonnelController::class, 'destroyDues'])
        ->name('personnel.dues.destroy')->middleware('permission:0');
    // Trainings (formations) CRUD: nested under personnel
    Route::post('personnel/{personnel}/trainings', [PersonnelController::class, 'storeTraining'])
        ->name('personnel.training.store')->middleware('permission:0');
    Route::patch('personnel/{personnel}/trainings/{pfId}', [PersonnelController::class, 'updateTraining'])
        ->name('personnel.training.update')->middleware('permission:0');
    Route::delete('personnel/{personnel}/trainings/{pfId}', [PersonnelController::class, 'destroyTraining'])
        ->name('personnel.training.destroy')->middleware('permission:0');
    // Per-member exports
    Route::get('personnel/{personnel}/export/formations', [PersonnelController::class, 'exportFormationsXls'])
        ->name('personnel.export.formations')->middleware('permission:0');
    Route::get('personnel/{personnel}/vcard', [PersonnelController::class, 'exportVcard'])
        ->name('personnel.vcard')->middleware('permission:0');
    Route::get('personnel/{personnel}/qr-code', [PersonnelController::class, 'qrCode'])
        ->name('personnel.qr-code')->middleware('permission:0');
    Route::get('personnel/{personnel}/export/meetings', [PersonnelController::class, 'exportMeetingsXls'])
        ->name('personnel.export.meetings')->middleware('permission:0');
    Route::get('personnel/{personnel}/logbook-data', [PersonnelController::class, 'logbookData'])
        ->name('personnel.logbook')->middleware('permission:0');
    Route::get('personnel/{personnel}/card-data', [PersonnelController::class, 'cardData'])
        ->name('personnel.card')->middleware('permission:0');
    // Homonym merge
    Route::get('personnel/{personnel}/merge/{doublon}', [PersonnelController::class, 'homonymMerge'])
        ->name('personnel.merge.show')->middleware('permission:2');
    Route::post('personnel/{personnel}/merge/{doublon}', [PersonnelController::class, 'doMerge'])
        ->name('personnel.merge')->middleware('permission:2');
    // Tenues / uniform dotation
    Route::get('personnel/{personnel}/tenues', [PersonnelController::class, 'tenues'])
        ->name('personnel.tenues')->middleware('permission:0');
    Route::post('personnel/{personnel}/tenues', [PersonnelController::class, 'tenuesUpdate'])
        ->name('personnel.tenues.update')->middleware('permission:0');
    Route::get('personnel/{personnel}/preferences', [PersonnelController::class, 'preferences'])
        ->name('personnel.preferences')->middleware('permission:0');
    Route::patch('personnel/{personnel}/preferences', [PersonnelController::class, 'preferencesUpdate'])
        ->name('personnel.preferences.update')->middleware('permission:0');
    // Géolocalisation
    Route::get('/postal-codes', PostalCodeController::class)->name('postal-codes')->middleware(['permission:0', 'throttle:120,1']);
    Route::get('/geolocation', [GeolocationController::class, 'index'])
        ->name('geolocation.index')->middleware(['permission:0', 'feature:geolocalize_enabled']);
    Route::get('/operations/map', [GeolocationController::class, 'activities'])
        ->name('geolocation.activities')->middleware(['permission:41', 'feature:geolocalize_enabled']);
    Route::get('/personnel/map', [GeolocationController::class, 'members'])
        ->name('geolocation.members')->middleware(['permission:76', 'feature:geolocalize_enabled']);
    Route::post('personnel/{personnel}/gps', [GeolocationController::class, 'updateGps'])
        ->name('personnel.gps.update')->middleware('permission:0');
    Route::get('/personnel/qualifications/list', [PersonnelController::class, 'qualifications'])->name('personnel.qualifications.list')->middleware(['permission:56', 'feature:competences', 'tab-of:personnel.qualifications,list']);
    Route::get('/personnel/qualifications/bulk', [QualificationBulkController::class, 'edit'])->name('personnel.qualifications.bulk')->middleware(['permission:56', 'feature:competences', 'tab-of:personnel.qualifications,bulk']);
    Tabs::page('/personnel/qualifications', 'personnel.qualifications', ['list' => 'personnel.qualifications.list', 'bulk' => 'personnel.qualifications.bulk'])->middleware(['permission:56', 'feature:competences']);
    Route::post('/personnel/qualifications/bulk', [QualificationBulkController::class, 'update'])->name('personnel.qualifications.bulk.update')->middleware(['permission:56', 'feature:competences']);
    Route::get('/personnel/qualifications/export/xls', [PersonnelController::class, 'exportQualificationsXls'])->name('personnel.qualifications.export.xls')->middleware(['permission:56', 'feature:competences']);
    Route::get('/personnel/qualifications/export/csv', [PersonnelController::class, 'exportQualificationsCsv'])->name('personnel.qualifications.export.csv')->middleware(['permission:56', 'feature:competences']);
    Route::get('/personnel/qualifications/export/pdf', [PersonnelController::class, 'exportQualificationsPdf'])->name('personnel.qualifications.export.pdf')->middleware(['permission:56', 'feature:competences']);
    Route::get('/clients/companies', [CompanyController::class, 'index'])->name('company.index')->middleware(['permission:29', 'feature:client']);
    Route::get('/clients/companies/export/xls', [CompanyController::class, 'exportXls'])->name('company.export.xls')->middleware(['permission:29', 'feature:client']);
    Route::get('/clients/companies/export/csv', [CompanyController::class, 'exportCsv'])->name('company.export.csv')->middleware(['permission:29', 'feature:client']);
    Route::get('/clients/companies/export/pdf', [CompanyController::class, 'exportPdf'])->name('company.export.pdf')->middleware(['permission:29', 'feature:client']);
    Route::get('/clients/companies/create', [CompanyController::class, 'create'])->name('company.create')->middleware(['permission:29', 'feature:client']);
    Route::post('/clients/companies', [CompanyController::class, 'store'])->name('company.store')->middleware(['permission:29', 'feature:client']);
    Route::get('/clients/companies/{id}', [CompanyController::class, 'edit'])->whereNumber('id')->name('company.edit')->middleware(['permission:0', 'feature:client']);
    Route::put('/clients/companies/{id}', [CompanyController::class, 'update'])->whereNumber('id')->name('company.update')->middleware(['permission:0', 'feature:client']);
    Route::put('/clients/companies/{id}/roles', [CompanyController::class, 'roles'])->whereNumber('id')->name('company.roles')->middleware(['permission:37', 'feature:client']);
    Route::delete('/clients/companies/{id}', [CompanyController::class, 'destroy'])->whereNumber('id')->name('company.destroy')->middleware(['permission:19', 'feature:client']);
    // Notes de frais (replaces note_frais_edit.php / note_frais_save.php); rights checked in the controller
    Route::middleware(['permission:0', 'feature:notes'])->prefix('/personnel/expenses')->name('expense.')->controller(ExpenseNoteController::class)->group(function (): void {
        Route::get('/', 'index')->name('index');
        Route::get('/create', 'create')->name('create');
        Route::get('/export/{format}', 'export')->whereIn('format', ['xls', 'csv'])->name('export');
        Route::get('/list-export/xls', 'exportListXls')->name('export.xls');
        Route::get('/list-export/csv', 'exportListCsv')->name('export.csv');
        Route::get('/list-export/pdf', 'exportListPdf')->name('export.pdf');
        Route::post('/', 'store')->name('store');
        Route::get('/{id}', 'show')->whereNumber('id')->name('show');
        Route::put('/{id}', 'update')->whereNumber('id')->name('update');
        Route::post('/{id}/action/{action}', 'action')->whereNumber('id')->whereIn('action', ['submit', 'validate', 'validate1', 'reimburse', 'reject', 'cancel'])->name('action');
        Route::get('/{id}/pdf', 'pdf')->whereNumber('id')->name('pdf');
        Route::post('/{id}/verify', 'verify')->whereNumber('id')->name('verify');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
        Route::post('/{id}/receipts', 'receiptStore')->whereNumber('id')->name('receipt.store');
        Route::get('/{id}/receipts/{name}', 'receipt')->whereNumber('id')->name('receipt');
        Route::delete('/{id}/receipts/{name}', 'receiptDestroy')->whereNumber('id')->name('receipt.destroy');
    });
    // Statistiques ▸ Reporting (#38): report builder, replaces export.php
    // Reporting opens on the first tab the user may use (Rapports 27, Facturation 29).
    Route::get('/statistics/reports', [ReportController::class, 'index'])->name('reports.index')->middleware('permission:27');
    Route::get('/statistics/reports/bulletin', [ReportController::class, 'bulletin'])->name('reports.bulletin')->middleware('permission:44');
    Route::middleware('permission:27')->prefix('/statistics/reports')->name('reports.')->controller(ReportController::class)->group(function (): void {
        Route::get('/export/{format}', 'export')->whereIn('format', ['xls', 'csv', 'pdf'])->name('export');
        Route::post('/', 'store')->name('store');
        Route::delete('/{id}', 'destroy')->whereNumber('id')->name('destroy');
    });
    // Suivi de facturation (replaces the "facturation" reports of export-sql.php)
    Route::get('/statistics/financial-report/billing', [BillingReportController::class, 'index'])->name('statistics.financial-report.billing')->middleware(['permission:29', 'feature:client', 'tab-of:statistics.financial-report,billing']);
    Route::get('/statistics/financial-report/billing/export/{format}', [BillingReportController::class, 'export'])->whereIn('format', ['xls', 'csv'])->name('statistics.financial-report.billing.export')->middleware(['permission:29', 'feature:client']);
    Route::get('/statistics/financial-report/expenses', [ExpenseNoteController::class, 'report'])->name('statistics.financial-report.expenses')->middleware(['permission:0', 'feature:notes', 'tab-of:statistics.financial-report,expenses']);
    Route::get('/clients/billable-elements', [BillableElementController::class, 'index'])->name('billable-element.index')->middleware(['permission:29', 'feature:client']);
    Route::post('/clients/billable-elements', [BillableElementController::class, 'store'])->name('billable-element.store')->middleware(['permission:29', 'feature:client']);
    Route::patch('/clients/billable-elements/{billableElement}', [BillableElementController::class, 'update'])->name('billable-element.update')->middleware(['permission:29', 'feature:client']);
    Route::delete('/clients/billable-elements/{billableElement}', [BillableElementController::class, 'destroy'])->name('billable-element.destroy')->middleware(['permission:29', 'feature:client']);
    Route::get('/legacy', fn () => redirect()->route('dashboard'))->name('dashboard.legacy');
    Route::view('/about', 'about.index')->name('about');
    Route::post('/shortcuts/toggle', [ShortcutController::class, 'toggle'])->name('shortcuts.toggle');
    // List search choices (UI plan D2): columns and saved searches, any member, own data only.
    Route::middleware(['permission:0', 'throttle:60,1'])->prefix('/lists/{list}')->name('list-search.')->group(function (): void {
        Route::post('/columns', [ListSearchController::class, 'columns'])->name('columns');
        Route::post('/searches', [ListSearchController::class, 'store'])->name('store');
        Route::get('/searches/{id}', [ListSearchController::class, 'apply'])->whereNumber('id')->name('apply');
        Route::post('/searches/{id}/default', [ListSearchController::class, 'star'])->whereNumber('id')->name('star');
        Route::delete('/searches/{id}', [ListSearchController::class, 'destroy'])->whereNumber('id')->name('destroy');
        // Mass « Modifier » / « Supprimer » (D2.10): the list's own permission is checked inside.
        Route::post('/bulk', ListBulkController::class)->name('bulk');
    });
    Route::post('/preferences/ui', [UiPreferenceController::class, 'update'])->name('preferences.ui')->middleware(['permission:0', 'throttle:60,1']);

    // Account: combined authentication page (password + 2FA)
    Route::get('/account/authentification', [AccountController::class, 'showAuth'])->name('account.auth');
    Route::post('/account/authentification', [AccountController::class, 'changePassword'])->name('account.password.update');
    Route::post('/account/authentification/2fa/confirm', [TotpController::class, 'confirmSetup'])->name('totp.confirm');
    Route::post('/account/authentification/2fa/codes', [TotpController::class, 'regenerateCodes'])->name('totp.codes.regenerate');
    Route::delete('/account/authentification/2fa', [TotpController::class, 'disable'])->name('totp.disable');
    // Legacy redirects

    // GDPR (#7): data export and anonymisation of former members.
    Route::get('/account/data', [PersonalDataController::class, 'mine'])->name('account.data')->middleware('throttle:10,1');
    Route::get('/personnel/{id}/data', [PersonalDataController::class, 'member'])->whereNumber('id')->name('personnel.data')->middleware(['permission:2', 'throttle:20,1']);
    Route::post('/personnel/{id}/anonymise', [PersonalDataController::class, 'anonymise'])->whereNumber('id')->name('personnel.anonymise')->middleware('permission:2');

    // Account: charter acceptance
    Route::get('/account/charter', [AccountController::class, 'showCharter'])->name('account.charter');
    Route::post('/account/charter/accept', [AccountController::class, 'acceptCharter'])->name('account.charter.accept');
    Route::post('/account/charter/reject', [AccountController::class, 'rejectCharter'])->name('account.charter.reject');
    Route::post('/account/charter/reset', [AccountController::class, 'resetCharter'])->name('account.charter.reset');
    Route::get('/account/notice', [LoginBannerController::class, 'show'])->name('account.notice');
    Route::post('/account/notice', [LoginBannerController::class, 'accept'])->name('account.notice.accept');

    // Admin: charter editor (permission 14), nested under security
    Route::get('/admin/security/charter', [AccountController::class, 'showEditCharter'])->name('admin.security.charter')->middleware('permission:14');
    Route::post('/admin/security/charter', [AccountController::class, 'saveCharter'])->name('admin.security.charter.save')->middleware('permission:14');

    // Connected users (permission 20 = Audit)
    Route::get('/admin/connected-users', [AccountController::class, 'connectedUsers'])->name('account.connected-users')->middleware('permission:20');

    // Send credentials: admin action, nested under personnel
    Route::get('personnel/{personnel}/send-credentials', [AccountController::class, 'showSendCredentials'])->name('personnel.send-credentials.show');
    Route::post('personnel/{personnel}/send-credentials', [AccountController::class, 'sendCredentials'])->name('personnel.send-credentials');

    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::match(['GET', 'POST'], '/index.php/logout', [AuthController::class, 'logout'])->name('logout.compat');

    Route::get('/{assetType}/{assetPath}', [LegacyBridgeController::class, 'asset'])
        ->where('assetType', 'css|js|images|webfonts')
        ->where('assetPath', '.*')
        ->name('legacy_bridge.asset');

    Route::get('/index.php/{assetType}/{assetPath}', [LegacyBridgeController::class, 'asset'])
        ->where('assetType', 'css|js|images|webfonts')
        ->where('assetPath', '.*')
        ->name('legacy_bridge.asset.compat.pathinfo');

    Route::get('/legacy/{assetType}/{assetPath}', [LegacyBridgeController::class, 'asset'])
        ->where('assetType', 'css|js|images|webfonts')
        ->where('assetPath', '.*')
        ->name('legacy_bridge.asset.legacy');

    // Legacy links frequently resolve as /index.php/{file}. Keep compatibility.
    Route::match(['GET', 'POST'], '/index.php/{legacyFile}', [LegacyBridgeController::class, 'show'])
        ->where('legacyFile', '.*')
        ->name('legacy_bridge.compat.pathinfo');
});

if (file_exists(__DIR__.'/web_legacy_bridge.php')) {
    require __DIR__.'/web_legacy_bridge.php';
}

/*
|--------------------------------------------------------------------------
| Fallback (unmatched URLs)
|--------------------------------------------------------------------------
|
| Routing a non-existent URL throws the 404 before the 'web' middleware
| group runs, so the session/auth context is missing and the error page
| can't tell a logged-in user from a guest. Catching it here pushes the
| request through the web stack first, so the 404 view keeps the app shell
| for authenticated users.
|
*/
Route::fallback(fn () => abort(404));
