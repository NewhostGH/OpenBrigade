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
use App\Services\ActivityStatisticsService;
use App\Services\EventConsumableService;
use App\Services\SectionScopeService;
use App\Support\Reports\ReportCatalogue;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * #123 activity statistics (type_bilan / bilan_evenement) and consumables used
 * on an activity (evenement_consommable, stock movements).
 */

beforeEach(function () {
    Schema::create('type_evenement', function ($t): void {
        $t->string('TE_CODE')->primary();
        $t->string('TE_LIBELLE');
        $t->integer('TE_MAIN_COURANTE')->default(0);
    });
    Schema::create('type_bilan', function ($t): void {
        $t->increments('TB_ID');
        $t->string('TE_CODE');
        $t->integer('TB_NUM');
        $t->string('TB_LIBELLE');
        $t->string('VICTIME_DETAIL')->nullable();
        $t->string('VICTIME_DETAIL2')->nullable();
    });
    Schema::create('bilan_evenement', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('TB_NUM');
        $t->integer('BE_VALUE');
        $t->primary(['E_CODE', 'TB_NUM']);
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
    Schema::create('evenement_participation', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('EH_ID')->default(1);
        $t->integer('P_ID');
    });
    Schema::create('type_consommable', function ($t): void {
        $t->increments('TC_ID');
        $t->string('CC_CODE')->default('');
        $t->string('TC_DESCRIPTION');
        $t->string('TC_UNITE_MESURE')->default('un');
    });
    Schema::create('consommable', function ($t): void {
        $t->increments('C_ID');
        $t->integer('S_ID');
        $t->integer('TC_ID');
        $t->string('C_DESCRIPTION')->default('');
        $t->integer('C_NOMBRE')->default(0);
        $t->date('C_DATE_PEREMPTION')->nullable();
    });
    Schema::create('evenement_consommable', function ($t): void {
        $t->increments('EC_ID');
        $t->integer('E_CODE');
        $t->integer('TC_ID');
        $t->integer('C_ID')->default(0);
        $t->integer('EC_NOMBRE')->default(0);
        $t->date('EC_DATE_CONSO')->nullable();
    });
    Schema::create('section', function ($t): void {
        $t->integer('S_ID')->primary();
        $t->string('S_CODE');
    });

    DB::table('type_evenement')->insert([['TE_CODE' => 'DPS', 'TE_LIBELLE' => 'Poste de secours'], ['TE_CODE' => 'AH', 'TE_LIBELLE' => 'Aide humanitaire']]);
    DB::table('evenement')->insert([
        ['E_CODE' => 1, 'TE_CODE' => 'DPS', 'S_ID' => 30, 'E_PARENT' => null],
        ['E_CODE' => 2, 'TE_CODE' => 'DPS', 'S_ID' => 31, 'E_PARENT' => 1], // reinforcement
        ['E_CODE' => 3, 'TE_CODE' => 'AH', 'S_ID' => 40, 'E_PARENT' => null],
    ]);
    DB::table('section')->insert([['S_ID' => 30, 'S_CODE' => 'CIS'], ['S_ID' => 31, 'S_CODE' => 'EQ']]);
    DB::table('type_consommable')->insert([['TC_DESCRIPTION' => 'Compresses'], ['TC_DESCRIPTION' => 'Couvertures']]);
    DB::table('consommable')->insert(['S_ID' => 30, 'TC_ID' => 1, 'C_DESCRIPTION' => 'Lot A', 'C_NOMBRE' => 5]);

    $scope = Mockery::mock(SectionScopeService::class);
    $scope->shouldReceive('visibleSectionIds')->andReturn([30, 31]);
    app()->instance(SectionScopeService::class, $scope);
});

afterEach(function () {
    foreach (['type_evenement', 'type_bilan', 'bilan_evenement', 'evenement', 'evenement_chef', 'evenement_participation',
        'type_consommable', 'consommable', 'evenement_consommable', 'section'] as $table) {
        Schema::dropIfExists($table);
    }
});

/** A user holding the given permissions in section 30 only. */
function statsUser(int $pid, array $permissions): User
{
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(['P_ID' => $pid, 'P_SECTION' => 30]);
    $user->shouldReceive('hasPermissionInSection')->andReturnUsing(fn (int $p, int $s) => in_array($p, $permissions, true) && $s === 30);

    return $user;
}

function statsEvent(int $code): stdClass
{
    return DB::table('evenement')->where('E_CODE', $code)->first();
}

test('statistics fields are added numbered, renamed, and only the last one is deleted with its values', function () {
    $service = app(ActivityStatisticsService::class);
    expect($service->addField('DPS'))->toBe(1)
        ->and($service->addField('DPS'))->toBe(2)
        ->and(DB::table('type_evenement')->where('TE_CODE', 'DPS')->value('TE_MAIN_COURANTE'))->toBe(1);

    $service->updateFields('DPS', [1 => ['label' => 'Personnes secourues', 'auto1' => 'VI_SOINS', 'auto2' => 'BOGUS'], 2 => ['label' => 'Évacuations']]);
    $fields = $service->fields('DPS');
    expect($fields[0]->TB_LIBELLE)->toBe('Personnes secourues')
        ->and($fields[0]->VICTIME_DETAIL)->toBe('VI_SOINS')
        ->and($fields[0]->VICTIME_DETAIL2)->toBeNull();

    $service->save(statsEvent(1), [1 => 12, 2 => 3]);
    expect($service->usage('DPS'))->toBe([1 => 1, 2 => 1]);

    $service->deleteLastField('DPS');
    expect(array_column($service->fields('DPS'), 'TB_NUM'))->toBe([1])
        ->and(DB::table('bilan_evenement')->pluck('TB_NUM')->all())->toBe([1]);
});

test('a main activity records its figures; clearing a value removes it; reinforcements do not record', function () {
    $service = app(ActivityStatisticsService::class);
    $service->addField('DPS');
    $service->addField('DPS');

    expect($service->applies(statsEvent(1)))->toBeTrue()
        ->and($service->applies(statsEvent(2)))->toBeFalse()
        ->and($service->applies(statsEvent(3)))->toBeFalse(); // no field for AH

    $service->save(statsEvent(1), [1 => 7, 2 => 2, 9 => 5]); // unknown field ignored
    $service->save(statsEvent(1), [1 => 8, 2 => '']);

    expect(collect($service->forEvent(statsEvent(1)))->pluck('value', 'num')->all())->toBe([1 => 8, 2 => null])
        ->and(DB::table('bilan_evenement')->count())->toBe(1);
});

test('statistics are entered by activity managers of the section, chiefs, and AH participants', function () {
    $service = app(ActivityStatisticsService::class);
    DB::table('evenement_chef')->insert(['E_CODE' => 1, 'E_CHEF' => 8]);
    DB::table('evenement_participation')->insert(['E_CODE' => 3, 'P_ID' => 9]);

    expect($service->canEnter(statsUser(1, [15]), statsEvent(1)))->toBeTrue()
        ->and($service->canEnter(statsUser(2, []), statsEvent(1)))->toBeFalse()
        ->and($service->canEnter(statsUser(8, []), statsEvent(1)))->toBeTrue()
        ->and($service->canEnter(statsUser(9, []), statsEvent(3)))->toBeTrue();
});

test('consumables taken from a stock move it, never below zero, and come back when removed', function () {
    $service = app(EventConsumableService::class);
    $by = statsUser(1, [71]);

    expect($service->canManage($by, statsEvent(1)))->toBeTrue()
        ->and($service->canManage(statsUser(2, []), statsEvent(1)))->toBeFalse()
        ->and($service->add(statsEvent(1), 1, null, 8, $by))->toBe(5) // only 5 in stock
        ->and(DB::table('consommable')->value('C_NOMBRE'))->toBe(0);

    $line = DB::table('evenement_consommable')->first();
    expect($service->setQuantity($line, 2))->toBe(2)
        ->and(DB::table('consommable')->value('C_NOMBRE'))->toBe(3);

    $line = DB::table('evenement_consommable')->first();
    expect($service->setQuantity($line, 10))->toBe(5) // capped by the stock left
        ->and(DB::table('consommable')->value('C_NOMBRE'))->toBe(0);

    $service->remove(DB::table('evenement_consommable')->first());
    expect(DB::table('consommable')->value('C_NOMBRE'))->toBe(5)
        ->and(DB::table('evenement_consommable')->count())->toBe(0);
});

test('a consumable can be recorded by type alone, and reinforcement lines are listed with the main activity', function () {
    $service = app(EventConsumableService::class);
    $by = statsUser(1, [15]);
    $service->add(statsEvent(1), null, 2, 3, $by);
    $service->add(statsEvent(2), null, 1, 1, $by);

    $lines = $service->lines(statsEvent(1));
    expect($lines)->toHaveCount(2)
        ->and($lines->pluck('TC_DESCRIPTION')->all())->toBe(['Compresses', 'Couvertures'])
        ->and($service->line(statsEvent(1), (int) $lines->first()->EC_ID))->not->toBeNull()
        ->and($service->line(statsEvent(3), (int) $lines->first()->EC_ID))->toBeNull()
        ->and($service->choices()['stocks'])->toHaveCount(1);
});

test('reporting offers the statistics and consumables subjects', function () {
    $subjects = ReportCatalogue::subjects();
    expect($subjects)->toHaveKeys(['statistiques', 'consommations'])
        ->and(__('reports.subjects.statistiques'))->toBe('Statistiques des activités');

});
