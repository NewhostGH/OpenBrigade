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

use App\Http\Controllers\SelfRegistrationController;
use App\Models\User;
use App\Services\EventNotificationService;
use App\Services\GeneralSettingService;
use App\Services\SectionScopeService;
use App\Services\SelfRegistrationService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;

/*
 * Member self-registration (legacy evenement_inscription.php), found missing
 * by the UI migration gate. Every condition eBrigade only hid in the UI is
 * enforced by the service.
 */

beforeEach(function () {
    Schema::create('type_evenement', fn ($t) => [$t->string('TE_CODE')->primary(), $t->integer('TE_PERSONNEL')->default(1)]);
    Schema::create('evenement', function ($t): void {
        $t->integer('E_CODE')->primary();
        $t->string('TE_CODE');
        $t->integer('S_ID');
        $t->integer('E_PARENT')->nullable();
        $t->integer('E_CLOSED')->default(0);
        $t->integer('E_CANCELED')->default(0);
        $t->integer('E_OPEN_TO_EXT')->default(0);
        $t->string('E_CONSIGNES')->nullable();
    });
    Schema::create('evenement_horaire', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('EH_ID');
        $t->date('EH_DATE_DEBUT');
        $t->date('EH_DATE_FIN')->nullable();
        $t->time('EH_DEBUT')->nullable();
        $t->time('EH_FIN')->nullable();
        $t->float('EH_DUREE')->default(0);
    });
    Schema::create('evenement_participation', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('EH_ID');
        $t->integer('P_ID');
        $t->dateTime('EP_DATE')->nullable();
        $t->integer('EP_BY')->nullable();
        $t->integer('TP_ID')->default(0);
        $t->float('EP_DUREE')->nullable();
        $t->integer('EP_ABSENT')->default(0);
        $t->integer('EP_FLAG1')->default(0);
        $t->integer('EP_REMINDER')->default(0);
        $t->unique(['E_CODE', 'EH_ID', 'P_ID']);
    });
    Schema::create('evenement_option', fn ($t) => [$t->integer('EO_ID'), $t->integer('E_CODE'), $t->string('EO_TYPE')]);
    foreach (['evenement_option_choix', 'evenement_piquets_feu'] as $table) {
        Schema::create($table, fn ($t) => [$t->integer('E_CODE'), $t->integer('P_ID'), $t->integer('EO_ID')->nullable(), $t->string('EOC_VALUE')->nullable()]);
    }
    DB::table('type_evenement')->insert([['TE_CODE' => 'DPS', 'TE_PERSONNEL' => 1], ['TE_CODE' => 'X', 'TE_PERSONNEL' => 0]]);
    $future = now()->addDays(5)->toDateString();
    DB::table('evenement')->insert([
        ['E_CODE' => 1, 'TE_CODE' => 'DPS', 'S_ID' => 30, 'E_PARENT' => null, 'E_CLOSED' => 0, 'E_CANCELED' => 0, 'E_OPEN_TO_EXT' => 0, 'E_CONSIGNES' => null],
        ['E_CODE' => 2, 'TE_CODE' => 'DPS', 'S_ID' => 31, 'E_PARENT' => 1, 'E_CLOSED' => 0, 'E_CANCELED' => 0, 'E_OPEN_TO_EXT' => 0, 'E_CONSIGNES' => null],
        ['E_CODE' => 3, 'TE_CODE' => 'DPS', 'S_ID' => 40, 'E_PARENT' => null, 'E_CLOSED' => 0, 'E_CANCELED' => 0, 'E_OPEN_TO_EXT' => 0, 'E_CONSIGNES' => null],
        ['E_CODE' => 4, 'TE_CODE' => 'DPS', 'S_ID' => 30, 'E_PARENT' => null, 'E_CLOSED' => 1, 'E_CANCELED' => 0, 'E_OPEN_TO_EXT' => 0, 'E_CONSIGNES' => null],
    ]);
    foreach ([1, 2, 3, 4] as $code) {
        DB::table('evenement_horaire')->insert([
            ['E_CODE' => $code, 'EH_ID' => 1, 'EH_DATE_DEBUT' => $future, 'EH_DATE_FIN' => $future, 'EH_DUREE' => 6],
            ['E_CODE' => $code, 'EH_ID' => 2, 'EH_DATE_DEBUT' => $future, 'EH_DATE_FIN' => $future, 'EH_DUREE' => 4],
        ]);
    }

    $scope = Mockery::mock(SectionScopeService::class);
    $scope->shouldReceive('baseVisibleSectionIds')->andReturn([30, 31]);
    $scope->shouldReceive('descendantIds')->andReturnUsing(fn (int $id) => [$id]);
    app()->instance(SectionScopeService::class, $scope);
    $notifications = Mockery::mock(EventNotificationService::class);
    $notifications->shouldReceive('wantsReminder')->andReturn(false);
    $notifications->shouldReceive('added')->andReturn(1);
    $notifications->shouldReceive('removed')->andReturn(1);
    app()->instance(EventNotificationService::class, $notifications);
    $settings = Mockery::mock(GeneralSettingService::class);
    $settings->shouldReceive('photoRequired')->andReturn(false);
    app()->instance(GeneralSettingService::class, $settings);
});

afterEach(function () {
    foreach (['type_evenement', 'evenement', 'evenement_horaire', 'evenement_participation', 'evenement_option_choix', 'evenement_piquets_feu'] as $table) {
        Schema::dropIfExists($table);
    }
});

function selfUser(bool $can = true): User
{
    $u = Mockery::mock(User::class)->makePartial();
    $u->forceFill(['P_ID' => 7, 'P_SECTION' => 30, 'P_STATUT' => 'BEN']);
    $u->shouldReceive('hasPermission')->andReturn($can);

    return $u;
}

test('a member registers on the chosen shifts, then unregisters', function () {
    $service = app(SelfRegistrationService::class);
    $event = $service->event(1);

    expect($service->refusal(selfUser(), $event))->toBeNull()
        ->and($service->register(selfUser(), $event, [2]))->toBe(1)
        ->and(DB::table('evenement_participation')->where('P_ID', 7)->pluck('EH_ID')->all())->toBe([2])
        ->and((float) DB::table('evenement_participation')->value('EP_DUREE'))->toBe(4.0)
        ->and($service->refusal(selfUser(), $event))->toBe('registered')
        ->and($service->refusal(selfUser(), $service->event(2)))->toBe('registered'); // reinforcement of the same activity

    $service->unregister(selfUser(), $event);
    expect(DB::table('evenement_participation')->count())->toBe(0);
});

test('every shift is registered when none is chosen', function () {
    $service = app(SelfRegistrationService::class);

    expect($service->register(selfUser(), $service->event(1), []))->toBe(2);
});

test('refusals: permission, closed, other section, cancelled, over', function () {
    $service = app(SelfRegistrationService::class);

    expect($service->refusal(selfUser(false), $service->event(1)))->toBe('permission')
        ->and($service->refusal(selfUser(), $service->event(4)))->toBe('closed')
        ->and($service->refusal(selfUser(), $service->event(3)))->toBe('section');

    DB::table('evenement')->where('E_CODE', 3)->update(['E_OPEN_TO_EXT' => 1]);
    expect($service->refusal(selfUser(), $service->event(3)))->toBeNull();

    DB::table('evenement')->where('E_CODE', 1)->update(['E_CANCELED' => 1]);
    expect($service->refusal(selfUser(), $service->event(1)))->toBe('cancelled');

    DB::table('evenement_horaire')->where('E_CODE', 3)->update(['EH_DATE_DEBUT' => '2020-01-01', 'EH_DATE_FIN' => '2020-01-01']);
    expect($service->refusal(selfUser(), $service->event(3)))->toBe('over')
        ->and(fn () => $service->register(selfUser(), $service->event(3), []))->toThrow(HttpException::class);
});

test('self-registration pages need a login', function () {
    $this->post('/operations/events/1/registration')->assertRedirect('/login');
});

test('the registration request needs no instructions field when the activity has none', function () {
    $user = selfUser();
    $this->actingAs($user);
    $request = Request::create('/operations/events/1/registration', 'POST', []);
    $request->setUserResolver(fn () => $user);
    $request->setLaravelSession(app('session.store'));

    $response = app(SelfRegistrationController::class)->store($request, 1);

    expect($response->getTargetUrl())->toEndWith('/operations/events/1')
        ->and(DB::table('evenement_participation')->where('P_ID', 7)->count())->toBe(2);
});
