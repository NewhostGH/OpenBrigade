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

use App\Services\StatisticsHealthService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/* Dashboard napkin: health indicators of a section. */

/** Insert row by row: the rows do not all carry the same columns. */
function seed(string $table, array $rows): void
{
    foreach ($rows as $row) {
        DB::table($table)->insert($row);
    }
}

beforeEach(function () {
    $this->travelTo(now()->setDate(2026, 11, 9)->startOfDay());
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->string('P_NOM');
        $t->string('P_PRENOM');
        $t->integer('P_SECTION');
        $t->integer('P_OLD_MEMBER')->default(0);
        $t->integer('GP_ID')->default(0);
        $t->date('P_FIN')->nullable();
        $t->date('P_BIRTHDATE')->nullable();
        $t->date('P_DATE_ENGAGEMENT')->nullable();
    });
    Schema::create('evenement', function ($t): void {
        $t->integer('E_CODE')->primary();
        $t->string('TE_CODE');
        $t->integer('S_ID');
        $t->integer('E_NB')->default(0);
        $t->integer('E_CANCELED')->default(0);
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
    });
    Schema::create('qualification', function ($t): void {
        $t->integer('P_ID');
        $t->date('Q_EXPIRATION')->nullable();
    });
    Schema::create('vehicule_position', function ($t): void {
        $t->string('VP_ID')->primary();
        $t->integer('VP_OPERATIONNEL');
    });
    Schema::create('vehicule', function ($t): void {
        $t->increments('V_ID');
        $t->integer('S_ID');
        $t->string('VP_ID')->nullable();
        $t->date('V_CT_DATE')->nullable();
        $t->date('V_ASS_DATE')->nullable();
    });
    Schema::create('consommable', function ($t): void {
        $t->increments('C_ID');
        $t->integer('S_ID');
        $t->integer('C_NOMBRE')->default(0);
        $t->integer('C_MINIMUM')->default(0);
        $t->date('C_DATE_PEREMPTION')->nullable();
    });
    Schema::create('personnel_cotisation', function ($t): void {
        $t->increments('PC_ID');
        $t->integer('P_ID');
        $t->integer('ANNEE');
    });
    Schema::create('indisponibilite', function ($t): void {
        $t->increments('I_CODE');
        $t->integer('P_ID');
        $t->string('I_STATUS');
    });
    Schema::create('note_de_frais', function ($t): void {
        $t->increments('NF_ID');
        $t->integer('S_ID');
        $t->string('FS_CODE');
    });
    Schema::create('remplacement', function ($t): void {
        $t->increments('R_ID');
        $t->integer('E_CODE');
        $t->integer('APPROVED')->default(0);
        $t->integer('REJECTED')->default(0);
    });
});

test('an empty section gives zeroes and no division by zero', function () {
    $h = app(StatisticsHealthService::class)->forSection(1, 2026);

    expect($h['members'])->toBe(0)
        ->and($h['participation'])->toBe(0)
        ->and($h['fillRate'])->toBeNull()
        ->and($h['avgSeniority'])->toBeNull()
        ->and($h['duesPaid'])->toBeNull()
        ->and($h['weekdays'])->toBe([0, 0, 0, 0, 0, 0, 0])
        ->and($h['facts']['doyen'])->toBeNull();
});

test('it counts the team, the activities, skills, fleet, stock and what waits', function () {
    seed('pompier', [
        ['P_ID' => 1, 'P_NOM' => 'Durand', 'P_PRENOM' => 'Ana', 'P_SECTION' => 1, 'P_BIRTHDATE' => '2000-11-20', 'P_DATE_ENGAGEMENT' => '2016-11-09'],
        ['P_ID' => 2, 'P_NOM' => 'Martin', 'P_PRENOM' => 'Luc', 'P_SECTION' => 1, 'P_BIRTHDATE' => '1980-03-01', 'P_DATE_ENGAGEMENT' => '2024-11-09'],
        ['P_ID' => 3, 'P_NOM' => 'Autre', 'P_PRENOM' => 'Zoé', 'P_SECTION' => 2, 'P_BIRTHDATE' => '1990-01-01', 'P_DATE_ENGAGEMENT' => '2020-01-01'],
        ['P_ID' => 4, 'P_NOM' => 'Parti', 'P_PRENOM' => 'Max', 'P_SECTION' => 1, 'P_OLD_MEMBER' => 1],
    ]);
    // Monday 2026-11-02, needs 4 people, one of the two members came.
    seed('evenement', [['E_CODE' => 10, 'TE_CODE' => 'FOR', 'S_ID' => 1, 'E_NB' => 4], ['E_CODE' => 11, 'TE_CODE' => 'FOR', 'S_ID' => 1, 'E_CANCELED' => 1]]);
    seed('evenement_horaire', [['E_CODE' => 10, 'EH_ID' => 1, 'EH_DATE_DEBUT' => '2026-11-02'], ['E_CODE' => 11, 'EH_ID' => 1, 'EH_DATE_DEBUT' => '2026-11-03']]);
    DB::table('evenement_participation')->insert(['E_CODE' => 10, 'EH_ID' => 1, 'P_ID' => 1]);
    seed('qualification', [['P_ID' => 1, 'Q_EXPIRATION' => '2026-12-01'], ['P_ID' => 1, 'Q_EXPIRATION' => '2026-01-01'], ['P_ID' => 2, 'Q_EXPIRATION' => '2030-01-01'], ['P_ID' => 3, 'Q_EXPIRATION' => '2026-01-01']]);
    seed('vehicule_position', [['VP_ID' => 'OP', 'VP_OPERATIONNEL' => 3], ['VP_ID' => 'LIM', 'VP_OPERATIONNEL' => 2], ['VP_ID' => 'PAN', 'VP_OPERATIONNEL' => 0]]);
    seed('vehicule', [
        ['S_ID' => 1, 'VP_ID' => 'OP', 'V_CT_DATE' => '2026-11-20'],
        ['S_ID' => 1, 'VP_ID' => 'LIM'],
        ['S_ID' => 1, 'VP_ID' => 'PAN'],
        ['S_ID' => 2, 'VP_ID' => 'OP'],
    ]);
    seed('consommable', [['S_ID' => 1, 'C_NOMBRE' => 1, 'C_MINIMUM' => 5], ['S_ID' => 1, 'C_NOMBRE' => 9, 'C_MINIMUM' => 5, 'C_DATE_PEREMPTION' => '2026-12-15']]);
    seed('personnel_cotisation', [['P_ID' => 1, 'ANNEE' => 2026], ['P_ID' => 3, 'ANNEE' => 2026]]);
    seed('indisponibilite', [['P_ID' => 1, 'I_STATUS' => 'ATT'], ['P_ID' => 2, 'I_STATUS' => 'VAL'], ['P_ID' => 3, 'I_STATUS' => 'ATT']]);
    seed('note_de_frais', [['S_ID' => 1, 'FS_CODE' => 'ATTV'], ['S_ID' => 1, 'FS_CODE' => 'REMB']]);
    seed('remplacement', [['E_CODE' => 10], ['E_CODE' => 10, 'REJECTED' => 1]]);

    $h = app(StatisticsHealthService::class)->forSection(1, 2026);

    expect($h['members'])->toBe(2)
        ->and($h['participation'])->toBe(50)
        ->and($h['fillRate'])->toBe(25)
        ->and($h['avgSeniority'])->toBe(6.0)
        ->and($h['ages']['25-34'])->toBe(1)
        ->and($h['ages']['45-54'])->toBe(1)
        ->and($h['weekdays'][0])->toBe(1)
        ->and($h['cancelled'])->toBe(1)
        ->and($h['skills'])->toBe(['valid' => 1, 'soon' => 1, 'expired' => 1])
        ->and($h['vehicles'])->toBe(['ready' => 1, 'limited' => 1, 'down' => 1, 'due' => 1])
        ->and($h['stock'])->toBe(['low' => 1, 'expiring' => 1])
        ->and($h['duesPaid'])->toBe(50)
        ->and($h['pending'])->toBe(['absences' => 1, 'expenses' => 1, 'replacements' => 1])
        ->and($h['facts']['doyen'])->toBe(['name' => 'Ana DURAND', 'years' => 10])
        ->and($h['facts']['birthdays'])->toBe(1);
});
