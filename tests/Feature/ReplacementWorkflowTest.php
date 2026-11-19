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

use App\Http\Controllers\ReplacementController;
use App\Models\User;
use App\Services\EventNotificationService;
use App\Services\NotificationEngine;
use App\Services\ReplacementService;
use App\Services\SectionScopeService;
use App\Support\Notifications\NotificationContext;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;

/*
 * Replacements (#120, legacy remplacement_edit.php, replace_personnel, replace_notify).
 */

beforeEach(function () {
    Schema::create('remplacement', function ($t): void {
        $t->increments('R_ID');
        foreach (['E_CODE', 'EH_ID', 'REPLACED', 'SUBSTITUTE', 'REQUEST_BY', 'ACCEPT_BY', 'APPROVED_BY', 'REJECT_BY'] as $c) {
            $t->integer($c)->nullable();
        }
        foreach (['ACCEPTED', 'APPROVED', 'REJECTED'] as $c) {
            $t->integer($c)->default(0);
        }
        foreach (['REQUEST_DATE', 'ACCEPT_DATE', 'APPROVED_DATE', 'REJECT_DATE'] as $c) {
            $t->dateTime($c)->nullable();
        }
    });
    Schema::create('evenement', fn ($t) => [$t->integer('E_CODE'), $t->integer('S_ID'), $t->integer('E_PARENT')->default(0), $t->string('E_LIBELLE')->default('Garde'), $t->integer('E_CANCELED')->default(0)]);
    Schema::create('evenement_horaire', fn ($t) => [$t->integer('E_CODE'), $t->integer('EH_ID'), $t->date('EH_DATE_DEBUT'), $t->string('EH_DEBUT')->nullable(), $t->string('EH_FIN')->nullable(), $t->string('EH_DESCRIPTION')->nullable()]);
    Schema::create('evenement_participation', function ($t): void {
        foreach (['E_CODE', 'EH_ID', 'P_ID', 'TP_ID', 'EP_BY'] as $c) {
            $t->integer($c)->nullable();
        }
        $t->integer('EP_ABSENT')->default(0);
        $t->integer('EP_EXCUSE')->default(0);
        $t->string('EP_COMMENT')->nullable();
        $t->date('EP_DATE_DEBUT')->nullable();
        $t->date('EP_DATE_FIN')->nullable();
        $t->string('EP_DEBUT')->nullable();
        $t->string('EP_FIN')->nullable();
        $t->float('EP_DUREE')->nullable();
        $t->dateTime('EP_DATE')->nullable();
    });
    Schema::create('evenement_piquets_feu', fn ($t) => [$t->integer('E_CODE'), $t->integer('EH_ID'), $t->integer('V_ID'), $t->integer('ROLE_ID'), $t->integer('P_ID')->nullable()]);
    Schema::create('pompier', fn ($t) => [$t->integer('P_ID'), $t->string('P_NOM'), $t->string('P_PRENOM'), $t->integer('P_SECTION')->default(10), $t->integer('P_OLD_MEMBER')->default(0), $t->string('P_STATUT')->default('BEN')]);

    DB::table('evenement')->insert(['E_CODE' => 1, 'S_ID' => 10]);
    DB::table('evenement_horaire')->insert([['E_CODE' => 1, 'EH_ID' => 1, 'EH_DATE_DEBUT' => '2026-11-20'], ['E_CODE' => 1, 'EH_ID' => 2, 'EH_DATE_DEBUT' => '2026-11-20']]);
    DB::table('pompier')->insert([
        ['P_ID' => 1, 'P_NOM' => 'Chef', 'P_PRENOM' => 'Ana', 'P_SECTION' => 10, 'P_OLD_MEMBER' => 0, 'P_STATUT' => 'BEN'],
        ['P_ID' => 2, 'P_NOM' => 'Absent', 'P_PRENOM' => 'Léo', 'P_SECTION' => 10, 'P_OLD_MEMBER' => 0, 'P_STATUT' => 'BEN'],
        ['P_ID' => 3, 'P_NOM' => 'Libre', 'P_PRENOM' => 'Zoé', 'P_SECTION' => 10, 'P_OLD_MEMBER' => 0, 'P_STATUT' => 'BEN'],
        ['P_ID' => 4, 'P_NOM' => 'Occupé', 'P_PRENOM' => 'Max', 'P_SECTION' => 10, 'P_OLD_MEMBER' => 0, 'P_STATUT' => 'BEN'],
        ['P_ID' => 5, 'P_NOM' => 'Ailleurs', 'P_PRENOM' => 'Eva', 'P_SECTION' => 20, 'P_OLD_MEMBER' => 0, 'P_STATUT' => 'BEN'],
    ]);
    foreach ([1, 2] as $eh) {
        DB::table('evenement_participation')->insert(['E_CODE' => 1, 'EH_ID' => $eh, 'P_ID' => 2, 'TP_ID' => 7, 'EP_DUREE' => 12]);
    }
    DB::table('evenement_participation')->insert(['E_CODE' => 1, 'EH_ID' => 2, 'P_ID' => 4, 'TP_ID' => 0, 'EP_DUREE' => 12]);
    DB::table('evenement_piquets_feu')->insert(['E_CODE' => 1, 'EH_ID' => 2, 'V_ID' => 9, 'ROLE_ID' => 1, 'P_ID' => 2]);

    $scope = Mockery::mock(SectionScopeService::class);
    $scope->shouldReceive('descendantIds')->andReturnUsing(fn (int $id) => [$id]);
    app()->instance(SectionScopeService::class, $scope);
    $context = Mockery::mock(EventNotificationService::class);
    $context->shouldReceive('context')->andReturnUsing(fn () => new NotificationContext(null, 'evenement', 1));
    app()->instance(EventNotificationService::class, $context);
});

afterEach(function () {
    foreach (['remplacement', 'evenement', 'evenement_horaire', 'evenement_participation', 'evenement_piquets_feu', 'pompier'] as $table) {
        Schema::dropIfExists($table);
    }
});

/** @param  list<int>  $perms */
function replUser(int $pid, array $perms = []): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(['P_ID' => $pid]);
    $user->shouldReceive('hasPermissionInSection')->andReturnUsing(fn (int $fid) => in_array($fid, $perms, true));

    return $user;
}

function replEvents(): ArrayObject
{
    /** @var ArrayObject<int, string> $raised */
    $raised = new ArrayObject([]);
    $engine = Mockery::mock(NotificationEngine::class);
    $engine->shouldReceive('raise')->andReturnUsing(function (string $e, NotificationContext $c) use ($raised) {
        $raised[] = $e;

        return 1;
    });
    app()->instance(NotificationEngine::class, $engine);

    return $raised;
}

test('candidates are free members of the organising section, not the replaced person', function () {
    $service = app(ReplacementService::class);
    $event = $service->event(1);

    expect($service->candidates($event, 0, 2)->pluck('P_ID')->all())->toBe([1, 3])       // 4 is busy, 5 in another section
        ->and($service->candidates($event, 1, 2)->pluck('P_ID')->sort()->values()->all())->toBe([1, 3, 4]); // 4 is free on part 1
});

test('request, acceptance and approval swap the people on the activity and its crew seats', function () {
    $raised = replEvents();
    $service = app(ReplacementService::class);
    $event = $service->event(1);
    $id = $service->create($event, 2, 3, 0, replUser(2));
    $r = $service->replacement($id);

    expect($service->actions(replUser(2), $r, $event))->toBe(['update'])
        ->and($service->actions(replUser(3), $r, $event))->toBe(['accept', 'refuse'])
        ->and($service->actions(replUser(1, [15]), $r, $event))->toBe(['update', 'approve', 'reject']);

    $service->accept($r, replUser(3));
    expect($service->status($service->replacement($id)))->toBe('accepted');

    $service->approve($service->replacement($id), replUser(1, [15]));
    expect($service->status($service->replacement($id)))->toBe('approved')
        ->and(DB::table('evenement_participation')->where('P_ID', 2)->pluck('EP_ABSENT')->unique()->all())->toBe([1])
        ->and(DB::table('evenement_participation')->where('P_ID', 3)->count())->toBe(2)
        ->and(DB::table('evenement_participation')->where('P_ID', 3)->value('TP_ID'))->toBe(7)
        ->and(DB::table('evenement_piquets_feu')->value('P_ID'))->toBe(3)
        ->and($raised->getArrayCopy())->toBe(['activite.remplacement', 'activite.remplacement', 'activite.remplacement'])
        ->and($service->actions(replUser(3), $service->replacement($id), $event))->toBe([]);
});

test('a substitute who refuses is cleared; changing the substitute cancels an acceptance; one part only', function () {
    replEvents();
    $service = app(ReplacementService::class);
    $event = $service->event(1);
    $id = $service->create($event, 2, 3, 1, replUser(2));

    $service->accept($service->replacement($id), replUser(3));
    $service->update($service->replacement($id), 1, 1, replUser(2));
    expect((int) $service->replacement($id)->ACCEPTED)->toBe(0);

    $service->refuse($service->replacement($id), replUser(1));
    expect((int) $service->replacement($id)->SUBSTITUTE)->toBe(0);

    $service->update($service->replacement($id), 3, 1, replUser(2));
    $service->approve($service->replacement($id), replUser(1, [15]));
    expect(DB::table('evenement_participation')->where(['P_ID' => 2, 'EH_ID' => 2])->value('EP_ABSENT'))->toBe(0)   // part 2 untouched
        ->and(DB::table('evenement_participation')->where(['P_ID' => 3])->pluck('EH_ID')->all())->toBe([1]);
});

test('the activities to choose from include one under way, not one already over', function () {
    $this->travelTo('2026-11-12 10:00:00');
    Schema::table('evenement_horaire', fn ($t) => $t->date('EH_DATE_FIN')->nullable());
    DB::table('evenement')->insert([['E_CODE' => 2, 'S_ID' => 10], ['E_CODE' => 3, 'S_ID' => 10]]);
    DB::table('evenement_horaire')->insert([
        // Under way: started yesterday, last part tomorrow.
        ['E_CODE' => 2, 'EH_ID' => 1, 'EH_DATE_DEBUT' => '2026-11-11', 'EH_DATE_FIN' => '2026-11-11'],
        ['E_CODE' => 2, 'EH_ID' => 2, 'EH_DATE_DEBUT' => '2026-11-13', 'EH_DATE_FIN' => '2026-11-13'],
        // Over.
        ['E_CODE' => 3, 'EH_ID' => 1, 'EH_DATE_DEBUT' => '2026-11-01', 'EH_DATE_FIN' => '2026-11-01'],
    ]);
    foreach ([2, 3] as $code) {
        DB::table('evenement_participation')->insert(['E_CODE' => $code, 'EH_ID' => 1, 'P_ID' => 2]);
    }
    $scope = Mockery::mock(SectionScopeService::class);
    $scope->shouldReceive('visibleSectionIds')->andReturn([10]);
    app()->instance(SectionScopeService::class, $scope);

    $events = app(ReplacementService::class)->eventsFor(replUser(2));

    expect($events->pluck('E_CODE')->map(fn ($c) => (int) $c)->all())->toBe([2, 1])
        ->and($events->firstWhere('E_CODE', 2)->EH_DATE_DEBUT)->toBe('2026-11-11');
});

test('a request sent from the activity desk returns to it; only a path of this site is followed', function () {
    replEvents();
    $send = function (string $back) {
        $request = Request::create('/planning/replacements', 'POST', ['event' => 1, 'period' => 0, 'substitute' => 3, 'back' => $back]);
        $request->setUserResolver(fn () => replUser(2));
        $request->setLaravelSession(app('session.store'));

        return app(ReplacementController::class)->store($request, app(ReplacementService::class));
    };

    expect($send('/operations/events/1?tab=remplacement')->getTargetUrl())->toEndWith('/operations/events/1?tab=remplacement')
        ->and($send('//evil.test/x')->getTargetUrl())->toContain('/planning/replacements/');
});
