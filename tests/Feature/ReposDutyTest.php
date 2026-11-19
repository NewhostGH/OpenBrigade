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

use App\Services\WorkAvailabilityService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Rest periods (#22, legacy repos_save.php): a rest half-day excuses the
 * person from the matching duty (garde) shift; removing it lifts that excuse.
 */

beforeEach(function () {
    Schema::create('evenement', function ($t): void {
        $t->integer('E_CODE')->primary();
        $t->string('TE_CODE');
    });
    Schema::create('evenement_horaire', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('EH_ID');
        $t->date('EH_DATE_DEBUT');
    });
    Schema::create('evenement_participation', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('EH_ID');
        $t->integer('P_ID');
        $t->integer('EP_ABSENT')->default(0);
        $t->integer('EP_EXCUSE')->default(0);
        $t->integer('EP_REMINDER')->default(1);
    });
    DB::table('evenement')->insert([['E_CODE' => 1, 'TE_CODE' => 'GAR'], ['E_CODE' => 2, 'TE_CODE' => 'FOR']]);
    DB::table('evenement_horaire')->insert([
        ['E_CODE' => 1, 'EH_ID' => 1, 'EH_DATE_DEBUT' => '2026-11-07'],
        ['E_CODE' => 1, 'EH_ID' => 2, 'EH_DATE_DEBUT' => '2026-11-07'],
        ['E_CODE' => 2, 'EH_ID' => 1, 'EH_DATE_DEBUT' => '2026-11-07'],
    ]);
    DB::table('evenement_participation')->insert([
        ['E_CODE' => 1, 'EH_ID' => 1, 'P_ID' => 5],
        ['E_CODE' => 1, 'EH_ID' => 2, 'P_ID' => 5],
        ['E_CODE' => 2, 'EH_ID' => 1, 'P_ID' => 5],
    ]);
});

afterEach(function () {
    foreach (['evenement', 'evenement_horaire', 'evenement_participation'] as $table) {
        Schema::dropIfExists($table);
    }
});

function participation(int $event, int $shift): object
{
    return DB::table('evenement_participation')->where(['E_CODE' => $event, 'EH_ID' => $shift, 'P_ID' => 5])->first();
}

test('a day rest excuses the day shift of the garde only', function () {
    app(WorkAvailabilityService::class)->syncDutyRest(5, ['2026-11-07|2'], []);

    expect(participation(1, 1)->EP_ABSENT)->toBe(1)
        ->and(participation(1, 1)->EP_EXCUSE)->toBe(1)
        ->and(participation(1, 1)->EP_REMINDER)->toBe(0)
        ->and(participation(1, 2)->EP_ABSENT)->toBe(0)  // night shift untouched
        ->and(participation(2, 1)->EP_ABSENT)->toBe(0); // not a garde
});

test('a night rest excuses the night shift, removing it lifts the excuse', function () {
    $service = app(WorkAvailabilityService::class);
    $service->syncDutyRest(5, ['2026-11-07|3'], []);
    expect(participation(1, 2)->EP_ABSENT)->toBe(1);

    $service->syncDutyRest(5, [], ['2026-11-07|3']);
    expect(participation(1, 2)->EP_ABSENT)->toBe(0)
        ->and(participation(1, 2)->EP_EXCUSE)->toBe(0);
});

test('removing a rest leaves an unexcused absence alone', function () {
    DB::table('evenement_participation')->where(['E_CODE' => 1, 'EH_ID' => 1])->update(['EP_ABSENT' => 1, 'EP_EXCUSE' => 0]);

    app(WorkAvailabilityService::class)->syncDutyRest(5, [], ['2026-11-07|2']);

    expect(participation(1, 1)->EP_ABSENT)->toBe(1);
});
