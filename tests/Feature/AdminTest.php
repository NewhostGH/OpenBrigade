<?php

use App\Http\Controllers\AdminController;
use App\Http\Controllers\BackupController;
use App\Http\Controllers\MaintenanceController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\ReferenceController;
use App\Models\BackupSetting;
use App\Models\User;
use App\Services\NavigationService;
use App\Services\TelemetryService;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;
use Tests\Support\SampleList;

// ── Helpers ──────────────────────────────────────────────────────────────────

/**
 * Stub NavigationService so the layout's view composer never hits the DB.
 */
function adminStubNav(): void
{
    $nav = Mockery::mock(NavigationService::class);
    $nav->shouldReceive('getNavGroups')->andReturn([]);
    $nav->shouldReceive('getPinnedShortcuts')->andReturn([]);
    app()->instance(NavigationService::class, $nav);
}

/**
 * Build a minimal fake admin User (no DB required). hasPermission() returns
 * $can for every feature id, so the same helper drives both access and
 * permission-denial assertions.
 */
function adminFakeUser(bool $can = true): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill([
        'P_ID' => 1, 'P_NOM' => 'Test', 'P_PRENOM' => 'Admin',
        'P_SECTION' => 1, 'P_ACTIF' => 1, 'GP_ID' => 2,
        'P_MDP' => bcrypt('secret'),
    ]);
    $user->shouldReceive('hasPermission')->andReturn($can);

    return $user;
}

/**
 * Bind a controller so $method returns the real view rendered with the supplied
 * stub data: keeping the assertion at the HTTP/view level without touching the
 * database (mirrors DashboardTest).
 */
function adminStubView(string $controller, string $method, string $view, array $data): void
{
    app()->bind($controller, function () use ($controller, $method, $view, $data) {
        $ctrl = Mockery::mock($controller)->makePartial();
        $ctrl->shouldReceive($method)->andReturn(view($view, $data));

        return $ctrl;
    });
}

beforeEach(function () {
    adminStubNav();
    $this->withoutMiddleware(ValidateCsrfToken::class);
});

// ── Authentication ───────────────────────────────────────────────────────────

test('unauthenticated users are redirected from admin pages to login', function (string $path) {
    $this->get($path)->assertRedirect('/login');
})->with([
    '/admin/settings',
    '/admin/notifications?tab=settings',
    '/admin/monitoring?tab=logs',
    '/admin/references',
    '/admin/references/competence-hierarchy',
    '/admin/permissions?tab=groups',
    '/admin/maintenance?tab=backup',
    '/admin/maintenance?tab=general',
    '/admin/plugins?tab=catalog',
]);

// ── Permission gating ────────────────────────────────────────────────────────

test('users without the required permission get 403', function (string $path) {
    $this->actingAs(adminFakeUser(can: false))->get($path)->assertForbidden();
})->with([
    '/admin/settings',
    '/admin/notifications?tab=settings',
    '/admin/monitoring?tab=logs',
    '/admin/references',
    '/admin/references/competence-hierarchy',
    '/admin/permissions?tab=groups',
    '/admin/maintenance?tab=backup',
    '/admin/maintenance?tab=general',
    '/admin/plugins?tab=catalog',
]);

// ── Settings ─────────────────────────────────────────────────────────────────

test('settings page renders the admin.settings view', function () {
    adminStubView(AdminController::class, 'settings', 'admin.settings', [
        'grouped' => collect([]),
        'tabs' => [1 => ['label' => 'Fonctionnalités', 'icon' => 'toggle-on']],
        'activeTab' => 0,
        'annotations' => [],
    ]);

    $this->actingAs(adminFakeUser())->get('/admin/settings')
        ->assertOk()
        ->assertViewIs('admin.settings')
        ->assertViewHasAll(['grouped', 'tabs', 'activeTab', 'annotations']);
});

// ── Notifications ────────────────────────────────────────────────────────────

test('notifications page renders the admin.notifications view', function () {
    adminStubView(AdminController::class, 'notifications', 'admin.notifications', [
        'rows' => collect(),
        'envDriver' => 'log',
    ]);

    $this->actingAs(adminFakeUser())->get('/admin/notifications?tab=settings')
        ->assertOk()
        ->assertViewIs('admin.notifications')
        ->assertViewHasAll(['rows', 'envDriver']);
});

// ── Plugins (WIP) ────────────────────────────────────────────────────────────

test('plugins page renders for an admin and is forbidden otherwise', function () {
    $this->actingAs(adminFakeUser())->get('/admin/plugins?tab=catalog')
        ->assertOk()
        ->assertViewIs('admin.plugins')
        ->assertSee('Plugins');

    $this->actingAs(adminFakeUser(can: false))->get('/admin/plugins?tab=catalog')
        ->assertForbidden();
});

test('plugin lifecycle and registry actions are forbidden without permission 14', function (string $method, string $uri) {
    $this->actingAs(adminFakeUser(can: false))
        ->call($method, $uri)
        ->assertForbidden();
})->with([
    ['POST', '/admin/plugins/demo/install'],
    ['POST', '/admin/plugins/demo/enable'],
    ['POST', '/admin/plugins/demo/disable'],
    ['DELETE', '/admin/plugins/demo'],
    ['POST', '/admin/plugins/registries'],
]);

// ── Monitoring (audit log) ───────────────────────────────────────────────────

test('monitoring page renders the admin.monitoring view', function () {
    if (! Schema::hasTable('ob_list_columns')) {
        (include database_path('migrations/6.0.0/2026_11_08_000100_create_list_search_tables.php'))->up();
    }
    adminStubView(AdminController::class, 'monitoring', 'admin.monitoring', [
        'tab' => 'logs',
        'items' => new LengthAwarePaginator([], 0, 50),
        'searchList' => new SampleList,
        'perPage' => 25,
        'columns' => [],
    ]);

    $this->actingAs(adminFakeUser())->get('/admin/monitoring?tab=logs')
        ->assertOk()
        ->assertViewIs('admin.monitoring');
});

// ── Paramétrage ──────────────────────────────────────────────────────────────

test('parametrage index renders the admin.references.index view', function () {
    adminStubView(ReferenceController::class, 'index', 'admin.references.index', [
        'counts' => [
            'type_evenement' => 0,
            'type_participation' => 0,
            'type_materiel' => 0,
            'categorie_materiel' => 0,
            'type_consommable' => 0,
            'categorie_consommable' => 0,
            'categorie_evenement' => 0,
            'categorie_grade' => 0,
            'grade' => 0,
            'equipe' => 0,
            'poste' => 0,
            'contact_type' => 0,
            'note_de_frais_type_frais' => 0,
            'poste_hierarchie' => 0,
            'type_vehicule' => 0,
            'type_fonction_vehicule' => 0,
            'type_garde' => 0,
            'custom_field' => 0,
            'type_document' => 0,
        ],
    ]);

    $this->actingAs(adminFakeUser())->get('/admin/references')
        ->assertOk()
        ->assertViewIs('admin.references.index');
});

test('contact-type referential renders the admin.references.contact-type view', function () {
    adminStubView(ReferenceController::class, 'contactTypeIndex', 'admin.references.contact-type', [
        'items' => collect([
            (object) ['CT_ID' => 1, 'CONTACT_TYPE' => 'WhatsApp', 'CT_ICON' => 'fab fa-whatsapp', 'nb_used' => 3],
        ]),
    ]);

    $this->actingAs(adminFakeUser())->get('/admin/references/contact-type')
        ->assertOk()
        ->assertViewIs('admin.references.contact-type')
        ->assertViewHas('items')
        ->assertSee('WhatsApp');
});

test('contact-type referential is forbidden without permission', function () {
    $this->actingAs(adminFakeUser(can: false))->get('/admin/references/contact-type')
        ->assertForbidden();
});

test('contact-type write actions are forbidden without permission', function (string $method, string $uri) {
    $this->actingAs(adminFakeUser(can: false))
        ->call($method, $uri)
        ->assertForbidden();
})->with([
    ['POST', '/admin/references/contact-type'],
    ['PATCH', '/admin/references/contact-type/1'],
    ['DELETE', '/admin/references/contact-type/1'],
]);

test('competence hierarchy index renders the admin.references.competence-hierarchy view', function () {
    adminStubView(ReferenceController::class, 'competenceHierarchyIndex', 'admin.references.competence-hierarchy', [
        'hierarchies' => collect([
            (object) ['PH_CODE' => 'SAP', 'PH_NAME' => 'Secourisme', 'PH_HIDE_LOWER' => 1,
                'PH_UPDATE_LOWER_EXPIRY' => 1, 'PH_UPDATE_MANDATORY' => 0],
        ]),
        'members' => collect([
            'SAP' => collect([
                (object) ['PS_ID' => 1, 'TYPE' => 'PSE1', 'DESCRIPTION' => 'Premiers secours 1',
                    'PH_CODE' => 'SAP', 'PH_LEVEL' => 1, 'EQ_NOM' => 'Secours'],
            ]),
        ]),
        'available' => collect([
            (object) ['PS_ID' => 2, 'TYPE' => 'PSE2', 'DESCRIPTION' => 'Premiers secours 2', 'EQ_NOM' => 'Secours'],
        ]),
    ]);

    $this->actingAs(adminFakeUser())->get('/admin/references/competence-hierarchy')
        ->assertOk()
        ->assertViewIs('admin.references.competence-hierarchy')
        ->assertViewHasAll(['hierarchies', 'members', 'available'])
        ->assertSee('SAP');
});

// ── Permissions ────────────────────────────────────────────────────────────

test('habilitations index renders the admin.permissions.index view', function () {
    adminStubView(PermissionController::class, 'index', 'admin.permissions.index', [
        'tab' => 'ceiling',
        'featuresByCategory' => collect([]),
        'sections' => collect([]),
        'sectionId' => 0,
        'selected' => null,
        'groups' => collect([]),
        'roles' => collect([]),
        'grants' => collect([]),
        'ownDenied' => [],
        'parentDenied' => [],
        'sectionDenied' => [],
    ]);

    $this->actingAs(adminFakeUser())->get('/admin/permissions?tab=groups')
        ->assertOk()
        ->assertViewIs('admin.permissions.index');
});

// ── Backup ───────────────────────────────────────────────────────────────────

test('backup index renders the admin.backup.index view', function () {
    adminStubView(BackupController::class, 'index', 'admin.backup.index', [
        'files' => collect([]),
        'settings' => new BackupSetting([
            'auto_enabled' => false,
            'frequency' => 'daily',
            'run_time' => '02:00',
            'retention_count' => 7,
            'naming_pattern' => 'backup_{date}',
            'format' => 'sql',
        ]),
    ]);

    $this->actingAs(adminFakeUser())->get('/admin/maintenance?tab=backup')
        ->assertOk()
        ->assertViewIs('admin.backup.index');
});

// ── Maintenance ──────────────────────────────────────────────────────────────

test('maintenance index renders the admin.maintenance.index view', function () {
    adminStubView(MaintenanceController::class, 'index', 'admin.maintenance.index', [
        'phpVersion' => PHP_VERSION,
        'laravelVersion' => app()->version(),
        'dbVersion' => '8.0',
        'appVersion' => '1.0.0',
        'env' => 'testing',
        'debugMode' => 'Désactivé',
        'status' => [],
        'maintSettings' => collect(),
        'telemetry' => tap(Mockery::mock(TelemetryService::class), function ($t): void {
            $t->shouldReceive('last')->andReturn(null);
            $t->shouldReceive('endpoint')->andReturn('https://telemetry.openbrigade.fr');
            $t->shouldReceive('payload')->andReturn(['instance' => 'abc']);
            $t->shouldReceive('enabled')->andReturn(false);
        }),
    ]);

    $this->actingAs(adminFakeUser())->get('/admin/maintenance?tab=general')
        ->assertOk()
        ->assertViewIs('admin.maintenance.index');
});

// ── Legacy bridge redirects (cutover) ────────────────────────────────────────

test('legacy admin pages redirect to their native routes', function (string $legacy, string $route, array $params = []) {
    $this->actingAs(adminFakeUser())
        ->get($legacy)
        ->assertRedirect(route($route, $params));
})->with([
    ['/legacy/configuration.php',              'admin.settings'],
    ['/legacy/save_configuration.php',         'admin.settings'],
    ['/legacy/configuration_theme.php',        'admin.settings'],
    ['/legacy/configuration_icone_grade.php',  'admin.references.grade'],
    ['/legacy/parametrage.php',                'admin.references'],
    ['/legacy/habilitations.php',              'admin.permissions'],
    ['/legacy/save_habilitations.php',         'admin.permissions'],
    ['/legacy/upd_habilitations.php',          'admin.permissions'],
    ['/legacy/audit.php',                      'admin.monitoring'],
    ['/legacy/history.php',                    'admin.monitoring'],
    ['/legacy/backup.php',                     'admin.maintenance', ['tab' => 'backup']],
    ['/legacy/upgrade.php',                    'admin.maintenance'],
]);

// ── Team (types de compétence) store ─────────────────────────────────────────

test('creating teams assigns sequential ids (equipe.EQ_ID is not auto-increment)', function () {
    // Legacy shape: EQ_ID is a plain primary key with DEFAULT 0, no AUTO_INCREMENT.
    Schema::create('equipe', function ($table): void {
        $table->smallInteger('EQ_ID')->default(0)->primary();
        $table->string('EQ_NOM', 50);
        $table->smallInteger('EQ_ORDER')->default(0);
    });

    try {
        $admin = adminFakeUser();
        $this->actingAs($admin)->post('/admin/references/team', ['EQ_NOM' => 'Secourisme', 'EQ_ORDER' => 10])
            ->assertRedirect(route('admin.references.team'));
        $this->actingAs($admin)->post('/admin/references/team', ['EQ_NOM' => 'Incendie', 'EQ_ORDER' => 20])
            ->assertRedirect(route('admin.references.team'));

        expect(DB::table('equipe')->orderBy('EQ_ID')->pluck('EQ_NOM', 'EQ_ID')->all())
            ->toBe([1 => 'Secourisme', 2 => 'Incendie']);
    } finally {
        // The suite assumes a schemaless :memory: database: never leak the table.
        Schema::dropIfExists('equipe');
    }
});

afterEach(function () {
    Schema::dropIfExists('ob_list_columns');
    Schema::dropIfExists('ob_saved_search');
});

// ── Shared menu entries (Paramétrage, Monitoring) ───────────────────────────

test('Paramétrage and Monitoring send a user without their main permission to the first tab they may open', function () {
    $only = function (int $fid): User {
        /** @var User&MockInterface $user */
        $user = Mockery::mock(User::class)->makePartial();
        $user->forceFill(['P_ID' => 1, 'P_SECTION' => 1, 'P_ACTIF' => 1, 'GP_ID' => 2]);
        $user->shouldReceive('hasPermission')->andReturnUsing(fn (int $f) => $f === $fid);

        return $user;
    };

    $this->actingAs($only(54))->get('/admin/references')->assertRedirect(route('admin.document-templates.index'));
    $this->actingAs($only(14))->get('/admin/references')->assertRedirect(route('admin.document-templates.index'));
    $this->actingAs($only(20))->get('/admin/monitoring?tab=logs')->assertForbidden();
    $this->actingAs($only(49))->get('/admin/monitoring?tab=connected-users')->assertForbidden();
    $this->actingAs($only(20))->get('/admin/connected-users')->assertNotFound();
});
