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
use App\Services\DpsSizingService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * #54 DPS sizing: port of eBrigade's CalcRIS (RNMSC-DPS grid), saved in
 * evenement_facturation (dim*) and evenement.E_NB_DPS.
 */

test('the grid gives the legacy results', function (int $p1, float $p2, float $e1, float $e2, int $actors, string $type, int $aiders, array $split, int $staff) {
    $r = app(DpsSizingService::class)->calculate($p1, $p2, $e1, $e2, $actors);

    expect($r['type'])->toBe($type)
        ->and($r['first_aiders'])->toBe($aiders)
        ->and([$r['sectors'], $r['posts'], $r['teams'], $r['pairs']])->toBe($split)
        ->and($r['staff'])->toBe($staff);
})->with([
    'small public: PAPS' => [1500, 0.25, 0.25, 0.25, 0, 'PAPS', 2, [0, 0, 0, 1], 2],
    'PAPS but help far away' => [1000, 0.25, 0.25, 0.40, 0, 'DPS-PE', 4, [0, 1, 0, 0], 4],
    'DPS-PE, odd RIS rounded up' => [10000, 0.35, 0.30, 0.25, 0, 'DPS-PE', 10, [0, 1, 1, 1], 10],
    'DPS-ME with management' => [20000, 0.30, 0.30, 0.30, 0, 'DPS-ME', 18, [0, 2, 2, 1], 21],
    'DPS-GE with sectors' => [40000, 0.40, 0.40, 0.40, 0, 'DPS-GE', 48, [2, 4, 4, 8], 53],
    'public halved above 100,000' => [200000, 0.25, 0.25, 0.25, 0, 'DPS-GE', 114, [4, 10, 10, 17], 121],
    'actors added to the staff' => [10000, 0.35, 0.30, 0.25, 4, 'DPS-PE', 10, [0, 1, 1, 1], 14],
]);

test('below the threshold the competent authority decides, only the actors count', function () {
    $r = app(DpsSizingService::class)->calculate(200, 0.25, 0.25, 0.25, 4);

    expect($r['first_aiders'])->toBe(0)
        ->and($r['staff'])->toBe(4)
        ->and($r['type'])->toBe(__('dps.type_authority'));
});

describe('saving', function () {
    beforeEach(function () {
        Schema::create('type_evenement', function ($t): void {
            $t->string('TE_CODE')->primary();
            $t->integer('TE_DPS')->default(0);
        });
        Schema::create('evenement', function ($t): void {
            $t->integer('E_CODE')->primary();
            $t->string('TE_CODE');
            $t->integer('S_ID');
            $t->integer('E_PARENT')->nullable();
            $t->integer('E_CHEF')->nullable();
            $t->integer('C_ID')->nullable();
            $t->integer('E_NB_DPS')->default(0);
        });
        Schema::create('evenement_chef', function ($t): void {
            $t->integer('E_CODE');
            $t->integer('E_CHEF');
        });
        Schema::create('company', function ($t): void {
            $t->integer('C_ID')->primary();
            foreach (['C_NAME', 'C_CONTACT_NAME', 'C_ADDRESS', 'C_ZIP_CODE', 'C_CITY', 'C_FAX', 'C_EMAIL', 'C_PHONE'] as $c) {
                $t->string($c)->nullable();
            }
        });
        Schema::create('evenement_facturation', function ($t): void {
            $t->integer('E_ID')->primary();
            foreach (['dimP', 'dimP1', 'dimNbISActeurs', 'dimNbIS', 'dimSecteurs', 'dimPostes', 'dimEquipes', 'dimBinomes'] as $c) {
                $t->integer($c)->nullable();
            }
            foreach (['dimP2', 'dimE1', 'dimE2', 'dimRIS', 'dimRISCalc', 'dimI'] as $c) {
                $t->float($c)->nullable();
            }
            foreach (['dimNbISActeursCom', 'dimTypeDPS', 'dimTypeDPSComment', 'devis_orga', 'devis_contact', 'devis_adresse', 'devis_cp', 'devis_ville',
                'devis_fax', 'devis_email', 'devis_tel1', 'devis_tel2', 'devis_civilite'] as $c) {
                $t->string($c)->nullable();
            }
        });
        DB::table('type_evenement')->insert([['TE_CODE' => 'DPS', 'TE_DPS' => 1], ['TE_CODE' => 'FOR', 'TE_DPS' => 0]]);
        DB::table('company')->insert(['C_ID' => 3, 'C_NAME' => 'Mairie de Valence', 'C_PHONE' => '0475000000', 'C_CITY' => 'Valence']);
        DB::table('evenement')->insert([
            ['E_CODE' => 1, 'TE_CODE' => 'DPS', 'S_ID' => 30, 'E_PARENT' => null, 'C_ID' => 3],
            ['E_CODE' => 2, 'TE_CODE' => 'DPS', 'S_ID' => 30, 'E_PARENT' => 1, 'C_ID' => null],
            ['E_CODE' => 3, 'TE_CODE' => 'FOR', 'S_ID' => 30, 'E_PARENT' => null, 'C_ID' => null],
        ]);
    });

    afterEach(function () {
        foreach (['type_evenement', 'evenement', 'evenement_chef', 'company', 'evenement_facturation'] as $table) {
            Schema::dropIfExists($table);
        }
    });

    test('only main activities of a DPS type are sized, by managers and chiefs', function () {
        $dps = app(DpsSizingService::class);
        $event = fn (int $c) => DB::table('evenement')->where('E_CODE', $c)->first();
        $user = function (int $pid, array $perms) {
            $u = Mockery::mock(User::class)->makePartial();
            $u->forceFill(['P_ID' => $pid]);
            $u->shouldReceive('hasPermissionInSection')->andReturnUsing(fn (int $p, int $s) => in_array($p, $perms, true) && $s === 30);

            return $u;
        };
        DB::table('evenement_chef')->insert(['E_CODE' => 1, 'E_CHEF' => 9]);

        expect($dps->applies($event(1)))->toBeTrue()
            ->and($dps->applies($event(2)))->toBeFalse()
            ->and($dps->applies($event(3)))->toBeFalse()
            ->and($dps->canEdit($user(5, [15]), $event(1)))->toBeTrue()
            ->and($dps->canEdit($user(5, []), $event(1)))->toBeFalse()
            ->and($dps->canEdit($user(9, []), $event(1)))->toBeTrue();
    });

    test('saving stores the inputs and results, the minimum staff, and the client as quote recipient', function () {
        $dps = app(DpsSizingService::class);
        $dps->save(DB::table('evenement')->where('E_CODE', 1)->first(), ['P1' => 20000, 'P2' => 0.30, 'E1' => 0.30, 'E2' => 0.30, 'actors' => 4, 'actors_comment' => 'Pilotes']);

        $row = DB::table('evenement_facturation')->where('E_ID', 1)->first();
        expect((int) DB::table('evenement')->where('E_CODE', 1)->value('E_NB_DPS'))->toBe(25)
            ->and($row->dimTypeDPS)->toBe('DPS-ME')
            ->and((int) $row->dimNbIS)->toBe(18)
            ->and($row->devis_orga)->toBe('Mairie de Valence')
            ->and($row->devis_tel2)->toBe('0475000000')
            ->and($dps->inputs(1))->toMatchArray(['P1' => 20000, 'actors' => 4, 'actors_comment' => 'Pilotes', 'saved' => true])
            ->and($dps->inputs(3)['saved'])->toBeFalse();
    });
});

test('the DPS pages need a login', function () {
    $this->put('/operations/events/1/dps')->assertRedirect('/login');
});
