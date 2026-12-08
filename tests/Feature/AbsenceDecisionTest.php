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

use App\Http\Controllers\UnavailabilityController;
use App\Models\User;
use App\Services\AbsenceDecisionService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;

/*
 * Nobody validates or refuses their own absence, even with permission 12
 * (found by the e2e characterization run, 2026-11-01).
 */

beforeEach(function () {
    Schema::create('indisponibilite', function ($t): void {
        $t->integer('I_CODE')->primary();
        $t->integer('P_ID');
        $t->string('I_STATUS')->default('ATT');
        $t->dateTime('I_ACCEPT')->nullable();
        $t->integer('I_STATUS_BY')->nullable();
    });
    Schema::create('pompier', fn ($t) => [$t->integer('P_ID')->primary(), $t->integer('P_SECTION')]);
    DB::table('pompier')->insert(['P_ID' => 5, 'P_SECTION' => 30]);
    DB::table('indisponibilite')->insert(['I_CODE' => 1, 'P_ID' => 5]);
});

afterEach(function () {
    Schema::dropIfExists('indisponibilite');
    Schema::dropIfExists('pompier');
});

test('a member holding permission 12 cannot decide their own absence', function () {
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(['P_ID' => 5]);
    $user->shouldReceive('hasPermissionInSection')->andReturn(true);
    $this->actingAs($user);
    $request = Request::create('/planning/absences/1/decide', 'POST', ['decision' => 'accept']);
    $request->setUserResolver(fn () => $user);

    expect(fn () => app(UnavailabilityController::class)->decide($request, 1, app(AbsenceDecisionService::class)))->toThrow(HttpException::class)
        ->and(DB::table('indisponibilite')->value('I_STATUS'))->toBe('ATT');
});
