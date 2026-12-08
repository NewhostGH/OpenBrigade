<?php

/*
 * OpenBrigade
 * Copyright (C) 2026 Maximilian NEU
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, see <https://www.gnu.org/licenses/>.
 */

use App\Http\Controllers\DutyRosterController;
use App\Models\User;
use App\Services\DutyAutoFillService;
use App\Services\DutyRosterService;
use App\Services\NotificationService;
use App\Services\SectionScopeService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;

/*
 * Duty roster (#21, legacy tableau_garde_create.php / _status.php): one GAR
 * activity per day with day and night shifts, required competences,
 * vehicles, salaried staff and chiefs; hide / publish / delete; rotation.
 */

beforeEach(function () {
    Schema::create('type_garde', function ($t): void {
        $t->integer('EQ_ID')->primary();
        $t->integer('S_ID');
        $t->string('EQ_NOM');
        foreach (['EQ_JOUR', 'EQ_NUIT', 'EQ_PERSONNEL1', 'EQ_PERSONNEL2', 'EQ_VEHICULES', 'EQ_SPP', 'EQ_REGIME_TRAVAIL', 'ASSURE_PAR1', 'ASSURE_PAR2'] as $c) {
            $t->integer($c)->default(0);
        }
        $t->time('EQ_DEBUT1')->nullable();
        $t->time('EQ_FIN1')->nullable();
        $t->float('EQ_DUREE1')->default(0);
        $t->time('EQ_DEBUT2')->nullable();
        $t->time('EQ_FIN2')->nullable();
        $t->float('EQ_DUREE2')->default(0);
        $t->date('ASSURE_PAR_DATE')->nullable();
        $t->string('EQ_LIEU')->nullable();
        $t->string('EQ_ADDRESS')->nullable();
        $t->integer('EQ_ORDER')->default(1);
        $t->integer('EQ_DEFAULT')->default(0);
    });
    Schema::create('garde_competences', function ($t): void {
        $t->increments('GC_ID');
        $t->integer('EQ_ID');
        $t->integer('EH_ID');
        $t->integer('PS_ID');
        $t->integer('NB');
    });
    Schema::create('planning_garde_status', function ($t): void {
        $t->integer('S_ID');
        $t->integer('PGS_YEAR');
        $t->integer('PGS_MONTH');
        $t->integer('EQ_ID');
        $t->string('PGS_STATUS', 5);
    });
    Schema::create('evenement', function ($t): void {
        $t->integer('E_CODE')->primary();
        $t->string('TE_CODE');
        $t->integer('S_ID');
        $t->integer('E_EQUIPE')->nullable();
        $t->integer('E_PARENT')->nullable();
        $t->string('E_LIBELLE');
        $t->string('E_LIEU')->default('');
        $t->string('E_ADDRESS')->nullable();
        foreach (['E_NB', 'E_PARTIES', 'E_OPEN_TO_EXT', 'E_CLOSED', 'E_CANCELED', 'E_VISIBLE_INSIDE', 'E_ALLOW_REINFORCEMENT', 'E_MAIL1', 'E_MAIL2', 'E_MAIL3',
            'TAV_ID', 'E_FLAG1', 'E_VISIBLE_OUTSIDE', 'E_REPAS', 'E_TRANSPORT', 'E_EXTERIEUR', 'E_COLONNE_RENFORT', 'E_ANOMALIE', 'E_CREATED_BY'] as $c) {
            $t->integer($c)->default(0);
        }
        $t->dateTime('E_CREATE_DATE')->nullable();
    });
    Schema::create('evenement_horaire', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('EH_ID');
        $t->date('EH_DATE_DEBUT');
        $t->date('EH_DATE_FIN');
        $t->time('EH_DEBUT');
        $t->time('EH_FIN');
        $t->float('EH_DUREE');
        $t->string('EH_DESCRIPTION')->nullable();
        $t->integer('SECTION_GARDE')->default(0);
    });
    Schema::create('evenement_competences', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('EH_ID');
        $t->integer('PS_ID');
        $t->integer('NB');
    });
    Schema::create('evenement_participation', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('EH_ID');
        $t->integer('P_ID');
        $t->integer('EP_BY')->nullable();
        $t->dateTime('EP_DATE')->nullable();
        $t->integer('EP_FLAG1')->default(0);
        $t->float('EP_DUREE')->nullable();
        $t->integer('EP_ABSENT')->default(0);
        $t->unique(['P_ID', 'E_CODE', 'EH_ID']);
    });
    foreach (['evenement_vehicule' => 'V_ID', 'evenement_chef' => 'E_CHEF'] as $table => $col) {
        Schema::create($table, function ($t) use ($col, $table): void {
            $t->integer('E_CODE');
            if ($table === 'evenement_vehicule') {
                $t->integer('EH_ID');
            }
            $t->integer($col);
        });
    }
    foreach (['evenement_materiel', 'evenement_equipe'] as $table) {
        Schema::create($table, fn ($t) => $t->integer('E_CODE'));
    }
    Schema::create('vehicule', function ($t): void {
        $t->integer('V_ID')->primary();
        $t->integer('S_ID');
        $t->integer('EQ_ID')->nullable();
        $t->string('VP_ID');
    });
    Schema::create('section', function ($t): void {
        $t->integer('S_ID')->primary();
        $t->integer('S_PARENT')->default(0);
        $t->integer('S_ORDER')->default(0);
        $t->string('S_CODE')->default('');
    });
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->string('P_NOM');
        $t->string('P_PRENOM');
        $t->string('P_EMAIL')->default('');
        $t->string('P_PHONE')->nullable();
        $t->string('P_STATUT')->default('BEN');
        $t->string('P_REGIME')->nullable();
        $t->integer('P_SECTION');
        $t->integer('P_OLD_MEMBER')->default(0);
    });
    Schema::create('indisponibilite', function ($t): void {
        $t->integer('P_ID');
        $t->date('I_DEBUT');
        $t->date('I_FIN');
        $t->string('I_STATUS');
    });
    Schema::create('disponibilite', function ($t): void {
        $t->integer('P_ID');
        $t->date('D_DATE');
        $t->integer('PERIOD_ID');
    });
    Schema::create('qualification', function ($t): void {
        $t->integer('P_ID');
        $t->integer('PS_ID');
        $t->string('Q_VAL')->nullable();
        $t->date('Q_EXPIRATION')->nullable();
    });
    Schema::create('poste', function ($t): void {
        $t->integer('PS_ID')->primary();
        $t->integer('PH_LEVEL')->nullable();
    });
    Schema::create('ob_personnel_section', function ($t): void {
        $t->integer('person_id');
        $t->integer('section_id');
    });
    Schema::create('ob_user_assignment', function ($t): void {
        $t->integer('person_id');
        $t->integer('section_id');
        $t->integer('group_id');
    });

    DB::table('section')->insert([
        ['S_ID' => 30, 'S_PARENT' => 0, 'S_ORDER' => 1, 'S_CODE' => 'CIS'],
        ['S_ID' => 31, 'S_PARENT' => 30, 'S_ORDER' => 1, 'S_CODE' => 'EQ-A'],
        ['S_ID' => 32, 'S_PARENT' => 30, 'S_ORDER' => 2, 'S_CODE' => 'EQ-B'],
    ]);
    DB::table('type_garde')->insert([
        'EQ_ID' => 7, 'S_ID' => 30, 'EQ_NOM' => 'Garde CIS', 'EQ_JOUR' => 1, 'EQ_NUIT' => 1, 'EQ_PERSONNEL1' => 4, 'EQ_PERSONNEL2' => 3,
        'EQ_DEBUT1' => '08:00', 'EQ_FIN1' => '20:00', 'EQ_DUREE1' => 12, 'EQ_DEBUT2' => '20:00', 'EQ_FIN2' => '08:00', 'EQ_DUREE2' => 12,
        'EQ_VEHICULES' => 1,
    ]);
    DB::table('garde_competences')->insert(['EQ_ID' => 7, 'EH_ID' => 1, 'PS_ID' => 102, 'NB' => 2]);
    DB::table('vehicule')->insert([['V_ID' => 1, 'S_ID' => 30, 'EQ_ID' => 7, 'VP_ID' => 'OP'], ['V_ID' => 2, 'S_ID' => 30, 'EQ_ID' => 7, 'VP_ID' => 'PAN']]);
    DB::table('pompier')->insert([
        ['P_ID' => 1, 'P_NOM' => 'Pro', 'P_PRENOM' => 'Paul', 'P_EMAIL' => 'paul@brigade.test', 'P_STATUT' => 'SAL', 'P_REGIME' => '24h', 'P_SECTION' => 30],
        ['P_ID' => 2, 'P_NOM' => 'Chef', 'P_PRENOM' => 'Anne', 'P_EMAIL' => 'anne@brigade.test', 'P_STATUT' => 'BEN', 'P_REGIME' => null, 'P_SECTION' => 30],
    ]);
    DB::table('ob_user_assignment')->insert(['person_id' => 2, 'section_id' => 30, 'group_id' => 1000]); // generic "Chef de section"

    $mailer = Mockery::mock(NotificationService::class);
    $mailer->shouldReceive('isMailAllowed')->andReturn(true);
    app()->instance(NotificationService::class, $mailer);
    (require database_path('migrations/6.0.0/2026_10_31_000300_create_notification_engine_tables.php'))->up();
    Bus::fake();
});

afterEach(function () {
    (require database_path('migrations/6.0.0/2026_10_31_000300_create_notification_engine_tables.php'))->down();
    foreach (['type_garde', 'garde_competences', 'planning_garde_status', 'evenement', 'evenement_horaire', 'evenement_competences',
        'evenement_participation', 'evenement_vehicule', 'evenement_chef', 'evenement_materiel', 'evenement_equipe', 'vehicule', 'section',
        'pompier', 'indisponibilite', 'ob_user_assignment', 'disponibilite', 'qualification', 'poste', 'ob_personnel_section'] as $table) {
        Schema::dropIfExists($table);
    }
});

function rosterUser(): User
{
    return (new User)->forceFill(['P_ID' => 2, 'P_PRENOM' => 'Anne', 'P_NOM' => 'Chef']);
}

test('creating a month makes one hidden activity per chosen day with both shifts', function () {
    $roster = app(DutyRosterService::class);
    $created = $roster->create(7, 2026, 11, [7, 8], vehicles: true, salaried: true, by: rosterUser());

    expect($created)->toBe(2)
        ->and($roster->status(7, 2026, 11))->toBe('HIDE')
        ->and(DB::table('evenement')->where('E_VISIBLE_INSIDE', 0)->count())->toBe(2)
        ->and(DB::table('evenement_horaire')->count())->toBe(4)
        ->and(DB::table('evenement_horaire')->where('EH_ID', 2)->value('EH_DATE_FIN'))->toBe('2026-11-08') // night ends next morning
        ->and(DB::table('evenement_competences')->where('EH_ID', 1)->where('PS_ID', 0)->value('NB'))->toBe(4)
        ->and(DB::table('evenement_competences')->where('PS_ID', 102)->count())->toBe(2) // day shifts only
        ->and(DB::table('evenement_vehicule')->distinct()->pluck('V_ID')->all())->toBe([1]) // operational only
        ->and(DB::table('evenement_participation')->where('P_ID', 1)->where('EP_FLAG1', 1)->count())->toBe(4) // 24h salaried: day + night
        ->and(DB::table('evenement_chef')->distinct()->pluck('E_CHEF')->all())->toBe([2]);

    expect($roster->create(7, 2026, 11, null, false, false, rosterUser()))->toBe(0); // already exists
});

test('the grid shows each shift staffing against the requirement', function () {
    $roster = app(DutyRosterService::class);
    $roster->create(7, 2026, 11, [7], vehicles: false, salaried: true, by: rosterUser());

    $row = $roster->grid(7, 2026, 11)[0];
    expect($row['date']->toDateString())->toBe('2026-11-07')
        ->and($row['shifts'][1]['filled'])->toBe(1)
        ->and($row['shifts'][1]['required'])->toBe(4)
        ->and($row['shifts'][2]['required'])->toBe(3)
        ->and($row['shifts'][1]['people'][0]['salaried'])->toBeTrue();
});

test('publishing shows the activities and mails each person their shifts; deleting removes everything', function () {
    $roster = app(DutyRosterService::class);
    $roster->create(7, 2026, 11, [7, 8], vehicles: false, salaried: true, by: rosterUser());

    $mails = $roster->setPublished(7, 2026, 11, true, mail: true, by: rosterUser());
    expect($roster->status(7, 2026, 11))->toBe('READY')
        ->and(DB::table('evenement')->where('E_VISIBLE_INSIDE', 1)->count())->toBe(2)
        ->and($mails)->toBe(1)
        ->and(DB::table('ob_mail_queue')->value('body_text'))->toContain('Nuit (20:00–08:00)');

    expect($roster->delete(7, 2026, 11))->toBe(2)
        ->and(DB::table('evenement')->count())->toBe(0)
        ->and(DB::table('evenement_participation')->count())->toBe(0)
        ->and($roster->status(7, 2026, 11))->toBeNull();
});

test('with a two-team regime the centre sub-sections take turns day after day', function () {
    DB::table('type_garde')->update(['EQ_REGIME_TRAVAIL' => 2, 'ASSURE_PAR1' => 30, 'ASSURE_PAR_DATE' => '2026-11-01']);
    $type = DB::table('type_garde')->first();
    $roster = app(DutyRosterService::class);

    expect($roster->sectionOnDuty($type, CarbonImmutable::parse('2026-11-01'), 1))->toBe(31)
        ->and($roster->sectionOnDuty($type, CarbonImmutable::parse('2026-11-02'), 1))->toBe(32)
        ->and($roster->sectionOnDuty($type, CarbonImmutable::parse('2026-11-03'), 1))->toBe(31)
        ->and($roster->sectionOnDuty($type, CarbonImmutable::parse('2026-11-03'), 2))->toBe(0); // no night rotation set
});

test('a month parameter keeps its month even on the 31st', function () {
    $this->travelTo(CarbonImmutable::parse('2026-10-31 10:00'));
    $scope = Mockery::mock(SectionScopeService::class);
    $scope->shouldReceive('visibleSectionIds')->andReturn(null);
    app()->instance(SectionScopeService::class, $scope);

    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->shouldReceive('hasPermissionInSection')->andReturn(true);
    $request = Request::create('/operations/duty/roster', 'GET', ['type' => 7, 'month' => '2026-11']);
    $request->setUserResolver(fn () => $user);

    $view = app(DutyRosterController::class)->index($request);

    expect($view->getData()['month']->format('Y-m'))->toBe('2026-11');
});

test('duty views list shifts with their people; a hidden month only shows to managers', function () {
    $roster = app(DutyRosterService::class);
    $roster->create(7, 2026, 11, [7], vehicles: false, salaried: true, by: rosterUser());
    $range = [CarbonImmutable::parse('2026-11-01'), CarbonImmutable::parse('2026-11-30')];

    /** @var User&MockInterface $manager */
    $manager = Mockery::mock(User::class)->makePartial();
    $manager->shouldReceive('hasPermissionInSection')->andReturn(true);
    /** @var User&MockInterface $member */
    $member = Mockery::mock(User::class)->makePartial();
    $member->shouldReceive('hasPermissionInSection')->andReturn(false);

    $shifts = $roster->shiftsBetween(...[...$range, $manager]);
    expect($shifts)->toHaveCount(2)
        ->and($shifts[0]['people'][0]['name'])->toBe('PRO Paul')
        ->and($shifts[1]['end']->toDateString())->toBe('2026-11-08')
        ->and($roster->shiftsBetween(...[...$range, $member]))->toBe([]);

    $roster->setPublished(7, 2026, 11, true, mail: false, by: rosterUser());
    expect($roster->shiftsBetween(...[...$range, $member]))->toHaveCount(2);
});

function fillDay(array $people, string $date, array $periods): void
{
    foreach ($people as $pid) {
        foreach ($periods as $period) {
            DB::table('disponibilite')->insert(['P_ID' => $pid, 'D_DATE' => $date, 'PERIOD_ID' => $period]);
        }
    }
}

test('filling takes available members, competence holders first, fewest hours first', function () {
    $this->travelTo(CarbonImmutable::parse('2026-11-01 09:00'));
    $scope = Mockery::mock(SectionScopeService::class);
    $scope->shouldReceive('descendantIds')->andReturn([30, 31, 32]);
    app()->instance(SectionScopeService::class, $scope);

    DB::table('poste')->insert(['PS_ID' => 102, 'PH_LEVEL' => 2]);
    foreach (range(10, 16) as $pid) {
        DB::table('pompier')->insert(['P_ID' => $pid, 'P_NOM' => 'M'.$pid, 'P_PRENOM' => 'X', 'P_STATUT' => 'BEN', 'P_SECTION' => 31]);
    }
    // 10 and 11 hold PSE1 (102); 12 held it but it expired.
    DB::table('qualification')->insert([
        ['P_ID' => 10, 'PS_ID' => 102, 'Q_VAL' => '1', 'Q_EXPIRATION' => '2027-01-01'],
        ['P_ID' => 11, 'PS_ID' => 102, 'Q_VAL' => '1', 'Q_EXPIRATION' => null],
        ['P_ID' => 12, 'PS_ID' => 102, 'Q_VAL' => '1', 'Q_EXPIRATION' => '2026-10-01'],
    ]);
    // Day of the 7th: 10-15 free (16 is not); night: only 14 and 15.
    fillDay([10, 11, 12, 13, 14, 15], '2026-11-07', [1, 2]);
    fillDay([14, 15], '2026-11-07', [3, 4]);
    DB::table('indisponibilite')->insert(['P_ID' => 13, 'I_DEBUT' => '2026-11-07', 'I_FIN' => '2026-11-07', 'I_STATUS' => 'VAL']);

    $roster = app(DutyRosterService::class);
    $roster->create(7, 2026, 11, [7], vehicles: false, salaried: false, by: rosterUser());
    $result = app(DutyAutoFillService::class)->fill(7, 2026, 11, rosterUser());

    $day = DB::table('evenement_participation')->where('EH_ID', 1)->pluck('P_ID')->sort()->values()->all();
    $night = DB::table('evenement_participation')->where('EH_ID', 2)->pluck('P_ID')->sort()->values()->all();

    // Day: 2 PSE1 slots → 10, 11; 2 general slots → 12, 14 (13 absent, 16 not available).
    expect($day)->toBe([10, 11, 12, 14])
        // Night: 14 is on the day shift (bonus) and 15 is free; one slot stays empty.
        ->and($night)->toBe([14, 15])
        ->and($result)->toBe(['assigned' => 6, 'missing' => 1]);

    // Filling again adds nobody new.
    expect(app(DutyAutoFillService::class)->fill(7, 2026, 11, rosterUser())['assigned'])->toBe(0);
});
