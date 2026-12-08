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

use App\Services\OrganizationService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::create('section', function ($t): void {
        $t->integer('S_ID')->primary();
        $t->integer('S_PARENT')->nullable();
        $t->string('S_CODE');
        $t->string('S_DESCRIPTION')->nullable();
        $t->integer('S_ORDER')->default(0);
        $t->integer('S_INACTIVE')->default(0);
    });
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->string('P_NOM');
        $t->string('P_PRENOM');
        $t->integer('P_SECTION');
        $t->integer('P_OLD_MEMBER')->default(0);
        $t->integer('GP_ID')->default(0);
        $t->date('P_FIN')->nullable();
    });
    Schema::create('ob_group', function ($t): void {
        $t->integer('id')->primary();
        $t->string('kind');
        $t->string('name');
        $t->integer('ordering')->default(0);
    });
    Schema::create('ob_user_assignment', function ($t): void {
        $t->integer('person_id');
        $t->integer('group_id');
        $t->integer('section_id');
    });

    DB::table('section')->insert([
        ['S_ID' => 0, 'S_PARENT' => -1, 'S_CODE' => 'CIS', 'S_DESCRIPTION' => 'Centre', 'S_ORDER' => 0, 'S_INACTIVE' => 0],
        ['S_ID' => 1, 'S_PARENT' => 0, 'S_CODE' => 'NORD', 'S_DESCRIPTION' => 'Nord', 'S_ORDER' => 1, 'S_INACTIVE' => 0],
        ['S_ID' => 2, 'S_PARENT' => 0, 'S_CODE' => 'SUD', 'S_DESCRIPTION' => 'Sud', 'S_ORDER' => 2, 'S_INACTIVE' => 0],
        ['S_ID' => 3, 'S_PARENT' => 1, 'S_CODE' => 'OLD', 'S_DESCRIPTION' => 'Fermée', 'S_ORDER' => 1, 'S_INACTIVE' => 1],
    ]);
    DB::table('pompier')->insert([
        ['P_ID' => 1, 'P_NOM' => 'Durand', 'P_PRENOM' => 'ALICE', 'P_SECTION' => 1, 'P_OLD_MEMBER' => 0],
        ['P_ID' => 2, 'P_NOM' => 'Martin', 'P_PRENOM' => 'Paul', 'P_SECTION' => 1, 'P_OLD_MEMBER' => 0],
        ['P_ID' => 3, 'P_NOM' => 'Ancien', 'P_PRENOM' => 'Jean', 'P_SECTION' => 1, 'P_OLD_MEMBER' => 1],
    ]);
    DB::table('ob_group')->insert([
        ['id' => 10, 'kind' => 'role', 'name' => 'Adjoint', 'ordering' => 2],
        ['id' => 11, 'kind' => 'role', 'name' => 'Chef', 'ordering' => 1],
    ]);
    DB::table('ob_user_assignment')->insert([
        ['person_id' => 2, 'group_id' => 10, 'section_id' => 1],
        ['person_id' => 1, 'group_id' => 11, 'section_id' => 1],
    ]);
});

test('sections nest under their parent with chief and member count', function () {
    $tree = app(OrganizationService::class)->orgTree();

    expect($tree)->toHaveCount(1)
        ->and($tree[0]['code'])->toBe('CIS')
        ->and(array_column($tree[0]['children'], 'code'))->toBe(['NORD', 'SUD']);

    $nord = $tree[0]['children'][0];
    expect($nord['chief'])->toBe('Alice DURAND')
        ->and($nord['count'])->toBe(2)
        ->and(array_column($nord['members'], 'name'))->toBe(['Alice DURAND', 'Paul MARTIN'])
        ->and($nord['members'][1]['role'])->toBe('Adjoint')
        ->and($tree[0]['children'][1]['chief'])->toBe('');
});

test('inactive sections are left out', function () {
    $tree = app(OrganizationService::class)->orgTree();

    expect($tree[0]['children'][0]['children'])->toBe([]);
});

test('only visible sections are listed, a section under a hidden parent becomes a root', function () {
    $tree = app(OrganizationService::class)->orgTree([1, 2]);

    expect(array_column($tree, 'code'))->toBe(['NORD', 'SUD']);
});

test('ancestors of a section are found', function () {
    $service = app(OrganizationService::class);

    expect($service->ancestorIds($service->orgTree(), 2))->toBe([0, 2])
        ->and($service->ancestorIds($service->orgTree(), 99))->toBe([]);
});
