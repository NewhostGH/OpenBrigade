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

use App\Services\VehicleSeatService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Vehicle seats (#117, legacy save_piquet.php / automaticPiquet.php): roles
 * per vehicle type, one seat per person and shift, competence checks and
 * automatic seating.
 */

beforeEach(function () {
    Schema::create('type_vehicule_role', function ($t): void {
        $t->string('TV_CODE');
        $t->integer('ROLE_ID');
        $t->string('ROLE_NAME');
        $t->integer('PS_ID')->default(0);
    });
    Schema::create('evenement_piquets_feu', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('EH_ID');
        $t->integer('V_ID');
        $t->integer('ROLE_ID');
        $t->integer('P_ID');
    });
    Schema::create('evenement_horaire', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('EH_ID');
        $t->date('EH_DATE_DEBUT');
        $t->time('EH_DEBUT')->nullable();
        $t->string('EH_DESCRIPTION')->nullable();
    });
    Schema::create('evenement_vehicule', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('EH_ID');
        $t->integer('V_ID');
    });
    Schema::create('vehicule', function ($t): void {
        $t->integer('V_ID')->primary();
        $t->string('TV_CODE');
        $t->string('V_INDICATIF')->nullable();
        $t->string('V_IMMATRICULATION')->nullable();
    });
    Schema::create('evenement_participation', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('EH_ID');
        $t->integer('P_ID');
        $t->integer('EP_ABSENT')->default(0);
    });
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->string('P_NOM');
        $t->string('P_PRENOM');
    });
    Schema::create('qualification', function ($t): void {
        $t->integer('P_ID');
        $t->integer('PS_ID');
        $t->string('Q_VAL')->nullable();
        $t->date('Q_EXPIRATION')->nullable();
    });
    Schema::create('poste', function ($t): void {
        $t->integer('PS_ID')->primary();
        $t->string('TYPE');
    });

    DB::table('poste')->insert(['PS_ID' => 50, 'TYPE' => 'CE']);
    DB::table('type_vehicule_role')->insert([
        ['TV_CODE' => 'VPSP', 'ROLE_ID' => 1, 'ROLE_NAME' => "chef d'agrès", 'PS_ID' => 50],
        ['TV_CODE' => 'VPSP', 'ROLE_ID' => 2, 'ROLE_NAME' => 'conducteur', 'PS_ID' => 0],
    ]);
    DB::table('vehicule')->insert([['V_ID' => 1, 'TV_CODE' => 'VPSP', 'V_INDICATIF' => 'VPSP 1'], ['V_ID' => 2, 'TV_CODE' => 'VL', 'V_INDICATIF' => 'VL 1']]);
    DB::table('evenement_horaire')->insert(['E_CODE' => 100, 'EH_ID' => 1, 'EH_DATE_DEBUT' => '2026-11-07', 'EH_DEBUT' => '08:00', 'EH_DESCRIPTION' => 'Jour']);
    DB::table('evenement_vehicule')->insert([['E_CODE' => 100, 'EH_ID' => 1, 'V_ID' => 1], ['E_CODE' => 100, 'EH_ID' => 1, 'V_ID' => 2]]);
    DB::table('pompier')->insert([
        ['P_ID' => 1, 'P_NOM' => 'Alpha', 'P_PRENOM' => 'Ann'],
        ['P_ID' => 2, 'P_NOM' => 'Bravo', 'P_PRENOM' => 'Bob'],
        ['P_ID' => 3, 'P_NOM' => 'Charlie', 'P_PRENOM' => 'Cy'],
    ]);
    DB::table('evenement_participation')->insert([
        ['E_CODE' => 100, 'EH_ID' => 1, 'P_ID' => 1, 'EP_ABSENT' => 0],
        ['E_CODE' => 100, 'EH_ID' => 1, 'P_ID' => 2, 'EP_ABSENT' => 0],
        ['E_CODE' => 100, 'EH_ID' => 1, 'P_ID' => 3, 'EP_ABSENT' => 1],
    ]);
    DB::table('qualification')->insert([
        ['P_ID' => 2, 'PS_ID' => 50, 'Q_VAL' => '1', 'Q_EXPIRATION' => null],
        ['P_ID' => 3, 'PS_ID' => 50, 'Q_VAL' => '1', 'Q_EXPIRATION' => null],
    ]);
});

afterEach(function () {
    foreach (['type_vehicule_role', 'evenement_piquets_feu', 'evenement_horaire', 'evenement_vehicule', 'vehicule',
        'evenement_participation', 'pompier', 'qualification', 'poste'] as $table) {
        Schema::dropIfExists($table);
    }
});

test('the board lists vehicles with roles and only qualified present participants', function () {
    $board = app(VehicleSeatService::class)->board(100);

    expect($board)->toHaveCount(1)
        ->and($board[0]['vehicles'])->toHaveCount(1) // the VL has no roles
        ->and(collect($board[0]['vehicles'][0]['roles'][0]['candidates'])->pluck('id')->all())->toBe([2]) // CE holder, 3 is absent
        ->and(collect($board[0]['vehicles'][0]['roles'][1]['candidates'])->pluck('id')->all())->toBe([1, 2]);
});

test('a person holds one seat per shift and needs the role competence', function () {
    $seats = app(VehicleSeatService::class);

    expect($seats->assign(100, 1, 1, 1, 1))->toBeFalse() // no CE
        ->and($seats->assign(100, 1, 1, 1, 3))->toBeFalse() // absent
        ->and($seats->assign(100, 1, 1, 2, 2))->toBeTrue()
        ->and($seats->assign(100, 1, 1, 1, 2))->toBeTrue(); // moves from conducteur to chef

    expect(DB::table('evenement_piquets_feu')->get(['ROLE_ID', 'P_ID'])->map(fn ($r) => $r->ROLE_ID.':'.$r->P_ID)->all())->toBe(['1:2']);

    $seats->assign(100, 1, 1, 1, null);
    expect(DB::table('evenement_piquets_feu')->count())->toBe(0);
});

test('automatic seating fills competence roles first', function () {
    $result = app(VehicleSeatService::class)->autoAssign(100);

    expect($result)->toBe(['assigned' => 2, 'missing' => 0])
        ->and(DB::table('evenement_piquets_feu')->orderBy('ROLE_ID')->pluck('P_ID')->all())->toBe([2, 1]);
});

test('saving roles renumbers them and drops seats of removed roles', function () {
    DB::table('evenement_piquets_feu')->insert(['E_CODE' => 100, 'EH_ID' => 1, 'V_ID' => 1, 'ROLE_ID' => 2, 'P_ID' => 1]);

    app(VehicleSeatService::class)->saveRoles('VPSP', [['name' => 'chef', 'ps' => 50]]);

    expect(DB::table('type_vehicule_role')->where('TV_CODE', 'VPSP')->pluck('ROLE_NAME')->all())->toBe(['chef'])
        ->and(DB::table('evenement_piquets_feu')->count())->toBe(0);
});
