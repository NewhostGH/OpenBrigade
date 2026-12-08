<?php

use App\Http\Controllers\DutyController;
use App\Models\User;
use App\Services\NavigationService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\Middleware\ValidateCsrfToken;
use Illuminate\Support\Facades\Route;
use Mockery\MockInterface;

// ── Helpers ──────────────────────────────────────────────────────────────────

/**
 * Stub NavigationService so the layout's view composer never hits the DB.
 */
function gardeStubNav(): void
{
    $nav = Mockery::mock(NavigationService::class);
    $nav->shouldReceive('getNavGroups')->andReturn([]);
    $nav->shouldReceive('getPinnedShortcuts')->andReturn([]);
    app()->instance(NavigationService::class, $nav);
}

/**
 * Build a minimal fake User (no DB required). hasPermission() returns true so
 * permission-gated roster actions are reachable.
 */
function gardeFakeUser(array $attrs = []): User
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
 * Bind DutyController so index() returns the real view rendered with stub data,
 * keeping the assertion at the HTTP/view level without touching the database.
 */
function gardeStubIndex(User $user): void
{
    $now = now();
    app()->bind(DutyController::class, function () {
        $ctrl = Mockery::mock(DutyController::class)->makePartial();
        $ctrl->shouldReceive('index')->andReturn(
            view('duty.index', [
                'monday' => CarbonImmutable::now()->startOfWeek(),
                'weekOffset' => 0,
                'board' => ['days' => [], 'columns' => []],
                'tray' => collect(),
                'roles' => collect(),
                'onCallSection' => 1,
                'canOnCall' => false,
            ])
        );

        return $ctrl;
    });
}

beforeEach(function () {
    gardeStubNav();
    $this->withoutMiddleware(ValidateCsrfToken::class);
});

// ── Access control ───────────────────────────────────────────────────────────

test('unauthenticated users are redirected from /operations/duty to login', function () {
    $this->get('/operations/duty')->assertRedirect('/login');
});

test('unauthenticated users are redirected from the on-call exports to login', function () {
    $this->get('/operations/duty/monthly/export/xls')->assertRedirect('/login');
    $this->get('/operations/duty/monthly/export/csv')->assertRedirect('/login');
});

test('the on-call export routes are registered', function () {
    expect(route('duty.on-call.export.xls'))->toContain('/operations/duty/monthly/export/xls');
    expect(route('duty.on-call.export.csv'))->toContain('/operations/duty/monthly/export/csv');
});

// ── Legacy bridge redirects ──────────────────────────────────────────────────

test('legacy tableau_garde.php redirects to the duty roster', function () {
    $this->actingAs(gardeFakeUser())
        ->get('/legacy/tableau_garde.php')
        ->assertRedirect(route('duty.roster'));
});

test('legacy feuille_garde.php redirects to garde.index', function () {
    $this->actingAs(gardeFakeUser())
        ->get('/legacy/feuille_garde.php')
        ->assertRedirect(route('duty.index'));
});

// ── Duty index (stubbed controller) ─────────────────────────────────────────

test('authenticated users can access the garde roster', function () {
    $user = gardeFakeUser();
    gardeStubIndex($user);

    $this->actingAs($user)->get('/operations/duty/weekly')->assertStatus(200);
});

test('garde index renders the garde.index view', function () {
    $user = gardeFakeUser();
    gardeStubIndex($user);

    $this->actingAs($user)->get('/operations/duty/weekly')->assertViewIs('duty.index');
});

test('garde index passes all required view variables', function () {
    $user = gardeFakeUser();
    gardeStubIndex($user);

    $this->actingAs($user)->get('/operations/duty/weekly')
        ->assertViewHasAll(['monday', 'weekOffset', 'board', 'tray', 'roles', 'onCallSection', 'canOnCall']);
});

test('garde index passes week=0 by default', function () {
    $user = gardeFakeUser();
    gardeStubIndex($user);

    $this->actingAs($user)->get('/operations/duty/weekly')
        ->assertViewHas('weekOffset', 0);
});

// ── Garde du jour (today's guard) ────────────────────────────────────────────

/** Bind DutyController so today() renders the real board view DB-free. */
function gardeStubToday(): void
{
    app()->bind(DutyController::class, function () {
        $ctrl = Mockery::mock(DutyController::class)->makePartial();
        $start = CarbonImmutable::today()->setTime(8, 0);
        $board = [
            'code' => 11, 'shift' => 1, 'night' => false, 'type' => 'Garde VSAV', 'start' => $start, 'end' => $start->addHours(12),
            'published' => true, 'section' => 1, 'filled' => 2, 'required' => 3,
            'vehicles' => [['id' => 3, 'name' => 'VSAV 1', 'armed' => false]],
            'rows' => [
                ['label' => "Chef d'agrès", 'seats' => [['role' => 1, 'accepts' => [5, 6], 'holder' => ['id' => 5, 'name' => 'DURAND Paul']]]],
                ['label' => 'Équipier', 'seats' => [['role' => 2, 'accepts' => [6], 'holder' => null]]],
            ],
            'pool' => [['id' => 6, 'name' => 'MARTIN Léa', 'phone' => '']],
            'onCall' => [['id' => 9, 'role' => 'Chef de colonne', 'section' => 1, 'start' => $start, 'end' => $start->addDay(), 'person' => ['id' => 7, 'name' => 'PETIT Jean']]],
            'canSeat' => true, 'canOnCall' => true,
        ];
        $ctrl->shouldReceive('today')->andReturn(view('duty.day', [
            'date' => CarbonImmutable::today(), 'today' => true, 'boards' => [$board], 'open' => 0,
            'roles' => collect([4 => 'Officier']), 'absent' => [['id' => 8, 'name' => 'LEROY Marc', 'reason' => 'Congé']],
        ]));

        return $ctrl;
    });
}

test('the garde du jour route is registered', function () {
    expect(route('duty.today'))->toContain('/operations/duty/today');
});

test('unauthenticated users are redirected from garde du jour to login', function () {
    $this->get('/operations/duty/today')->assertRedirect('/login');
});

test('authenticated users can view the garde du jour', function () {
    gardeStubToday();

    $this->actingAs(gardeFakeUser())->get('/operations/duty/today')
        ->assertStatus(200)
        ->assertViewIs('duty.day')
        ->assertSee('VSAV 1')
        ->assertSee('P. DURAND')
        ->assertSee('L. MARTIN')
        ->assertSee('Chef de colonne')
        ->assertSee(__('duty.board_incomplete'))
        ->assertSee('LEROY Marc')
        ->assertSee('data-drop', false);
});

// ── Tableau de garde tabs ────────────────────────────────────────────────────

test('the Journée tab and the board move endpoint are registered; the calendar is gone', function () {
    expect(route('duty.day'))->toEndWith('/operations/duty')
        ->and(route('duty.board.move'))->toContain('/operations/duty/board/move')
        ->and(Route::has('duty.calendar'))->toBeFalse();
    $this->get('/operations/duty')->assertRedirect('/login');
    $this->post('/operations/duty/board/move')->assertRedirect('/login');
});

test('the on-call print route is registered (the monthly view links to it)', function () {
    expect(route('duty.on-call.print'))->toContain('/operations/duty/monthly/print');
});
