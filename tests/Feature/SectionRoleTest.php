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
use App\Services\OrganisationSetupService;
use App\Services\SectionRoleService;
use App\Services\SectionScopeService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;

/*
 * Section responsables (#41, legacy upd_responsable.php): roles offered for
 * the active organisation type, candidates from the section subtree, and
 * assignment guarded by permission 22 in the section.
 */

beforeEach(function () {
    Schema::create('section', function ($t): void {
        $t->integer('S_ID')->primary();
        $t->integer('S_PARENT')->default(0);
        $t->string('S_CODE')->default('');
        $t->string('S_DESCRIPTION')->default('');
    });
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->string('P_NOM');
        $t->string('P_PRENOM');
        $t->string('P_CODE')->default('');
        $t->integer('P_SECTION');
        $t->integer('P_OLD_MEMBER')->default(0);
        $t->string('P_STATUT')->default('BEN');
    });
    Schema::create('ob_group', function ($t): void {
        $t->smallInteger('id')->primary();
        $t->string('name', 60);
        $t->string('kind');
        $t->string('usage')->default('internes');
        $t->integer('org_type')->nullable();
        $t->integer('ordering')->default(50);
        $t->boolean('is_system')->default(false);
        $t->integer('password_policy_id')->nullable();
        $t->timestamps();
    });
    Schema::create('ob_personnel_section', function ($t): void {
        $t->increments('id');
        $t->integer('person_id');
        $t->integer('section_id');
        $t->timestamps();
    });
    Schema::create('ob_user_assignment', function ($t): void {
        $t->increments('id');
        $t->integer('person_id');
        $t->smallInteger('section_id');
        $t->smallInteger('group_id');
        $t->timestamps();
    });

    DB::table('section')->insert([
        ['S_ID' => 10, 'S_PARENT' => 0, 'S_CODE' => 'UD'],
        ['S_ID' => 11, 'S_PARENT' => 10, 'S_CODE' => 'ANT'],
        ['S_ID' => 20, 'S_PARENT' => 0, 'S_CODE' => 'AUTRE'],
    ]);
    DB::table('pompier')->insert([
        ['P_ID' => 1, 'P_NOM' => 'Martin', 'P_PRENOM' => 'Anne', 'P_SECTION' => 10, 'P_OLD_MEMBER' => 0, 'P_STATUT' => 'BEN'],
        ['P_ID' => 2, 'P_NOM' => 'Durand', 'P_PRENOM' => 'Luc', 'P_SECTION' => 11, 'P_OLD_MEMBER' => 0, 'P_STATUT' => 'BEN'],
        ['P_ID' => 3, 'P_NOM' => 'Ancien', 'P_PRENOM' => 'Paul', 'P_SECTION' => 10, 'P_OLD_MEMBER' => 1, 'P_STATUT' => 'BEN'],
        ['P_ID' => 4, 'P_NOM' => 'Externe', 'P_PRENOM' => 'Eva', 'P_SECTION' => 10, 'P_OLD_MEMBER' => 0, 'P_STATUT' => 'EXT'],
        ['P_ID' => 5, 'P_NOM' => 'Ailleurs', 'P_PRENOM' => 'Jo', 'P_SECTION' => 20, 'P_OLD_MEMBER' => 0, 'P_STATUT' => 'BEN'],
    ]);
    DB::table('ob_group')->insert([
        ['id' => 1000, 'name' => 'Chef de section', 'kind' => 'role', 'org_type' => 0],
        ['id' => 1060, 'name' => 'Chef de centre', 'kind' => 'role', 'org_type' => 3],
        ['id' => 1500, 'name' => 'Référent', 'kind' => 'role', 'org_type' => null],
        ['id' => 4, 'name' => 'Admin', 'kind' => 'group', 'org_type' => null],
    ]);

    $setup = Mockery::mock(OrganisationSetupService::class);
    $setup->shouldReceive('activeRoleOrgTypes')->andReturn([0, null]);
    $setup->shouldReceive('isCompleted')->andReturn(true);
    app()->instance(OrganisationSetupService::class, $setup);

    $scope = Mockery::mock(SectionScopeService::class);
    $scope->shouldReceive('descendantIds')->with(10)->andReturn([10, 11]);
    app()->instance(SectionScopeService::class, $scope);
});

afterEach(function () {
    foreach (['section', 'pompier', 'ob_group', 'ob_personnel_section', 'ob_user_assignment'] as $table) {
        Schema::dropIfExists($table);
    }
});

function rolesUser(bool $manage): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(['P_ID' => 99, 'P_SECTION' => 10, 'P_ACTIF' => 1]);
    $user->shouldReceive('hasPermission')->andReturn(true);
    $user->shouldReceive('hasPermissionInSection')->andReturnUsing(fn (int $fid) => $fid !== 22 || $manage);

    return $user;
}

test('only the active organisation type roles and custom roles are offered', function () {
    expect(app(SectionRoleService::class)->roles()->pluck('id')->all())->toBe([1000, 1500]);
});

test('roles of another organisation type still held in the section are shown', function () {
    DB::table('ob_user_assignment')->insert(['person_id' => 1, 'section_id' => 10, 'group_id' => 1060]);
    $service = app(SectionRoleService::class);

    expect($service->rolesShown($service->holders(10))->pluck('id')->all())->toBe([1000, 1500, 1060]);
});

test('candidates are active internal members of the section subtree', function () {
    // Jo's home is elsewhere but they also belong to the antenna (multi-site).
    DB::table('ob_personnel_section')->insert(['person_id' => 5, 'section_id' => 11]);

    expect(app(SectionRoleService::class)->candidates(10)->pluck('P_ID')->all())->toBe([5, 2, 1]);
});

test('assigning twice keeps one row and revoking removes it', function () {
    $service = app(SectionRoleService::class);
    $service->assign(10, 1000, 2);
    $service->assign(10, 1000, 2);
    expect(DB::table('ob_user_assignment')->count())->toBe(1)
        ->and($service->holders(10)->get(1000)->pluck('P_ID')->all())->toBe([2]);

    $service->revoke(10, 1000, 2);
    expect(DB::table('ob_user_assignment')->count())->toBe(0);
});

test('a section manager adds and removes a holder', function () {
    $this->actingAs(rolesUser(manage: true))
        ->post(route('organization.sections.roles.store', 10), ['group_id' => 1000, 'person_id' => 1])
        ->assertRedirect(route('organization.sections.show', [10, 'tab' => 'org-chart']));
    expect(DB::table('ob_user_assignment')->where(['section_id' => 10, 'group_id' => 1000, 'person_id' => 1])->exists())->toBeTrue();

    $this->delete(route('organization.sections.roles.destroy', [10, 1000, 1]))->assertRedirect();
    expect(DB::table('ob_user_assignment')->count())->toBe(0);
});

test('roles outside the offer and members outside the subtree are refused', function () {
    $this->actingAs(rolesUser(manage: true))
        ->post(route('organization.sections.roles.store', 10), ['group_id' => 1060, 'person_id' => 5])
        ->assertSessionHasErrors(['group_id', 'person_id']);
    expect(DB::table('ob_user_assignment')->count())->toBe(0);
});

test('without permission 22 in the section the change is forbidden', function () {
    $this->actingAs(rolesUser(manage: false))
        ->post(route('organization.sections.roles.store', 10), ['group_id' => 1000, 'person_id' => 1])
        ->assertForbidden();
    expect(DB::table('ob_user_assignment')->count())->toBe(0);
});
