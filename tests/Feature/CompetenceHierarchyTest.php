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

use App\Services\CompetenceHierarchyService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Competence-hierarchy behaviour flags (#87): hide lower competences on event
 * lists, prolong lower expiry dates, mandatory vs optional prolongation.
 * Tables are created per test on the schemaless :memory: database.
 */

beforeEach(function () {
    Schema::create('poste_hierarchie', function ($t): void {
        $t->string('PH_CODE', 12)->primary();
        $t->string('PH_NAME', 40);
        $t->tinyInteger('PH_HIDE_LOWER')->default(0);
        $t->tinyInteger('PH_UPDATE_LOWER_EXPIRY')->default(0);
        $t->tinyInteger('PH_UPDATE_MANDATORY')->default(0);
    });
    Schema::create('poste', function ($t): void {
        $t->integer('PS_ID')->primary();
        $t->integer('EQ_ID')->default(1);
        $t->string('TYPE', 12);
        $t->string('DESCRIPTION', 60)->default('');
        $t->tinyInteger('PS_EXPIRABLE')->default(1);
        $t->string('PH_CODE', 12)->nullable();
        $t->tinyInteger('PH_LEVEL')->default(0);
        $t->integer('PS_ORDER')->default(0);
        $t->integer('DAYS_WARNING')->default(30);
    });
    Schema::create('qualification', function ($t): void {
        $t->integer('P_ID');
        $t->integer('PS_ID');
        $t->string('Q_VAL', 100)->nullable();
        $t->date('Q_EXPIRATION')->nullable();
    });
    Schema::create('categorie_evenement_affichage', function ($t): void {
        $t->string('CEV_CODE', 5);
        $t->integer('EQ_ID');
        $t->tinyInteger('FLAG1')->default(1);
    });
    Schema::create('type_evenement', function ($t): void {
        $t->string('TE_CODE', 5)->primary();
        $t->string('CEV_CODE', 5);
    });

    DB::table('poste_hierarchie')->insert([
        ['PH_CODE' => 'SEC', 'PH_NAME' => 'Secourisme', 'PH_HIDE_LOWER' => 1, 'PH_UPDATE_LOWER_EXPIRY' => 1, 'PH_UPDATE_MANDATORY' => 0],
        ['PH_CODE' => 'FOR', 'PH_NAME' => 'Formateurs', 'PH_HIDE_LOWER' => 0, 'PH_UPDATE_LOWER_EXPIRY' => 1, 'PH_UPDATE_MANDATORY' => 1],
        ['PH_CODE' => 'OFF', 'PH_NAME' => 'Sans effet', 'PH_HIDE_LOWER' => 0, 'PH_UPDATE_LOWER_EXPIRY' => 0, 'PH_UPDATE_MANDATORY' => 0],
    ]);
    DB::table('poste')->insert([
        ['PS_ID' => 1, 'EQ_ID' => 1, 'TYPE' => 'PSC1', 'PH_CODE' => 'SEC', 'PH_LEVEL' => 1, 'PS_EXPIRABLE' => 1],
        ['PS_ID' => 2, 'EQ_ID' => 1, 'TYPE' => 'PSE1', 'PH_CODE' => 'SEC', 'PH_LEVEL' => 2, 'PS_EXPIRABLE' => 1],
        ['PS_ID' => 3, 'EQ_ID' => 1, 'TYPE' => 'PSE2', 'PH_CODE' => 'SEC', 'PH_LEVEL' => 3, 'PS_EXPIRABLE' => 1],
        ['PS_ID' => 4, 'EQ_ID' => 1, 'TYPE' => 'CHEF', 'PH_CODE' => 'SEC', 'PH_LEVEL' => 4, 'PS_EXPIRABLE' => 0],
        ['PS_ID' => 5, 'EQ_ID' => 2, 'TYPE' => 'PAE PSC', 'PH_CODE' => 'OFF', 'PH_LEVEL' => 1, 'PS_EXPIRABLE' => 1],
        ['PS_ID' => 6, 'EQ_ID' => 2, 'TYPE' => 'FDF PSE', 'PH_CODE' => 'FOR', 'PH_LEVEL' => 2, 'PS_EXPIRABLE' => 1],
        ['PS_ID' => 7, 'EQ_ID' => 2, 'TYPE' => 'PAE PSE', 'PH_CODE' => 'FOR', 'PH_LEVEL' => 1, 'PS_EXPIRABLE' => 1],
        ['PS_ID' => 8, 'EQ_ID' => 3, 'TYPE' => 'PERMIS', 'PH_CODE' => null, 'PH_LEVEL' => 0, 'PS_EXPIRABLE' => 1],
    ]);
    DB::table('type_evenement')->insert(['TE_CODE' => 'DPS', 'CEV_CODE' => 'C_OPE']);
    DB::table('categorie_evenement_affichage')->insert([
        ['CEV_CODE' => 'C_OPE', 'EQ_ID' => 1, 'FLAG1' => 1],
        ['CEV_CODE' => 'C_OPE', 'EQ_ID' => 2, 'FLAG1' => 1],
        ['CEV_CODE' => 'C_OPE', 'EQ_ID' => 3, 'FLAG1' => 0],
    ]);
});

afterEach(function () {
    foreach (['poste_hierarchie', 'poste', 'qualification', 'categorie_evenement_affichage', 'type_evenement'] as $table) {
        Schema::dropIfExists($table);
    }
});

function hierarchyService(): CompetenceHierarchyService
{
    return new CompetenceHierarchyService;
}

function qualExpiry(int $pid, int $psId): ?string
{
    $v = DB::table('qualification')->where('P_ID', $pid)->where('PS_ID', $psId)->value('Q_EXPIRATION');

    return $v === null ? null : substr((string) $v, 0, 10);
}

it('reports the prolongation mode of a competence', function () {
    expect(hierarchyService()->prolongationMode(3))->toBe(CompetenceHierarchyService::MODE_OPTIONAL)
        ->and(hierarchyService()->prolongationMode(6))->toBe(CompetenceHierarchyService::MODE_MANDATORY)
        ->and(hierarchyService()->prolongationMode(5))->toBe(CompetenceHierarchyService::MODE_NONE)
        ->and(hierarchyService()->prolongationMode(8))->toBe(CompetenceHierarchyService::MODE_NONE);
});

it('prolongs lower expirable competences of the hierarchy, forward only', function () {
    DB::table('qualification')->insert([
        ['P_ID' => 10, 'PS_ID' => 1, 'Q_EXPIRATION' => '2026-01-01'],
        ['P_ID' => 10, 'PS_ID' => 2, 'Q_EXPIRATION' => '2030-01-01'],
        ['P_ID' => 10, 'PS_ID' => 3, 'Q_EXPIRATION' => '2027-06-30'],
        ['P_ID' => 10, 'PS_ID' => 8, 'Q_EXPIRATION' => '2026-01-01'],
        ['P_ID' => 11, 'PS_ID' => 1, 'Q_EXPIRATION' => '2026-01-01'],
    ]);

    $count = hierarchyService()->prolongLowerExpiries(10, 3, '2027-06-30');

    expect($count)->toBe(1)
        ->and(qualExpiry(10, 1))->toBe('2027-06-30')  // lower, earlier: prolonged
        ->and(qualExpiry(10, 2))->toBe('2030-01-01')  // lower, later: untouched
        ->and(qualExpiry(10, 8))->toBe('2026-01-01')  // other hierarchy
        ->and(qualExpiry(11, 1))->toBe('2026-01-01'); // other member
});

it('skips optional prolongation when the trainer opts out, never when mandatory', function () {
    DB::table('qualification')->insert([
        ['P_ID' => 10, 'PS_ID' => 1, 'Q_EXPIRATION' => '2026-01-01'],
        ['P_ID' => 10, 'PS_ID' => 7, 'Q_EXPIRATION' => '2026-01-01'],
    ]);

    expect(hierarchyService()->prolongLowerExpiries(10, 3, '2028-01-01', false))->toBe(0)
        ->and(qualExpiry(10, 1))->toBe('2026-01-01')
        ->and(hierarchyService()->prolongLowerExpiries(10, 6, '2028-01-01', false))->toBeGreaterThan(0)
        ->and(qualExpiry(10, 7))->toBe('2028-01-01');
});

it('renews the PSC trainer competence with the PSE trainer one', function () {
    DB::table('qualification')->insert(['P_ID' => 10, 'PS_ID' => 5, 'Q_EXPIRATION' => '2026-01-01']);

    hierarchyService()->prolongLowerExpiries(10, 6, '2029-12-31');

    expect(qualExpiry(10, 5))->toBe('2029-12-31');
});

it('does nothing without an expiry date or a flagged hierarchy', function () {
    DB::table('qualification')->insert(['P_ID' => 10, 'PS_ID' => 5, 'Q_EXPIRATION' => '2026-01-01']);

    expect(hierarchyService()->prolongLowerExpiries(10, 3, null))->toBe(0)
        ->and(hierarchyService()->prolongLowerExpiries(10, 5, '2030-01-01'))->toBe(0);
});

it('shows only the highest competence of a hide-lower hierarchy on events', function () {
    $future = now()->addYear()->toDateString();
    DB::table('qualification')->insert([
        ['P_ID' => 10, 'PS_ID' => 1, 'Q_VAL' => '1', 'Q_EXPIRATION' => $future],
        ['P_ID' => 10, 'PS_ID' => 2, 'Q_VAL' => '1', 'Q_EXPIRATION' => $future],
        ['P_ID' => 10, 'PS_ID' => 6, 'Q_VAL' => '1', 'Q_EXPIRATION' => $future],
        ['P_ID' => 10, 'PS_ID' => 7, 'Q_VAL' => '1', 'Q_EXPIRATION' => $future],
        ['P_ID' => 10, 'PS_ID' => 8, 'Q_VAL' => '1', 'Q_EXPIRATION' => $future],
    ]);

    $types = array_column(hierarchyService()->eventCompetences([10], 'DPS')[10], 'type');

    // SEC hides PSC1 under PSE1; FOR does not hide; PERMIS's team is not shown for this category.
    expect($types)->toEqualCanonicalizing(['PSE1', 'FDF PSE', 'PAE PSE']);
});

it('colours competences by expiry like legacy', function () {
    DB::table('qualification')->insert([
        ['P_ID' => 10, 'PS_ID' => 3, 'Q_VAL' => '1', 'Q_EXPIRATION' => null],
        ['P_ID' => 10, 'PS_ID' => 6, 'Q_VAL' => null, 'Q_EXPIRATION' => now()->addDays(10)->toDateString()],
        ['P_ID' => 10, 'PS_ID' => 7, 'Q_VAL' => null, 'Q_EXPIRATION' => now()->subDay()->toDateString()],
        ['P_ID' => 11, 'PS_ID' => 1, 'Q_VAL' => null, 'Q_EXPIRATION' => null],
    ]);

    $result = hierarchyService()->eventCompetences([10, 11], 'DPS');
    $status = fn (int $pid) => array_column($result[$pid], 'status', 'type');

    expect($status(10))->toBe(['PSE2' => 'valid', 'FDF PSE' => 'expiring', 'PAE PSE' => 'expired'])
        ->and($status(11))->toBe(['PSC1' => 'held']);
});
