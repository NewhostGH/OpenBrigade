<?php

use App\Http\Controllers\PersonnelController;
use App\Models\User;
use App\Services\NavigationService;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;
use Tests\Support\SampleList;

// ── Helpers ──────────────────────────────────────────────────────────────────

/**
 * Stub NavigationService so the layout's view composer never hits the DB.
 */
function personnelStubNav(): void
{
    $nav = Mockery::mock(NavigationService::class);
    $nav->shouldReceive('getNavGroups')->andReturn([]);
    $nav->shouldReceive('getPinnedShortcuts')->andReturn([]);
    app()->instance(NavigationService::class, $nav);
}

/**
 * Build a minimal fake User (no DB required). hasPermission() returns true so
 * permission-gated personnel actions are reachable.
 */
function personnelFakeUser(array $attrs = []): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(array_merge([
        'P_ID' => 1,
        'P_NOM' => 'Test',
        'P_PRENOM' => 'User',
        'P_SECTION' => 1,
        'P_ACTIF' => 1,
        'P_MDP' => bcrypt('secret'),
    ], $attrs));
    $user->shouldReceive('hasPermission')->andReturn(true);

    return $user;
}

/**
 * Bind PersonnelController so index() returns the real view rendered with stub
 * data, short-circuiting the Eloquent calls so no real DB query is made.
 */
function personnelStubIndex(): void
{
    if (! Schema::hasTable('ob_list_columns')) {
        (include database_path('migrations/2026_11_08_000100_create_list_search_tables.php'))->up();
    }
    app()->bind(PersonnelController::class, function () {
        $ctrl = Mockery::mock(PersonnelController::class)->makePartial();
        $page = new LengthAwarePaginator([], 0, 100);
        $page->setPath('/personnel');
        $ctrl->shouldReceive('index')->andReturn(
            view('personnel.index', [
                'items' => $page,
                'columns' => [],
                'searchList' => new SampleList,
                'position' => 'actif',
                'category' => 'INT',
                'perPage' => 100,
            ])
        );

        return $ctrl;
    });
}

beforeEach(function () {
    personnelStubNav();
    $this->withoutMiddleware(ValidateCsrfToken::class);
});

// ── Access control ───────────────────────────────────────────────────────────

test('unauthenticated users are redirected from /personnel to login', function () {
    $this->get('/personnel')->assertRedirect('/login');
});

test('unauthenticated users are redirected from personnel show to login', function () {
    $this->get('/personnel/1')->assertRedirect('/login');
});

test('the personnel edit form is a modal of the record, not a page', function () {
    $this->get('/personnel/1?modal=edit')->assertRedirect('/login');
    $this->get('/personnel/1/edit')->assertNotFound();
});

test('unauthenticated users are redirected from the qualifications exports to login', function () {
    $this->get('/personnel/qualifications/export/xls')->assertRedirect('/login');
    $this->get('/personnel/qualifications/export/csv')->assertRedirect('/login');
});

test('the qualifications export routes are registered', function () {
    expect(route('personnel.qualifications.export.xls'))->toContain('/personnel/qualifications/export/xls');
    expect(route('personnel.qualifications.export.csv'))->toContain('/personnel/qualifications/export/csv');
});

// ── Legacy bridge redirects ──────────────────────────────────────────────────

test('legacy personnel.php redirects to personnel.index', function () {
    $this->actingAs(personnelFakeUser())
        ->get('/legacy/personnel.php')
        ->assertRedirect(route('personnel.index'));
});

test('legacy upd_personnel.php with pompier param redirects to personnel.show', function () {
    $this->actingAs(personnelFakeUser())
        ->get('/legacy/upd_personnel.php?pompier=42')
        ->assertRedirect(route('personnel.show', 42));
});

test('legacy upd_personnel.php with id param redirects to personnel.show', function () {
    $this->actingAs(personnelFakeUser())
        ->get('/legacy/upd_personnel.php?id=99')
        ->assertRedirect(route('personnel.show', 99));
});

test('legacy upd_personnel.php without params redirects to personnel.index', function () {
    $this->actingAs(personnelFakeUser())
        ->get('/legacy/upd_personnel.php')
        ->assertRedirect(route('personnel.index'));
});

// ── Personnel index (stubbed controller) ─────────────────────────────────────

test('authenticated users can access the personnel list', function () {
    personnelStubIndex();
    $this->actingAs(personnelFakeUser())->get('/personnel')->assertStatus(200);
});

test('personnel index renders the personnel.index view', function () {
    personnelStubIndex();
    $this->actingAs(personnelFakeUser())->get('/personnel')->assertViewIs('personnel.index');
});

afterEach(function () {
    Schema::dropIfExists('ob_list_columns');
    Schema::dropIfExists('ob_saved_search');
});
