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

use App\Http\Controllers\DutyBoardController;
use App\Models\User;
use App\Services\DutyBoardService;
use App\Services\EventNotificationService;
use App\Services\OrganisationSetupService;
use App\Services\SectionScopeService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;

/*
 * Magnetic duty boards (UI plan item 2): the day board view model and the
 * one-move-at-a-time endpoint, with conflicts when the board changed meanwhile.
 */

beforeEach(function () {
    Schema::create('evenement', fn ($t) => [$t->integer('E_CODE'), $t->integer('S_ID'), $t->string('TE_CODE'), $t->integer('E_CANCELED')->default(0),
        $t->integer('E_VISIBLE_INSIDE')->default(1), $t->integer('E_EQUIPE')->default(90), $t->integer('E_CHEF')->nullable()]);
    Schema::create('evenement_chef', fn ($t) => [$t->integer('E_CODE'), $t->integer('E_CHEF')]);
    Schema::create('evenement_horaire', fn ($t) => [$t->integer('E_CODE'), $t->integer('EH_ID'), $t->date('EH_DATE_DEBUT'), $t->date('EH_DATE_FIN')->nullable(),
        $t->time('EH_DEBUT'), $t->time('EH_FIN'), $t->string('EH_DESCRIPTION')->nullable(), $t->float('EH_DUREE')->default(12), $t->integer('SECTION_GARDE')->default(0)]);
    Schema::create('type_garde', fn ($t) => [$t->integer('EQ_ID'), $t->string('EQ_NOM')]);
    Schema::create('section', fn ($t) => [$t->integer('S_ID'), $t->string('S_CODE'), $t->string('S_DESCRIPTION')->default('')]);
    Schema::create('evenement_competences', fn ($t) => [$t->integer('E_CODE'), $t->integer('EH_ID'), $t->integer('PS_ID'), $t->integer('NB')]);
    Schema::create('evenement_participation', fn ($t) => [$t->integer('E_CODE'), $t->integer('EH_ID'), $t->integer('P_ID'), $t->integer('EP_ABSENT')->default(0),
        $t->dateTime('EP_DATE')->nullable(), $t->integer('EP_BY')->nullable(), $t->integer('TP_ID')->default(0), $t->float('EP_DUREE')->nullable(),
        $t->integer('EP_FLAG1')->default(0), $t->integer('EP_REMINDER')->default(0)]);
    Schema::create('pompier', fn ($t) => [$t->integer('P_ID'), $t->string('P_NOM'), $t->string('P_PRENOM'), $t->integer('P_SECTION')->default(10),
        $t->integer('P_OLD_MEMBER')->default(0), $t->string('P_STATUT')->default('BEN'), $t->string('P_PHONE')->nullable()]);
    Schema::create('evenement_vehicule', fn ($t) => [$t->integer('E_CODE'), $t->integer('EH_ID'), $t->integer('V_ID')]);
    Schema::create('vehicule', fn ($t) => [$t->integer('V_ID'), $t->string('TV_CODE'), $t->string('V_INDICATIF')->nullable(), $t->string('V_IMMATRICULATION')->nullable()]);
    Schema::create('type_vehicule_role', fn ($t) => [$t->string('TV_CODE'), $t->integer('ROLE_ID'), $t->string('ROLE_NAME'), $t->integer('PS_ID')->default(0)]);
    Schema::create('poste', fn ($t) => [$t->integer('PS_ID'), $t->string('TYPE')]);
    Schema::create('qualification', fn ($t) => [$t->integer('P_ID'), $t->integer('PS_ID'), $t->string('Q_VAL')->nullable(), $t->date('Q_EXPIRATION')->nullable()]);
    Schema::create('evenement_piquets_feu', fn ($t) => [$t->integer('E_CODE'), $t->integer('EH_ID'), $t->integer('V_ID'), $t->integer('ROLE_ID'), $t->integer('P_ID')]);
    Schema::create('astreinte', function ($t): void {
        $t->increments('AS_ID');
        foreach (['S_ID', 'GP_ID', 'P_ID', 'AS_UPDATED_BY'] as $c) {
            $t->integer($c);
        }
        $t->dateTime('AS_DEBUT');
        $t->dateTime('AS_FIN');
        $t->dateTime('AS_UPDATE_DATE');
    });
    Schema::create('ob_group', fn ($t) => [$t->integer('id'), $t->string('name'), $t->string('kind'), $t->integer('org_type')->nullable(), $t->integer('ordering')->default(0)]);
    Schema::create('groupe', fn ($t) => [$t->integer('GP_ID'), $t->string('GP_DESCRIPTION')]);

    $day = CarbonImmutable::today()->toDateString();
    DB::table('section')->insert(['S_ID' => 10, 'S_CODE' => 'D26']);
    DB::table('type_garde')->insert(['EQ_ID' => 90, 'EQ_NOM' => 'Garde VSAV']);
    DB::table('evenement')->insert(['E_CODE' => 100, 'S_ID' => 10, 'TE_CODE' => 'GAR']);
    DB::table('evenement_horaire')->insert([
        ['E_CODE' => 100, 'EH_ID' => 1, 'EH_DATE_DEBUT' => $day, 'EH_DEBUT' => '08:00', 'EH_FIN' => '20:00'],
        ['E_CODE' => 100, 'EH_ID' => 2, 'EH_DATE_DEBUT' => $day, 'EH_DEBUT' => '20:00', 'EH_FIN' => '08:00'],
    ]);
    DB::table('vehicule')->insert(['V_ID' => 1, 'TV_CODE' => 'VSAV', 'V_INDICATIF' => 'VSAV 1']);
    DB::table('evenement_vehicule')->insert(['E_CODE' => 100, 'EH_ID' => 1, 'V_ID' => 1]);
    DB::table('type_vehicule_role')->insert([
        ['TV_CODE' => 'VSAV', 'ROLE_ID' => 1, 'ROLE_NAME' => "chef d'agrès"],
        ['TV_CODE' => 'VSAV', 'ROLE_ID' => 2, 'ROLE_NAME' => 'équipier'],
        ['TV_CODE' => 'VSAV', 'ROLE_ID' => 3, 'ROLE_NAME' => 'équipier'],
    ]);
    DB::table('pompier')->insert([
        ['P_ID' => 1, 'P_NOM' => 'Alpha', 'P_PRENOM' => 'Ann'],
        ['P_ID' => 2, 'P_NOM' => 'Bravo', 'P_PRENOM' => 'Bob'],
        ['P_ID' => 3, 'P_NOM' => 'Charlie', 'P_PRENOM' => 'Cy'],
    ]);
    DB::table('evenement_participation')->insert([
        ['E_CODE' => 100, 'EH_ID' => 1, 'P_ID' => 1],
        ['E_CODE' => 100, 'EH_ID' => 1, 'P_ID' => 2],
    ]);
    DB::table('ob_group')->insert(['id' => 1020, 'name' => 'Officier', 'kind' => 'role', 'org_type' => null]);

    $scope = Mockery::mock(SectionScopeService::class);
    $scope->shouldReceive('visibleSectionIds')->andReturn([10]);
    app()->instance(SectionScopeService::class, $scope);
    $setup = Mockery::mock(OrganisationSetupService::class);
    $setup->shouldReceive('activeRoleOrgTypes')->andReturn([null]);
    app()->instance(OrganisationSetupService::class, $setup);
    $notify = Mockery::mock(EventNotificationService::class);
    $notify->shouldReceive('wantsReminder')->andReturn(false);
    $notify->shouldReceive('added', 'removed')->andReturn(0);
    app()->instance(EventNotificationService::class, $notify);
});

afterEach(function () {
    foreach (['evenement', 'evenement_chef', 'evenement_horaire', 'type_garde', 'section', 'evenement_competences', 'evenement_participation',
        'pompier', 'evenement_vehicule', 'vehicule', 'type_vehicule_role', 'poste', 'qualification', 'evenement_piquets_feu',
        'astreinte', 'ob_group', 'groupe'] as $table) {
        Schema::dropIfExists($table);
    }
});

function dutyBoardUser(bool $allowed = true): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(['P_ID' => 9, 'P_SECTION' => 10]);
    $user->shouldReceive('hasPermissionInSection')->andReturn($allowed);
    $user->shouldReceive('hasPermission')->andReturn($allowed);

    return $user;
}

/** @param  array<string, mixed>  $body */
function dutyBoardMove(array $body, ?User $user = null): array
{
    $request = Request::create('/operations/duty/board/move', 'POST', $body);
    $request->setUserResolver(fn () => $user ?? dutyBoardUser());
    $response = app(DutyBoardController::class)->move($request);

    return [$response->getStatusCode(), $response->getData(true)];
}

test('the day board has one row per post and rank, and the people without a seat in the pool', function () {
    DB::table('evenement_piquets_feu')->insert(['E_CODE' => 100, 'EH_ID' => 1, 'V_ID' => 1, 'ROLE_ID' => 1, 'P_ID' => 2]);

    $boards = app(DutyBoardService::class)->day(CarbonImmutable::today(), dutyBoardUser(), [10]);
    $day = $boards[0];

    expect($boards)->toHaveCount(2)
        ->and($day['night'])->toBeFalse()
        ->and(array_column($day['rows'], 'label'))->toBe(["Chef d'agrès", 'Équipier', 'Équipier'])
        ->and($day['rows'][0]['seats'][0]['holder']['id'])->toBe(2)
        ->and(array_column($day['pool'], 'id'))->toBe([1])
        ->and($day['vehicles'][0]['armed'])->toBeFalse()
        ->and($boards[1]['pool'])->toBe([]); // nobody on the night shift
});

test('a magnet dropped on a seat seats the person, and on the pool frees the seat', function () {
    $seat = ['kind' => 'seat', 'code' => 100, 'shift' => 1, 'vehicle' => 1, 'role' => 2];

    expect(dutyBoardMove(['person' => 1, 'from' => ['kind' => 'pool', 'code' => 100, 'shift' => 1], 'to' => $seat])[0])->toBe(200)
        ->and(DB::table('evenement_piquets_feu')->value('P_ID'))->toBe(1);

    expect(dutyBoardMove(['person' => 1, 'expect' => 1, 'from' => $seat, 'to' => ['kind' => 'pool', 'code' => 100, 'shift' => 1]])[0])->toBe(200)
        ->and(DB::table('evenement_piquets_feu')->count())->toBe(0);
});

test('a seat taken meanwhile answers 409 and changes nothing', function () {
    DB::table('evenement_piquets_feu')->insert(['E_CODE' => 100, 'EH_ID' => 1, 'V_ID' => 1, 'ROLE_ID' => 2, 'P_ID' => 2]);

    [$status, $body] = dutyBoardMove(['person' => 1, 'to' => ['kind' => 'seat', 'code' => 100, 'shift' => 1, 'vehicle' => 1, 'role' => 2]]);

    expect($status)->toBe(409)
        ->and($body['message'])->toBe(__('duty.board_conflict'))
        ->and(DB::table('evenement_piquets_feu')->value('P_ID'))->toBe(2);
});

test('without the right, nothing moves', function () {
    [$status] = dutyBoardMove(['person' => 1, 'to' => ['kind' => 'seat', 'code' => 100, 'shift' => 1, 'vehicle' => 1, 'role' => 2]], dutyBoardUser(false));

    expect($status)->toBe(403)->and(DB::table('evenement_piquets_feu')->count())->toBe(0);
});

test('on the week whiteboard a member moves from the day shift to the night shift and leaves their seat', function () {
    DB::table('evenement_piquets_feu')->insert(['E_CODE' => 100, 'EH_ID' => 1, 'V_ID' => 1, 'ROLE_ID' => 2, 'P_ID' => 1]);

    [$status] = dutyBoardMove(['person' => 1, 'from' => ['kind' => 'shift', 'code' => 100, 'shift' => 1], 'to' => ['kind' => 'shift', 'code' => 100, 'shift' => 2]]);

    expect($status)->toBe(200)
        ->and(DB::table('evenement_participation')->where('P_ID', 1)->pluck('EH_ID')->all())->toBe([2])
        ->and(DB::table('evenement_piquets_feu')->count())->toBe(0);

    // Same activity: neither a "removed" nor an "added" notice.
    /** @var EventNotificationService&MockInterface $notify */
    $notify = app(EventNotificationService::class);
    $notify->shouldNotHaveReceived('removed');
    $notify->shouldNotHaveReceived('added');

    // Someone else already took them off the day shift: the second move conflicts.
    expect(dutyBoardMove(['person' => 1, 'from' => ['kind' => 'shift', 'code' => 100, 'shift' => 1], 'to' => ['kind' => 'tray']])[0])->toBe(409);
});

test('astreintes: a member dropped on a day creates a 24-hour one, it moves to another day, then the eraser wipes it', function () {
    $day = CarbonImmutable::today();

    expect(dutyBoardMove(['person' => 3, 'role' => 1020, 'to' => ['kind' => 'oncall-new', 'section' => 10, 'day' => $day->toDateString()]])[0])->toBe(200);
    $entry = DB::table('astreinte')->first();
    expect($entry->AS_DEBUT)->toBe($day->setTime(8, 0)->toDateTimeString())
        ->and($entry->AS_FIN)->toBe($day->addDay()->setTime(8, 0)->toDateTimeString());

    expect(dutyBoardMove(['person' => 3, 'from' => ['kind' => 'oncall', 'id' => $entry->AS_ID], 'to' => ['kind' => 'oncall-new', 'section' => 10, 'day' => $day->addDays(2)->toDateString()]])[0])->toBe(200)
        ->and(DB::table('astreinte')->value('AS_DEBUT'))->toBe($day->addDays(2)->setTime(8, 0)->toDateTimeString());

    expect(dutyBoardMove(['person' => 3, 'from' => ['kind' => 'oncall', 'id' => $entry->AS_ID], 'to' => ['kind' => 'eraser']])[0])->toBe(200)
        ->and(DB::table('astreinte')->count())->toBe(0);
});

test('a new astreinte needs a role of the organisation', function () {
    [$status, $body] = dutyBoardMove(['person' => 3, 'role' => 555, 'to' => ['kind' => 'oncall-new', 'section' => 10, 'day' => '2026-11-07']]);

    expect($status)->toBe(422)->and($body['message'])->toBe(__('duty.on_call_role_required'));
});
