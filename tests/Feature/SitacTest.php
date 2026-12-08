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
use App\Services\SitacService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;

/*
 * #55 SITAC: teams, interventions and centres on eBrigade's geolocalisation
 * table; the activity's own position is never moved. The drawing: SitacDrawingTest.
 */

beforeEach(function () {
    Schema::create('type_evenement', function ($t): void {
        $t->string('TE_CODE')->primary();
        $t->string('TE_LIBELLE')->default('');
        $t->integer('TE_MAP')->default(0);
    });
    Schema::create('evenement', function ($t): void {
        $t->integer('E_CODE')->primary();
        $t->string('TE_CODE');
        $t->integer('S_ID');
        $t->integer('E_PARENT')->nullable();
        $t->integer('E_CHEF')->nullable();
        $t->integer('E_CANCELED')->default(0);
    });
    Schema::create('evenement_chef', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('E_CHEF');
    });
    Schema::create('geolocalisation', function ($t): void {
        $t->increments('ID');
        $t->string('TYPE', 1);
        $t->integer('CODE');
        $t->integer('CODE2')->default(0);
        $t->float('LAT');
        $t->float('LNG');
        $t->integer('ZOOMLEVEL')->nullable();
        $t->string('MAPTYPEID')->nullable();
        $t->string('COMMENT', 300)->nullable();
    });
    Schema::create('evenement_equipe', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('EE_ID');
        $t->string('EE_NAME');
        $t->integer('EE_ORDER')->default(0);
        $t->string('EE_ADDRESS')->nullable();
        $t->integer('IS_ID')->default(1);
    });
    Schema::create('intervention_status', function ($t): void {
        $t->integer('IS_ID')->primary();
        $t->string('IS_DESCRIPTION');
        $t->string('IS_COLOR');
    });
    Schema::create('evenement_log', function ($t): void {
        $t->integer('EL_ID')->primary();
        $t->integer('E_CODE');
        $t->string('TEL_CODE');
        $t->string('EL_TITLE')->nullable();
        $t->string('EL_ADDRESS')->nullable();
        $t->dateTime('EL_DEBUT');
        $t->dateTime('EL_FIN')->nullable();
    });
    DB::table('type_evenement')->insert([['TE_CODE' => 'DPS', 'TE_MAP' => 1], ['TE_CODE' => 'REU', 'TE_MAP' => 0]]);
    DB::table('evenement')->insert([
        ['E_CODE' => 1, 'TE_CODE' => 'DPS', 'S_ID' => 30, 'E_PARENT' => null],
        ['E_CODE' => 2, 'TE_CODE' => 'DPS', 'S_ID' => 31, 'E_PARENT' => 1],
        ['E_CODE' => 3, 'TE_CODE' => 'REU', 'S_ID' => 30, 'E_PARENT' => null],
    ]);
    DB::table('geolocalisation')->insert(['TYPE' => 'E', 'CODE' => 1, 'CODE2' => 0, 'LAT' => 44.9, 'LNG' => 4.9, 'ZOOMLEVEL' => 14]);
    DB::table('intervention_status')->insert([['IS_ID' => 1, 'IS_DESCRIPTION' => 'Disponible', 'IS_COLOR' => 'green'], ['IS_ID' => 3, 'IS_DESCRIPTION' => 'Engagé', 'IS_COLOR' => 'red']]);
    DB::table('evenement_equipe')->insert([['E_CODE' => 1, 'EE_ID' => 1, 'EE_NAME' => 'Alpha'], ['E_CODE' => 2, 'EE_ID' => 2, 'EE_NAME' => 'Bravo'], ['E_CODE' => 3, 'EE_ID' => 3, 'EE_NAME' => 'Autre']]);
    DB::table('evenement_log')->insert(['EL_ID' => 5, 'E_CODE' => 1, 'TEL_CODE' => 'I', 'EL_TITLE' => 'Malaise', 'EL_DEBUT' => now()]);
});

afterEach(function () {
    foreach (['type_evenement', 'evenement', 'evenement_chef', 'geolocalisation', 'evenement_equipe', 'intervention_status', 'evenement_log'] as $table) {
        Schema::dropIfExists($table);
    }
});

function sitacUser(int $pid, array $permissions): User
{
    $u = Mockery::mock(User::class)->makePartial();
    $u->forceFill(['P_ID' => $pid]);
    $u->shouldReceive('hasPermissionInSection')->andReturnUsing(fn (int $p, int $s) => in_array($p, $permissions, true) && $s === 30);
    $u->shouldReceive('hasPermission')->andReturnUsing(fn (int $p) => in_array($p, $permissions, true));

    return $u;
}

test('the board applies to map types; managers edit, permission 76 views', function () {
    $sitac = app(SitacService::class);
    $event = $sitac->event(1);

    expect($sitac->applies($event))->toBeTrue()
        ->and($sitac->applies($sitac->event(3)))->toBeFalse()
        ->and($sitac->canEdit(sitacUser(5, [15]), $event))->toBeTrue()
        ->and($sitac->canEdit(sitacUser(5, [76]), $event))->toBeFalse()
        ->and($sitac->canView(sitacUser(5, [76]), $event))->toBeTrue()
        ->and($sitac->canView(sitacUser(5, []), $event))->toBeFalse();
});

test('teams of the activity and its reinforcements are placed and change status; others are refused', function () {
    $sitac = app(SitacService::class);
    $sitac->move(1, 'Q', 2, 44.5, 4.5, '1 rue de la Gare');
    $sitac->setTeamStatus(1, 1, 3);
    $sitac->move(1, 'I', 5, 44.6, 4.6);
    $sitac->saveZoom(1, 17);
    $board = $sitac->board($sitac->event(1));

    expect(collect($board['teams'])->pluck('name')->all())->toBe(['Alpha', 'Bravo'])
        ->and($board['teams'][1]['at'])->toBe([44.5, 4.5])
        ->and($board['teams'][1]['reinforcement'])->toBeTrue()
        ->and($board['teams'][0]['status_label'])->toBe('Engagé')
        ->and($board['interventions'][0]['at'])->toBe([44.6, 4.6])
        ->and(DB::table('evenement_equipe')->where('EE_ID', 2)->value('EE_ADDRESS'))->toBe('1 rue de la Gare')
        ->and(DB::table('geolocalisation')->where(['TYPE' => 'E', 'CODE' => 1])->first())->toMatchArray(['LAT' => 44.9, 'ZOOMLEVEL' => 17]);

    expect(fn () => $sitac->move(1, 'Q', 3, 1.0, 1.0))->toThrow(HttpException::class);
});

test('SITAC pages need a login', function () {
    $this->get('/operations/events/1?tab=tactical-map&embed=1')->assertRedirect('/login');
});
