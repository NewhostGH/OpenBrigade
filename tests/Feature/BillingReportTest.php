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

use App\Services\BillingReportService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Billing reports (#31, legacy export-sql.php "facturation" group).
 */

beforeEach(function () {
    Schema::create('evenement', function ($t): void {
        $t->integer('E_CODE')->primary();
        $t->string('TE_CODE');
        $t->integer('S_ID');
        $t->string('E_LIBELLE');
        $t->string('E_LIEU')->default('');
        $t->integer('E_PARENT')->nullable();
        $t->integer('E_CANCELED')->default(0);
        $t->string('E_CANCEL_DETAIL')->nullable();
        $t->float('E_TARIF')->nullable();
    });
    Schema::create('evenement_horaire', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('EH_ID');
        $t->date('EH_DATE_DEBUT');
        $t->date('EH_DATE_FIN');
    });
    Schema::create('evenement_facturation', function ($t): void {
        $t->bigInteger('E_ID')->primary();
        foreach (['devis_date', 'facture_date', 'relance_date', 'paiement_date'] as $c) {
            $t->date($c)->nullable();
        }
        foreach (['devis_montant', 'facture_montant'] as $c) {
            $t->float($c)->nullable();
        }
        foreach (['devis_comment', 'facture_comment', 'relance_comment', 'paiement_comment', 'facture_numero'] as $c) {
            $t->string($c)->nullable();
        }
        $t->integer('devis_accepte')->nullable();
        $t->integer('relance_num')->nullable();
    });
    Schema::create('section', function ($t): void {
        $t->integer('S_ID')->primary();
        $t->string('S_CODE');
    });
    Schema::create('evenement_participation', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('EH_ID');
        $t->integer('P_ID');
        $t->float('EP_TARIF')->nullable();
        $t->integer('EP_PAID')->default(0);
        $t->integer('EP_ABSENT')->default(0);
    });
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->string('P_NOM');
        $t->string('P_PRENOM');
    });

    DB::table('section')->insert([['S_ID' => 10, 'S_CODE' => 'D26'], ['S_ID' => 20, 'S_CODE' => 'D07']]);
    $events = [
        // code, type, section, label, start, end, parent, canceled, billing [devis, devis_mt, facture, facture_mt, paiement]
        [1, 'FOR', 10, 'PSC1 mairie', '2026-03-10', '2026-03-10', null, 0, ['2026-02-01', 500, '2026-03-15', 500, '2026-04-01']],
        [2, 'FOR', 10, 'PSE1 entreprise', '2026-05-10', '2026-05-11', null, 0, ['2026-04-01', 900, '2026-05-20', 900, null]],
        [3, 'SPO', 10, 'Trail', '2026-06-01', '2026-06-01', null, 0, ['2026-05-01', 300, null, null, null]],
        [4, 'SPO', 20, 'Course D07', '2026-06-01', '2026-06-01', null, 0, ['2026-05-01', 800, '2026-06-05', 800, null]],
        [5, 'FOR', 10, 'Annulée', '2026-07-01', '2026-07-01', null, 1, ['2026-06-01', 200, null, null, null]],
        [6, 'SPO', 10, 'Renfort trail', '2026-06-01', '2026-06-01', 3, 0, null],
    ];
    foreach ($events as [$code, $type, $sid, $label, $start, $end, $parent, $canceled, $bill]) {
        DB::table('evenement')->insert(['E_CODE' => $code, 'TE_CODE' => $type, 'S_ID' => $sid, 'E_LIBELLE' => $label, 'E_PARENT' => $parent, 'E_CANCELED' => $canceled]);
        DB::table('evenement_horaire')->insert(['E_CODE' => $code, 'EH_ID' => 1, 'EH_DATE_DEBUT' => $start, 'EH_DATE_FIN' => $end]);
        if ($bill) {
            DB::table('evenement_facturation')->insert(['E_ID' => $code, 'devis_date' => $bill[0], 'devis_montant' => $bill[1],
                'facture_date' => $bill[2], 'facture_montant' => $bill[3], 'paiement_date' => $bill[4], 'facture_numero' => $bill[2] ? '2026-000'.$code : null]);
        }
    }
    DB::table('pompier')->insert(['P_ID' => 9, 'P_NOM' => 'Martin', 'P_PRENOM' => 'Anne']);
    DB::table('evenement_participation')->insert(['E_CODE' => 2, 'EH_ID' => 1, 'P_ID' => 9, 'EP_TARIF' => 60, 'EP_PAID' => 1]);
});

afterEach(function () {
    foreach (['evenement', 'evenement_horaire', 'evenement_facturation', 'section', 'evenement_participation', 'pompier'] as $table) {
        Schema::dropIfExists($table);
    }
});

function billingReport(string $key, ?array $sections = null, ?string $type = null, bool $reinf = true): array
{
    return app(BillingReportService::class)->run($key, '2026-01-01', '2026-12-31', $sections, $type, $reinf);
}

test('the commercial follow-up lists the period activities with their stage, not cancelled ones', function () {
    $rows = collect(billingReport('suivi')['rows'])->keyBy('code');

    expect($rows->keys()->sort()->values()->all())->toBe([1, 2, 3, 4, 6])
        ->and($rows[1]['stage'])->toBe('P')
        ->and($rows[2]['stage'])->toBe('F')
        ->and($rows[3]['stage'])->toBe('Q')
        ->and($rows[6]['stage'])->toBeNull();
});

test('to invoice, unpaid invoices and paid invoices filter on the right dates', function () {
    expect(collect(billingReport('a_facturer')['rows'])->pluck('code')->all())->toBe([3])
        ->and(collect(billingReport('factures_non_payees', [10])['rows'])->pluck('code')->all())->toBe([2])
        ->and(billingReport('factures_non_payees', [10])['sums']['invoice_amount'])->toEqual(900)
        ->and(collect(billingReport('payees')['rows'])->pluck('code')->all())->toBe([1]);
});

test('turnover by type can leave out reinforcements', function () {
    expect(collect(billingReport('chiffre_affaires', type: 'SPO')['rows'])->pluck('code')->sort()->values()->all())->toBe([3, 4, 6])
        ->and(collect(billingReport('chiffre_affaires', type: 'SPO', reinf: false)['rows'])->pluck('code')->sort()->values()->all())->toBe([3, 4])
        ->and(billingReport('chiffre_affaires', type: 'SPO')['sums']['invoice_amount'])->toEqual(800);
});

test('collections add the participants who paid their price', function () {
    $result = billingReport('encaissements', type: 'FOR');

    expect(collect($result['rows'])->pluck('label')->all())->toBe(['PSC1 mairie', 'PSE1 entreprise – Anne MARTIN'])
        ->and($result['sums']['invoice_amount'])->toEqual(560);
});

test('cancelled activities are listed on their own', function () {
    expect(collect(billingReport('annulees')['rows'])->pluck('code')->all())->toBe([5]);
});
