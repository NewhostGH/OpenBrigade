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

use App\Http\Controllers\AvailabilityController;
use App\Models\Personnel;
use App\Models\User;
use App\Services\AvailabilityMonthService;
use App\Services\ExpenseNoteService;
use App\Services\MemberFileService;
use App\Services\WorkAvailabilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpKernel\Exception\HttpException;

/*
 * The planning folders of a member file (expense claims, availability, calendar, absences):
 * who sees them, who may act, and a manager declaring a member's availability.
 */

beforeEach(function () {
    Schema::create('pompier', fn ($t) => [$t->integer('P_ID')->primary(), $t->integer('P_SECTION')]);
    Schema::create('type_indisponibilite', fn ($t) => [$t->string('TI_CODE')->primary(), $t->string('TI_LIBELLE')]);
    Schema::create('indisponibilite', function ($t): void {
        $t->increments('I_CODE');
        $t->integer('P_ID');
        $t->string('TI_CODE');
        $t->string('I_STATUS');
        $t->date('I_DEBUT');
        $t->date('I_FIN')->nullable();
        $t->string('I_COMMENT')->default('');
    });
    Schema::create('disponibilite_periode', fn ($t) => [$t->integer('DP_ID')->primary()]);
    Schema::create('disponibilite', fn ($t) => [$t->integer('P_ID'), $t->date('D_DATE'), $t->integer('PERIOD_ID')]);
    DB::table('pompier')->insert([['P_ID' => 1, 'P_SECTION' => 10], ['P_ID' => 2, 'P_SECTION' => 10]]);
    DB::table('disponibilite_periode')->insert([['DP_ID' => 1], ['DP_ID' => 4]]);
    DB::table('type_indisponibilite')->insert(['TI_CODE' => 'MAL', 'TI_LIBELLE' => 'Maladie']);
    DB::table('indisponibilite')->insert([
        ['P_ID' => 2, 'TI_CODE' => 'MAL', 'I_STATUS' => 'VAL', 'I_DEBUT' => now()->toDateString(), 'I_FIN' => now()->toDateString(), 'I_COMMENT' => ''],
        ['P_ID' => 2, 'TI_CODE' => 'MAL', 'I_STATUS' => 'VAL', 'I_DEBUT' => '2020-01-01', 'I_FIN' => '2020-01-02', 'I_COMMENT' => ''],
    ]);
    $coherence = Mockery::mock(WorkAvailabilityService::class);
    $coherence->shouldReceive('blockedMap')->andReturn([]);
    app()->instance(WorkAvailabilityService::class, $coherence);
});

afterEach(function () {
    foreach (['pompier', 'type_indisponibilite', 'indisponibilite', 'disponibilite_periode', 'disponibilite'] as $table) {
        Schema::dropIfExists($table);
    }
});

/** @param  array<int, list<int>>  $grants  permission => sections where it is held */
function memberViewer(int $id, array $grants = [], array $global = []): User
{
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(['P_ID' => $id, 'P_SECTION' => 10]);
    $user->shouldReceive('hasPermissionInSection')->andReturnUsing(fn (int $fid, ?int $sid) => in_array($sid, $grants[$fid] ?? [], true));
    $user->shouldReceive('hasPermission')->andReturnUsing(fn (int $fid) => in_array($fid, $global, true) || isset($grants[$fid]));

    return $user;
}

function memberFile(): MemberFileService
{
    $expenses = Mockery::mock(ExpenseNoteService::class);
    $expenses->shouldReceive('isManager')->andReturnUsing(fn (User $u, int $s) => (int) $u->P_ID === 3);
    $expenses->shouldReceive('list')->andReturn(collect([(object) ['NF_ID' => 5]]));
    app()->instance(ExpenseNoteService::class, $expenses);

    return app(MemberFileService::class);
}

function member(int $id = 2): Personnel
{
    return (new Personnel)->forceFill(['P_ID' => $id, 'P_SECTION' => 10]);
}

test('the member sees their own absences of the last year and may declare one', function () {
    $folder = memberFile()->absences(memberViewer(2, [], [11]), member());

    expect($folder['absences'])->toHaveCount(1)
        ->and($folder['canDeclare'])->toBeTrue()
        ->and($folder['canManage'])->toBeFalse()
        ->and($folder['isSelf'])->toBeTrue();
});

test('another member sees no absences folder; permission 12 in the section manages it', function () {
    expect(memberFile()->absences(memberViewer(1), member()))->toBeNull()
        ->and(memberFile()->absences(memberViewer(1, [12 => [20]]), member()))->toBeNull();

    $folder = memberFile()->absences(memberViewer(1, [12 => [10]]), member());
    expect($folder['canManage'])->toBeTrue()->and($folder['canDeclare'])->toBeTrue();
});

test('expense claims show to the member, their managers and permission 59 only', function () {
    expect(memberFile()->expenses(memberViewer(1), member()))->toBeNull()
        ->and(memberFile()->expenses(memberViewer(1, [59 => [10]]), member())['canCreate'])->toBeFalse()
        ->and(memberFile()->expenses(memberViewer(3), member())['canCreate'])->toBeTrue()
        ->and(memberFile()->expenses(memberViewer(2, [], [77]), member())['notes'])->toHaveCount(1);
});

test('availability is editable by the member and by permission 10, read only with 56', function () {
    $days = now()->daysInMonth;

    expect(memberFile()->availability(memberViewer(1), member(), 0))->toBeNull()
        ->and(memberFile()->availability(memberViewer(1, [56 => [10]]), member(), 0)['canEdit'])->toBeFalse()
        ->and(memberFile()->availability(memberViewer(1, [10 => [10]]), member(), 0)['canEdit'])->toBeTrue()
        ->and(memberFile()->availability(memberViewer(2, [], [38]), member(), 0)['days'])->toHaveCount($days);
});

test('the calendar shows to the member and to permission 56 in their section', function () {
    expect(memberFile()->calendar(memberViewer(2), member()))->toBeTrue()
        ->and(memberFile()->calendar(memberViewer(1, [56 => [20]]), member()))->toBeFalse()
        ->and(memberFile()->calendar(memberViewer(1, [56 => [10]]), member()))->toBeTrue();
});

test('a manager with permission 10 toggles a member\'s slot; without it the toggle is refused', function () {
    $toggle = function (User $as) {
        $request = Request::create('/planning/availability/toggle', 'POST', ['date' => now()->toDateString(), 'period' => 1, 'person' => 2]);
        $request->setUserResolver(fn () => $as);
        auth()->setUser($as);

        return app(AvailabilityController::class)->toggle($request);
    };

    expect(fn () => $toggle(memberViewer(1)))->toThrow(HttpException::class);

    expect($toggle(memberViewer(1, [10 => [10]]))->getData(true))->toBe(['available' => true])
        ->and(DB::table('disponibilite')->where('P_ID', 2)->count())->toBe(1);
});

test('the periods of a day follow the setting and carry slot tokens', function () {
    $month = app(AvailabilityMonthService::class)->forPeople([2], now()->startOfDay(), now()->startOfDay());

    expect($month['periodColor'])->each->toStartWith('var(--ob-slot-');
});
