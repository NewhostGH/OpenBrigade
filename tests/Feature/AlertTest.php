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

use App\Models\User;
use App\Services\NotificationService;
use App\Services\SectionScopeService;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;

/*
 * Communication ▸ Alerte (#26, legacy alerte_create.php): a section and its
 * subsections, narrowed by a valid competence and/or an availability date.
 */

beforeEach(function () {
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->string('P_NOM');
        $t->string('P_PRENOM');
        $t->string('P_EMAIL')->default('');
        $t->string('P_PHONE')->default('');
        $t->integer('P_SECTION');
        $t->integer('P_OLD_MEMBER')->default(0);
        $t->string('P_STATUT')->default('BEN');
    });
    Schema::create('section', function ($t): void {
        $t->integer('S_ID')->primary();
        $t->string('S_CODE')->default('');
    });
    foreach (['ob_personnel_section', 'ob_user_assignment'] as $table) {
        Schema::create($table, function ($t): void {
            $t->integer('person_id');
            $t->integer('section_id');
            $t->integer('group_id')->nullable();
        });
    }
    Schema::create('qualification', function ($t): void {
        $t->integer('P_ID');
        $t->integer('PS_ID');
        $t->string('Q_VAL')->nullable();
        $t->date('Q_EXPIRATION')->nullable();
    });
    Schema::create('disponibilite', function ($t): void {
        $t->integer('P_ID');
        $t->date('D_DATE');
        $t->integer('PERIOD_ID')->default(0);
    });

    DB::table('section')->insert([['S_ID' => 10, 'S_CODE' => 'D26'], ['S_ID' => 11, 'S_CODE' => 'VAL'], ['S_ID' => 20, 'S_CODE' => 'D07']]);
    DB::table('pompier')->insert([
        ['P_ID' => 1, 'P_NOM' => 'Martin', 'P_PRENOM' => 'Anne', 'P_EMAIL' => 'anne@brigade.test', 'P_SECTION' => 10, 'P_STATUT' => 'BEN'],
        ['P_ID' => 2, 'P_NOM' => 'Durand', 'P_PRENOM' => 'Luc', 'P_EMAIL' => 'luc@brigade.test', 'P_SECTION' => 11, 'P_STATUT' => 'BEN'],
        ['P_ID' => 3, 'P_NOM' => 'Ext', 'P_PRENOM' => 'Eva', 'P_EMAIL' => 'eva@brigade.test', 'P_SECTION' => 11, 'P_STATUT' => 'EXT'],
        ['P_ID' => 4, 'P_NOM' => 'Rey', 'P_PRENOM' => 'Marc', 'P_EMAIL' => 'marc@brigade.test', 'P_SECTION' => 20, 'P_STATUT' => 'BEN'],
    ]);
    DB::table('ob_user_assignment')->insert(['person_id' => 4, 'section_id' => 11, 'group_id' => 1020]);
    DB::table('qualification')->insert([
        ['P_ID' => 1, 'PS_ID' => 102, 'Q_VAL' => '1', 'Q_EXPIRATION' => now()->addYear()->toDateString()],
        ['P_ID' => 2, 'PS_ID' => 102, 'Q_VAL' => '1', 'Q_EXPIRATION' => now()->subDay()->toDateString()],
    ]);
    DB::table('disponibilite')->insert(['P_ID' => 2, 'D_DATE' => now()->addDays(2)->toDateString()]);

    $scope = Mockery::mock(SectionScopeService::class);
    $scope->shouldReceive('descendantIds')->with(10)->andReturn([10, 11]);
    $scope->shouldReceive('visibleSectionIds')->andReturn(null);
    app()->instance(SectionScopeService::class, $scope);

    $mailer = Mockery::mock(NotificationService::class);
    $mailer->shouldReceive('isMailAllowed')->andReturn(true);
    app()->instance(NotificationService::class, $mailer);

    (require database_path('migrations/6.0.0/2026_10_31_000300_create_notification_engine_tables.php'))->up();
    Bus::fake();
});

afterEach(function () {
    (require database_path('migrations/6.0.0/2026_10_31_000300_create_notification_engine_tables.php'))->down();
    foreach (['pompier', 'section', 'ob_personnel_section', 'ob_user_assignment', 'qualification', 'disponibilite'] as $table) {
        Schema::dropIfExists($table);
    }
});

function alerter(): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(['P_ID' => 9, 'P_PRENOM' => 'Julien', 'P_NOM' => 'Roux', 'P_SECTION' => 10, 'P_ACTIF' => 1]);
    $user->shouldReceive('hasPermission')->andReturnUsing(fn (int $fid) => $fid !== 23);
    $user->shouldReceive('hasPermissionInSection')->andReturn(true);

    return $user;
}

test('the count covers the subtree and role holders, never external members', function () {
    $this->actingAs(alerter())->postJson(route('communication.alert.count'), ['section' => 10])
        ->assertOk()->assertJson(['count' => 3]);
});

test('a competence keeps only holders whose competence is still valid', function () {
    $this->actingAs(alerter())->postJson(route('communication.alert.count'), ['section' => 10, 'competence' => 102])
        ->assertJson(['count' => 1]);
});

test('an availability date keeps only members available that day', function () {
    $this->actingAs(alerter())->postJson(route('communication.alert.count'), ['section' => 10, 'date' => now()->addDays(2)->toDateString()])
        ->assertJson(['count' => 1]);
});

test('the alert is queued as an alert for every recipient', function () {
    $this->actingAs(alerter())->post(route('communication.alert.send'), [
        'section' => 10, 'mode' => 'mail', 'subject' => 'Crue', 'body_html' => '<p>Bonjour ##destinataire.prenom##</p>',
    ])->assertRedirect()->assertSessionHas('success');

    expect(DB::table('ob_mail_queue')->pluck('recipient')->sort()->values()->all())->toBe(['anne@brigade.test', 'luc@brigade.test', 'marc@brigade.test'])
        ->and(DB::table('ob_mail_queue')->distinct()->pluck('event_key')->all())->toBe(['message.alerte']);
});

test('nobody matching and SMS without permission 23 are refused', function () {
    $this->actingAs(alerter())->post(route('communication.alert.send'), [
        'section' => 10, 'competence' => 999, 'mode' => 'mail', 'subject' => 'x', 'body_html' => '<p>x</p>',
    ])->assertSessionHas('error');

    $this->post(route('communication.alert.send'), ['section' => 10, 'mode' => 'sms', 'sms_text' => 'x'])->assertForbidden();
});
