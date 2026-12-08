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

use App\Services\EventDeletionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Deleting an activity removes every row keyed by its number; new numbers skip
 * numbers still used by orphan rows (found by the e2e roster workflow).
 */

beforeEach(function () {
    Schema::create('evenement', fn ($t) => [$t->integer('E_CODE')->primary(), $t->integer('E_PARENT')->nullable()]);
    foreach (['evenement_horaire', 'evenement_participation', 'evenement_competences', 'evenement_log', 'evenement_equipe', 'evenement_chef'] as $table) {
        Schema::create($table, fn ($t) => [$t->integer('E_CODE'), $t->integer('EL_ID')->nullable()]);
    }
    Schema::create('personnel_formation', fn ($t) => [$t->integer('P_ID'), $t->integer('E_CODE')->nullable()]);
    DB::table('evenement')->insert([['E_CODE' => 10, 'E_PARENT' => null], ['E_CODE' => 11, 'E_PARENT' => 10]]);
    DB::table('evenement_competences')->insert(['E_CODE' => 10]);
    DB::table('evenement_log')->insert(['E_CODE' => 10, 'EL_ID' => 1]);
    DB::table('evenement_chef')->insert(['E_CODE' => 10]);
    DB::table('personnel_formation')->insert(['P_ID' => 5, 'E_CODE' => 10]);
});

afterEach(function () {
    foreach (['evenement', 'evenement_horaire', 'evenement_participation', 'evenement_competences', 'evenement_log', 'evenement_equipe', 'evenement_chef', 'personnel_formation'] as $table) {
        Schema::dropIfExists($table);
    }
});

test('deleting an activity removes its rows, keeps training records detached and reinforcements', function () {
    app(EventDeletionService::class)->delete(10);

    expect(DB::table('evenement_competences')->count())->toBe(0)
        ->and(DB::table('evenement_log')->count())->toBe(0)
        ->and(DB::table('evenement_chef')->count())->toBe(0)
        ->and(DB::table('personnel_formation')->value('E_CODE'))->toBeNull()
        ->and(DB::table('evenement')->where('E_CODE', 11)->value('E_PARENT'))->toBeNull();
});

test('the next activity number skips numbers left in child tables', function () {
    DB::table('evenement_competences')->insert(['E_CODE' => 25]);

    expect(EventDeletionService::nextCode())->toBe(26);
});
