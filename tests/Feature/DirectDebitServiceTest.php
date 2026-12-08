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

use App\Services\DirectDebitService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * #127: batch recording of direct-debit dues (legacy prelevements.php / save_prelevements.php).
 */

beforeEach(function () {
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->string('P_PROFESSION')->default('SPP');
        $t->integer('P_SECTION')->default(1);
        $t->integer('TP_ID')->default(1);
        $t->integer('P_OLD_MEMBER')->default(0);
        $t->integer('SUSPENDU')->default(0);
        $t->float('MONTANT_REGUL')->default(0);
    });
    Schema::create('section', function ($t): void {
        $t->integer('S_ID');
        $t->integer('S_PARENT')->nullable();
    });
    Schema::create('section_cotisation', function ($t): void {
        $t->integer('S_ID');
        $t->string('TP_CODE');
        $t->float('MONTANT');
    });
    Schema::create('periode', function ($t): void {
        $t->string('P_CODE');
        $t->integer('P_FRACTION')->default(1);
    });
    Schema::create('compte_bancaire', function ($t): void {
        $t->integer('CB_ID');
        $t->string('CB_TYPE');
        $t->string('IBAN')->nullable();
        $t->string('BIC')->nullable();
    });
    Schema::create('rejet', function ($t): void {
        $t->increments('R_ID');
        $t->integer('P_ID');
        $t->integer('REPRESENTER')->default(0);
        $t->integer('REGULARISE')->default(0);
        $t->date('DATE_REGUL')->nullable();
        $t->integer('REGUL_ID')->default(0);
    });
    Schema::create('personnel_cotisation', function ($t): void {
        $t->increments('PC_ID');
        $t->integer('P_ID');
        $t->integer('ANNEE');
        $t->string('PERIODE_CODE');
        $t->date('PC_DATE')->nullable();
        $t->float('MONTANT')->nullable();
        $t->integer('TP_ID')->default(0);
        $t->string('COMMENTAIRE')->nullable();
        $t->integer('REMBOURSEMENT')->default(0);
        $t->string('IBAN')->nullable();
        $t->string('BIC')->nullable();
    });

    DB::table('section')->insert([['S_ID' => 1, 'S_PARENT' => 0], ['S_ID' => 2, 'S_PARENT' => 1]]);
    DB::table('periode')->insert([['P_CODE' => 'T1', 'P_FRACTION' => 4]]);
    DB::table('section_cotisation')->insert([['S_ID' => 1, 'TP_CODE' => 'SPP', 'MONTANT' => 120]]);
    DB::table('compte_bancaire')->insert(['CB_ID' => 11, 'CB_TYPE' => 'P', 'IBAN' => 'FR7630006000011234567890189', 'BIC' => 'AGRIFRPP']);
    foreach ([
        ['P_ID' => 10, 'P_SECTION' => 2],                                  // parent tariff, 120 / 4 = 30
        ['P_ID' => 11, 'P_SECTION' => 1, 'MONTANT_REGUL' => 10],           // 30 + 10 regularisation, IBAN copied
        ['P_ID' => 12, 'TP_ID' => 2],                                      // pays by transfer: not concerned
        ['P_ID' => 13, 'SUSPENDU' => 1],                                   // suspended: not concerned
        ['P_ID' => 14],                                                    // already paid
    ] as $member) {
        DB::table('pompier')->insert($member);
    }
    DB::table('rejet')->insert(['P_ID' => 11, 'REPRESENTER' => 1]);
    DB::table('personnel_cotisation')->insert(['P_ID' => 14, 'ANNEE' => 2026, 'PERIODE_CODE' => 'T1', 'PC_DATE' => '2026-01-05', 'MONTANT' => 30, 'TP_ID' => 1]);
});

afterEach(function () {
    foreach (['pompier', 'section', 'section_cotisation', 'periode', 'compte_bancaire', 'rejet', 'personnel_cotisation'] as $t) {
        Schema::dropIfExists($t);
    }
});

function debitQuery()
{
    return DB::table('pompier as p')
        ->leftJoin('personnel_cotisation as pc', fn ($j) => $j->on('pc.P_ID', '=', 'p.P_ID')->where('pc.ANNEE', 2026)->where('pc.PERIODE_CODE', 'T1')->where('pc.REMBOURSEMENT', 0))
        ->join('section as s', 'p.P_SECTION', '=', 's.S_ID')
        ->select('p.P_ID')->orderBy('p.P_ID');
}

test('only unpaid, active debit members are pending, at the tariff share plus regularisation', function () {
    $pending = collect((new DirectDebitService)->pending(debitQuery(), 'T1'))->keyBy('pid');

    expect($pending->keys()->all())->toBe([10, 11])
        ->and($pending[10]['amount'])->toBe(30.0)
        ->and($pending[11]['amount'])->toBe(40.0)
        ->and($pending[11]['regul'])->toBe(10.0)
        ->and($pending[11]['iban'])->toBe('FR7630006000011234567890189');
});

test('recording writes one debit payment each, settles the regularisation, and is not repeated', function () {
    $service = new DirectDebitService;
    $done = $service->record($service->pending(debitQuery(), 'T1'), 2026, 'T1', '2026-02-05');

    expect($done)->toBe(['count' => 2, 'total' => 70.0, 'regul' => 10.0]);
    $row = DB::table('personnel_cotisation')->where('P_ID', 11)->first();
    expect($row->MONTANT)->toEqual(40)->and($row->TP_ID)->toBe(1)->and($row->PC_DATE)->toBe('2026-02-05')->and($row->BIC)->toBe('AGRIFRPP');
    expect(DB::table('pompier')->where('P_ID', 11)->value('MONTANT_REGUL'))->toEqual(0)
        ->and(DB::table('rejet')->where('P_ID', 11)->value('REGULARISE'))->toBe(1)
        ->and($service->pending(debitQuery(), 'T1'))->toBe([]);
});
