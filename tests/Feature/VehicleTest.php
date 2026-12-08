<?php

use App\Http\Middleware\RequireFeature;
use App\Models\User;
use App\Services\NavigationService;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Mockery\MockInterface;

// ── Helpers ──────────────────────────────────────────────────────────────────

/**
 * Stub NavigationService so the layout's view composer never hits the DB.
 */
function vehiculeStubNav(): void
{
    $nav = Mockery::mock(NavigationService::class);
    $nav->shouldReceive('getNavGroups')->andReturn([]);
    $nav->shouldReceive('getPinnedShortcuts')->andReturn([]);
    app()->instance(NavigationService::class, $nav);
}

/**
 * Build a minimal fake User (no DB required). hasPermission() returns true so
 * permission-gated fleet actions are reachable.
 */
function vehiculeFakeUser(): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill([
        'P_ID' => 1, 'P_NOM' => 'Test', 'P_PRENOM' => 'User',
        'P_SECTION' => 1, 'P_ACTIF' => 1, 'P_MDP' => bcrypt('secret'),
    ]);
    $user->shouldReceive('hasPermission')->andReturn(true);

    return $user;
}

beforeEach(function () {
    vehiculeStubNav();
    $this->withoutMiddleware([ValidateCsrfToken::class, RequireFeature::class]);
});

// ── Access control ───────────────────────────────────────────────────────────

test('unauthenticated users are redirected from /logistics/vehicles to login', function () {
    $this->get('/logistics/vehicles')->assertRedirect('/login');
});

test('unauthenticated users are redirected from the vehicle exports to login', function () {
    $this->get('/logistics/vehicles/export/xls')->assertRedirect('/login');
    $this->get('/logistics/vehicles/export/csv')->assertRedirect('/login');
    $this->get('/logistics/vehicles/export/pdf')->assertRedirect('/login');
});

test('every list with a PDF export registers its route', function () {
    foreach (['vehicle', 'company', 'consumable', 'equipment', 'replacement', 'unavailability', 'event', 'personnel', 'personnel.qualifications', 'duty.on-call'] as $name) {
        expect(route("{$name}.export.pdf"))->toEndWith('/export/pdf');
    }
});

test('the vehicle export routes are registered', function () {
    expect(route('vehicle.export.xls'))->toContain('/logistics/vehicles/export/xls');
    expect(route('vehicle.export.csv'))->toContain('/logistics/vehicles/export/csv');
    expect(route('vehicle.export.pdf'))->toContain('/logistics/vehicles/export/pdf');
});

// ── Legacy bridge redirects ──────────────────────────────────────────────────

test('legacy vehicule.php redirects to vehicle.index', function () {
    $this->actingAs(vehiculeFakeUser())
        ->get('/legacy/vehicule.php')
        ->assertRedirect(route('vehicle.index'));
});

test('legacy upd_vehicule.php with vehicule param redirects to vehicle.show', function () {
    $this->actingAs(vehiculeFakeUser())
        ->get('/legacy/upd_vehicule.php?vehicule=7')
        ->assertRedirect(route('vehicle.show', 7));
});

test('legacy upd_vehicule.php without params redirects to vehicle.index', function () {
    $this->actingAs(vehiculeFakeUser())
        ->get('/legacy/upd_vehicule.php')
        ->assertRedirect(route('vehicle.index'));
});

// Vehicle index: see VehicleListSearchTest.
