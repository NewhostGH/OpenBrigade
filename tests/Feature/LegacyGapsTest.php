<?php

use App\Http\Controllers\QuickSearchController;
use App\Models\User;
use App\Services\DutyStaffingService;
use App\Services\EventNotificationService;
use App\Services\QualificationService;
use App\Services\SectionScopeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

/*
 * #126 small legacy gaps: bulk competence entry (save_qualif2.php), duty
 * staffing grid (evenement_garde.php), absences export (indispo_list_xls.php)
 * and the navbar quick search (livesearch.php).
 */

beforeEach(function () {
    Schema::create('section', function ($t): void {
        $t->integer('S_ID')->primary();
        $t->integer('S_PARENT')->default(0);
        $t->string('S_CODE')->default('');
    });
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->string('P_NOM');
        $t->string('P_PRENOM');
        $t->string('P_CODE')->default('');
        $t->string('P_STATUT')->default('BEN');
        $t->integer('P_SECTION');
        $t->integer('P_OLD_MEMBER')->default(0);
        $t->integer('GP_ID')->default(0);
    });
    Schema::create('poste', function ($t): void {
        $t->integer('PS_ID')->primary();
        $t->string('TYPE');
        $t->string('DESCRIPTION')->nullable();
        $t->integer('F_ID')->default(4);
        $t->integer('PS_USER_MODIFIABLE')->default(0);
        $t->integer('PS_EXPIRABLE')->default(0);
        $t->string('PH_CODE')->nullable();
        $t->integer('PH_LEVEL')->nullable();
    });
    Schema::create('poste_hierarchie', function ($t): void {
        $t->string('PH_CODE')->primary();
        $t->integer('PH_UPDATE_LOWER_EXPIRY')->default(0);
        $t->integer('PH_UPDATE_MANDATORY')->default(0);
    });
    Schema::create('qualification', function ($t): void {
        $t->integer('P_ID');
        $t->integer('PS_ID');
        $t->string('Q_VAL')->nullable();
        $t->date('Q_EXPIRATION')->nullable();
        $t->integer('Q_UPDATED_BY')->nullable();
        $t->dateTime('Q_UPDATE_DATE')->nullable();
    });
    Schema::create('ob_personnel_section', function ($t): void {
        $t->integer('person_id');
        $t->integer('section_id');
    });

    DB::table('section')->insert([['S_ID' => 30, 'S_CODE' => 'CIS'], ['S_ID' => 40, 'S_CODE' => 'AUTRE']]);
    DB::table('pompier')->insert([
        ['P_ID' => 1, 'P_NOM' => 'Martin', 'P_PRENOM' => 'Anne', 'P_STATUT' => 'BEN', 'P_SECTION' => 30],
        ['P_ID' => 2, 'P_NOM' => 'Bernard', 'P_PRENOM' => 'Paul', 'P_STATUT' => 'BEN', 'P_SECTION' => 30],
        ['P_ID' => 3, 'P_NOM' => 'Durand', 'P_PRENOM' => 'Luc', 'P_STATUT' => 'BEN', 'P_SECTION' => 40],
        ['P_ID' => 4, 'P_NOM' => 'Marchal', 'P_PRENOM' => 'Eve', 'P_STATUT' => 'EXT', 'P_SECTION' => 30],
    ]);
    DB::table('poste')->insert([
        ['PS_ID' => 10, 'TYPE' => 'PSE1', 'F_ID' => 4, 'PS_USER_MODIFIABLE' => 0],
        ['PS_ID' => 11, 'TYPE' => 'PERMIS', 'F_ID' => 4, 'PS_USER_MODIFIABLE' => 1],
    ]);

    $scope = Mockery::mock(SectionScopeService::class);
    $scope->shouldReceive('apply')->andReturnUsing(fn ($q) => $q);
    $scope->shouldReceive('descendantIds')->andReturnUsing(fn (int $id) => [$id]);
    $scope->shouldReceive('visibleSectionIds')->andReturn([30]);
    app()->instance(SectionScopeService::class, $scope);
});

afterEach(function () {
    foreach (['section', 'pompier', 'poste', 'poste_hierarchie', 'qualification', 'ob_personnel_section', 'evenement', 'evenement_horaire',
        'evenement_participation', 'evenement_chef', 'disponibilite', 'indisponibilite'] as $table) {
        Schema::dropIfExists($table);
    }
});

/** A user holding permission 4 (and 6, 37 when asked) in section 30 only. */
function gapUser(int $pid = 1, array $permissions = [4, 6]): User
{
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(['P_ID' => $pid, 'P_SECTION' => 30]);
    $user->shouldReceive('hasPermissionInSection')->andReturnUsing(fn (int $p, int $s) => in_array($p, $permissions, true) && $s === 30);
    $user->shouldReceive('hasPermission')->andReturnUsing(fn (int $p) => in_array($p, $permissions, true));

    return $user;
}

test('a competence is edited with its own permission in the member section, or by the member when allowed', function () {
    $service = app(QualificationService::class);
    $pse = $service->poste(10);
    $permis = $service->poste(11);

    expect($service->canEdit(gapUser(), $pse, 2, 30))->toBeTrue()
        ->and($service->canEdit(gapUser(), $pse, 3, 40))->toBeFalse()
        ->and($service->canEdit(gapUser(3, []), $pse, 3, 40))->toBeFalse()
        ->and($service->canEdit(gapUser(3, []), $permis, 3, 40))->toBeTrue(); // PS_USER_MODIFIABLE, self
});

test('the bulk entry grants, changes and removes one competence, skipping members out of reach', function () {
    DB::table('qualification')->insert([
        ['P_ID' => 2, 'PS_ID' => 10, 'Q_VAL' => '1'],
        ['P_ID' => 3, 'PS_ID' => 10, 'Q_VAL' => '1'],
    ]);
    $service = app(QualificationService::class);
    $pse = $service->poste(10);

    $rows = collect($service->bulkRows(gapUser(), $pse, null))->keyBy('id');
    expect($rows->keys()->all())->toBe([2, 3, 1]) // externals excluded, by name
        ->and($rows[2]['val'])->toBe(1)
        ->and($rows[3]['editable'])->toBeFalse();

    $changed = $service->bulkSave(gapUser(), $pse, [
        1 => ['val' => 2, 'expiration' => '2027-06-30'],
        2 => ['val' => 0, 'expiration' => null],
        3 => ['val' => 0, 'expiration' => null], // other section: ignored
    ]);

    expect($changed)->toBe(2)
        ->and(DB::table('qualification')->where(['P_ID' => 1, 'PS_ID' => 10])->value('Q_VAL'))->toBe('2')
        ->and(DB::table('qualification')->where(['P_ID' => 1, 'PS_ID' => 10])->value('Q_EXPIRATION'))->toBe('2027-06-30')
        ->and(DB::table('qualification')->where(['P_ID' => 2, 'PS_ID' => 10])->exists())->toBeFalse()
        ->and(DB::table('qualification')->where(['P_ID' => 3, 'PS_ID' => 10])->exists())->toBeTrue();
});

describe('duty staffing', function () {
    beforeEach(function () {
        Schema::create('evenement', function ($t): void {
            $t->integer('E_CODE')->primary();
            $t->string('TE_CODE');
            $t->integer('S_ID');
            $t->string('E_LIBELLE')->default('Garde');
            $t->integer('E_CHEF')->nullable();
            $t->integer('E_CANCELED')->default(0);
        });
        Schema::create('evenement_horaire', function ($t): void {
            $t->integer('E_CODE');
            $t->integer('EH_ID');
            $t->date('EH_DATE_DEBUT');
            $t->time('EH_DEBUT');
            $t->time('EH_FIN');
            $t->float('EH_DUREE');
        });
        Schema::create('evenement_participation', function ($t): void {
            $t->integer('E_CODE');
            $t->integer('EH_ID');
            $t->integer('P_ID');
            $t->integer('EP_BY')->nullable();
            $t->dateTime('EP_DATE')->nullable();
            $t->integer('TP_ID')->default(0);
            $t->float('EP_DUREE')->nullable();
            $t->integer('EP_ABSENT')->default(0);
            $t->integer('EP_FLAG1')->default(0);
            $t->integer('EP_REMINDER')->default(0);
        });
        Schema::create('evenement_chef', function ($t): void {
            $t->integer('E_CODE');
            $t->integer('E_CHEF');
        });
        Schema::create('disponibilite', function ($t): void {
            $t->integer('P_ID');
            $t->date('D_DATE');
            $t->integer('PERIOD_ID');
        });
        Schema::create('indisponibilite', function ($t): void {
            $t->integer('P_ID');
            $t->date('I_DEBUT');
            $t->date('I_FIN');
            $t->string('I_STATUS');
            $t->dateTime('I_CANCEL')->nullable();
        });

        DB::table('evenement')->insert([['E_CODE' => 500, 'TE_CODE' => 'GAR', 'S_ID' => 30], ['E_CODE' => 501, 'TE_CODE' => 'DPS', 'S_ID' => 30]]);
        DB::table('evenement_horaire')->insert([
            ['E_CODE' => 500, 'EH_ID' => 1, 'EH_DATE_DEBUT' => '2026-11-07', 'EH_DEBUT' => '08:00', 'EH_FIN' => '20:00', 'EH_DUREE' => 12],
            ['E_CODE' => 500, 'EH_ID' => 2, 'EH_DATE_DEBUT' => '2026-11-07', 'EH_DEBUT' => '20:00', 'EH_FIN' => '08:00', 'EH_DUREE' => 12],
        ]);

        $notifications = Mockery::mock(EventNotificationService::class);
        $notifications->shouldReceive('wantsReminder')->andReturn(false);
        $notifications->shouldReceive('added')->andReturn(1);
        $notifications->shouldReceive('removed')->andReturn(1);
        app()->instance(EventNotificationService::class, $notifications);
    });

    test('only duty events are staffed, by permission 6 in the organising section or a chief', function () {
        $service = app(DutyStaffingService::class);
        $event = $service->event(500);
        DB::table('evenement_chef')->insert(['E_CODE' => 500, 'E_CHEF' => 3]);

        expect($service->event(501))->toBeNull()
            ->and($service->canStaff(gapUser(), $event))->toBeTrue()
            ->and($service->canStaff(gapUser(2, []), $event))->toBeFalse()
            ->and($service->canStaff(gapUser(3, []), $event))->toBeTrue();
    });

    test('the grid flags availability and absences, then saving syncs the registrations', function () {
        $service = app(DutyStaffingService::class);
        $event = $service->event(500);
        $shifts = $service->shifts(500);
        // Day shift 08:00-20:00 covers periods 1-3; the night also needs period 4.
        DB::table('disponibilite')->insert(array_map(fn ($p) => ['P_ID' => 1, 'D_DATE' => '2026-11-07', 'PERIOD_ID' => $p], [1, 2, 3]));
        DB::table('indisponibilite')->insert(['P_ID' => 2, 'I_DEBUT' => '2026-11-06', 'I_FIN' => '2026-11-08', 'I_STATUS' => 'VAL']);
        DB::table('evenement_participation')->insert(['E_CODE' => 500, 'EH_ID' => 2, 'P_ID' => 2]);

        $rows = collect($service->grid($event, $shifts))->keyBy('id');
        expect($rows->keys()->all())->toBe([2, 1]) // registered first, then available; external and other section left out
            ->and($rows[1]['shifts'][1]['available'])->toBeTrue()
            ->and($rows[1]['shifts'][2]['available'])->toBeFalse()
            ->and($rows[2]['shifts'][1]['absent'])->toBeTrue()
            ->and($rows[2]['shifts'][2]['registered'])->toBeTrue();

        $result = $service->save($event, [1 => [1, 2], 2 => [], 3 => [1]], [1, 2], $shifts, gapUser());

        expect($result)->toBe(['added' => 2, 'removed' => 1])
            ->and(DB::table('evenement_participation')->where('P_ID', 1)->orderBy('EH_ID')->pluck('EH_ID')->all())->toBe([1, 2])
            ->and(DB::table('evenement_participation')->where('P_ID', 1)->value('EP_DUREE'))->toEqual(12)
            ->and(DB::table('evenement_participation')->whereIn('P_ID', [2, 3])->count())->toBe(0);
    });
});

test('the quick search finds members of the visible sections by name prefix', function () {
    $user = gapUser(1, [40]);
    $request = Request::create('/quick-search', 'GET', ['q' => 'mar']);
    $request->setUserResolver(fn () => $user);

    $names = collect((new QuickSearchController)($request, app(SectionScopeService::class))->getData(true))->pluck('name')->all();

    expect($names)->toBe(['MARTIN Anne']); // the external Marchal needs permission 37

    $request = Request::create('/quick-search', 'GET', ['q' => 'm']);
    $request->setUserResolver(fn () => $user);
    expect((new QuickSearchController)($request, app(SectionScopeService::class))->getData(true))->toBe([]);
});

test('the new routes exist and the legacy pages redirect to them', function () {
    foreach (['unavailability.export.xls', 'unavailability.export.csv', 'personnel.qualifications.bulk', 'personnel.qualifications.bulk.update',
        'duty.staffing', 'duty.staffing.update', 'quick-search', 'about'] as $name) {
        expect(Route::has($name))->toBeTrue("missing route {$name}");
    }

    $this->get('/unavailability/export/xls')->assertRedirect('/login');
    $this->get('/qualifications/bulk')->assertRedirect('/login');
    $this->get('/duty/staffing/500')->assertRedirect('/login');
});
