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

use App\Http\Controllers\OnCallController;
use App\Models\User;
use App\Services\OnCallService;
use App\Services\OrganisationSetupService;
use App\Services\SectionScopeService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Mockery\MockInterface;

/*
 * Garde ▸ Astreintes add / edit / delete (#120, legacy astreinte_edit.php / astreinte_save.php).
 */

beforeEach(function () {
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
    Schema::create('section', fn ($t) => [$t->integer('S_ID'), $t->string('S_CODE'), $t->string('S_DESCRIPTION')]);
    Schema::create('pompier', fn ($t) => [$t->integer('P_ID'), $t->string('P_NOM'), $t->string('P_PRENOM'), $t->integer('P_SECTION'), $t->integer('P_OLD_MEMBER')->default(0), $t->string('P_STATUT')->default('BEN')]);

    DB::table('ob_group')->insert([
        ['id' => 6, 'name' => 'User', 'kind' => 'group', 'org_type' => null, 'ordering' => 0],
        ['id' => 1020, 'name' => 'Chef de section', 'kind' => 'role', 'org_type' => 1, 'ordering' => 1],
        ['id' => 1040, 'name' => 'Chef de centre', 'kind' => 'role', 'org_type' => 2, 'ordering' => 1],
    ]);
    DB::table('groupe')->insert(['GP_ID' => 102, 'GP_DESCRIPTION' => 'Cadre de permanence']);
    DB::table('section')->insert([['S_ID' => 10, 'S_CODE' => 'D26', 'S_DESCRIPTION' => 'Drôme'], ['S_ID' => 20, 'S_CODE' => 'D38', 'S_DESCRIPTION' => 'Isère']]);
    DB::table('pompier')->insert(['P_ID' => 5, 'P_NOM' => 'Roux', 'P_PRENOM' => 'Ana', 'P_SECTION' => 10]);

    $scope = Mockery::mock(SectionScopeService::class);
    $scope->shouldReceive('visibleSectionIds')->andReturn([10, 20]);
    $scope->shouldReceive('defaultSectionId')->andReturn(10);
    app()->instance(SectionScopeService::class, $scope);
    $setup = Mockery::mock(OrganisationSetupService::class);
    $setup->shouldReceive('activeRoleOrgTypes')->andReturn([1, null]);
    app()->instance(OrganisationSetupService::class, $setup);
});

afterEach(function () {
    foreach (['astreinte', 'ob_group', 'groupe', 'section', 'pompier'] as $table) {
        Schema::dropIfExists($table);
    }
});

/** @param  list<int>  $sections sections where the user holds permission 26 */
function onCallUser(array $sections): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(['P_ID' => 1]);
    $user->shouldReceive('hasPermissionInSection')->andReturnUsing(fn (int $fid, int $sid) => $fid === 26 && in_array($sid, $sections, true));

    return $user;
}

test('the roles are the section roles of the organisation type; old entries keep their eBrigade label', function () {
    $service = app(OnCallService::class);

    expect($service->roles()->all())->toBe([1020 => 'Chef de section'])
        ->and($service->roleLabel(102))->toBe('Cadre de permanence')
        ->and($service->roleLabel(1020))->toBe('Chef de section')
        ->and($service->sections(onCallUser([20]))->pluck('S_ID')->all())->toBe([20]);
});

test('an on-call period is saved with who changed it, and the end must follow the start', function () {
    $user = onCallUser([10]);
    $id = app(OnCallService::class)->save(null, ['S_ID' => 10, 'GP_ID' => 1020, 'P_ID' => 5, 'AS_DEBUT' => '2026-11-07 08:00:00', 'AS_FIN' => '2026-11-08 08:00:00'], $user);
    expect(DB::table('astreinte')->where('AS_ID', $id)->value('AS_UPDATED_BY'))->toBe(1);

    $request = Request::create('/operations/duty/monthly', 'POST', ['S_ID' => 10, 'GP_ID' => 1020, 'P_ID' => 5, 'AS_DEBUT' => '2026-11-08T08:00', 'AS_FIN' => '2026-11-07T08:00']);
    $request->setUserResolver(fn () => $user);
    expect(fn () => app(OnCallController::class)->store($request))->toThrow(ValidationException::class);

    $request = Request::create('/operations/duty/monthly', 'POST', ['S_ID' => 20, 'GP_ID' => 1020, 'P_ID' => 5, 'AS_DEBUT' => '2026-11-07T08:00', 'AS_FIN' => '2026-11-08T08:00']);
    $request->setUserResolver(fn () => $user);
    expect(fn () => app(OnCallController::class)->store($request))->toThrow(ValidationException::class); // no permission 26 in section 20
});
