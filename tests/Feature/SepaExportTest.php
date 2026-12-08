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

use App\Rules\Iban;
use App\Services\GeneralSettingService;
use App\Services\SepaExportService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * SEPA bank files for dues (#35): IBAN check, which dues rows are exported,
 * and the pain.008 / pain.001 structure. Tables are created per test on the
 * schemaless :memory: database and dropped afterwards.
 */

const SEPA_GOOD_IBAN = 'FR7630006000011234567890189';

beforeEach(function () {
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->string('P_NOM');
        $t->string('P_PRENOM');
        $t->integer('P_SECTION')->default(1);
    });
    Schema::create('personnel_cotisation', function ($t): void {
        $t->increments('PC_ID');
        $t->integer('P_ID');
        $t->integer('ANNEE');
        $t->string('PERIODE_CODE', 4);
        $t->date('PC_DATE');
        $t->float('MONTANT');
        $t->tinyInteger('TP_ID')->default(0);
        $t->tinyInteger('REMBOURSEMENT')->default(0);
        $t->string('IBAN', 34)->nullable();
        $t->string('BIC', 11)->nullable();
    });
    Schema::create('compte_bancaire', function ($t): void {
        $t->string('CB_TYPE', 1);
        $t->integer('CB_ID');
        $t->string('IBAN', 34)->nullable();
        $t->string('BIC', 11)->nullable();
        $t->dateTime('UPDATE_DATE')->nullable();
    });

    $settings = Mockery::mock(GeneralSettingService::class)->makePartial();
    $settings->shouldReceive('string')->andReturnUsing(fn (string $k) => [
        'sepa_creditor_name' => 'Amicale des Sapeurs-Pompiers',
        'sepa_creditor_id' => 'FR12 ZZZ 123456',
        'sepa_debit_label' => 'Cotisation',
        'sepa_mandate_prefix' => 'OB-',
    ][$k] ?? '');
    app()->instance(GeneralSettingService::class, $settings);
});

afterEach(function () {
    foreach (['pompier', 'personnel_cotisation', 'compte_bancaire'] as $table) {
        Schema::dropIfExists($table);
    }
});

function sepaXpath(string $xml): DOMXPath
{
    $doc = new DOMDocument;
    $doc->loadXML($xml);
    $xp = new DOMXPath($doc);
    $xp->registerNamespace('d', $doc->documentElement->namespaceURI);

    return $xp;
}

test('IBAN check accepts valid numbers with spaces and rejects a wrong check digit', function () {
    expect(Iban::isValid('fr76 3000 6000 0112 3456 7890 189'))->toBeTrue()
        ->and(Iban::isValid('FR7630006000011234567890188'))->toBeFalse()
        ->and(Iban::isValid('NOT AN IBAN'))->toBeFalse()
        ->and(Iban::normalize(' fr76 3000 '))->toBe('FR763000');
});

test('debits take the period\'s direct-debit dues and set aside members without a usable IBAN', function () {
    DB::table('pompier')->insert([
        ['P_ID' => 1, 'P_NOM' => 'Durand', 'P_PRENOM' => 'Léa'],
        ['P_ID' => 2, 'P_NOM' => 'Martin', 'P_PRENOM' => 'Paul'],
        ['P_ID' => 3, 'P_NOM' => 'Petit', 'P_PRENOM' => 'Zoé'],
    ]);
    DB::table('compte_bancaire')->insert([
        ['CB_TYPE' => 'P', 'CB_ID' => 1, 'IBAN' => SEPA_GOOD_IBAN, 'BIC' => 'BNPAFRPP', 'UPDATE_DATE' => '2025-01-15 10:00:00'],
        ['CB_TYPE' => 'P', 'CB_ID' => 3, 'IBAN' => 'FR7630006000011234567890188', 'BIC' => null, 'UPDATE_DATE' => null],
    ]);
    DB::table('personnel_cotisation')->insert([
        ['P_ID' => 1, 'ANNEE' => 2026, 'PERIODE_CODE' => 'A', 'PC_DATE' => '2026-01-10', 'MONTANT' => 30, 'TP_ID' => 1, 'REMBOURSEMENT' => 0],
        ['P_ID' => 2, 'ANNEE' => 2026, 'PERIODE_CODE' => 'A', 'PC_DATE' => '2026-01-10', 'MONTANT' => 30, 'TP_ID' => 1, 'REMBOURSEMENT' => 0],
        ['P_ID' => 3, 'ANNEE' => 2026, 'PERIODE_CODE' => 'A', 'PC_DATE' => '2026-01-10', 'MONTANT' => 30, 'TP_ID' => 1, 'REMBOURSEMENT' => 0],
        // Not debits of this period: cheque, other year, refund.
        ['P_ID' => 1, 'ANNEE' => 2026, 'PERIODE_CODE' => 'A', 'PC_DATE' => '2026-01-10', 'MONTANT' => 5, 'TP_ID' => 4, 'REMBOURSEMENT' => 0],
        ['P_ID' => 1, 'ANNEE' => 2025, 'PERIODE_CODE' => 'A', 'PC_DATE' => '2025-01-10', 'MONTANT' => 30, 'TP_ID' => 1, 'REMBOURSEMENT' => 0],
        ['P_ID' => 1, 'ANNEE' => 2026, 'PERIODE_CODE' => 'A', 'PC_DATE' => '2026-02-10', 'MONTANT' => 10, 'TP_ID' => 2, 'REMBOURSEMENT' => 1],
    ]);

    $sepa = app(SepaExportService::class);
    $debits = $sepa->operations('debit', 2026, 'A', fn ($q) => null);

    expect($debits['included']->pluck('name')->all())->toBe(['DURAND Léa'])
        ->and($debits['included'][0]['mandate_id'])->toBe('OB-1')
        ->and($debits['included'][0]['mandate_date'])->toBe('2025-01-15')
        ->and($debits['excluded']->pluck('reason', 'p_id')->all())->toBe([2 => 'no_iban', 3 => 'invalid_iban']);

    $transfers = $sepa->operations('transfer', 2026, 'A', fn ($q) => null);
    expect($transfers['included']->pluck('amount')->all())->toBe([10.0]);
});

test('pain.008 file carries the creditor, mandate and totals', function () {
    $ops = collect([
        ['name' => 'DURAND Léa', 'amount' => 30.0, 'iban' => SEPA_GOOD_IBAN, 'bic' => 'BNPAFRPP',
            'mandate_id' => 'OB-1', 'mandate_date' => '2025-01-15', 'end_to_end' => 'COTIS-2026-A-1'],
        ['name' => 'PETIT Zoé', 'amount' => 12.5, 'iban' => SEPA_GOOD_IBAN, 'bic' => '',
            'mandate_id' => 'OB-3', 'mandate_date' => '2025-03-01', 'end_to_end' => 'COTIS-2026-A-3'],
    ]);

    $xml = app(SepaExportService::class)->debitXml($ops, ['IBAN' => SEPA_GOOD_IBAN, 'BIC' => 'AGRIFRPP'], '2026-11-05', 'Cotisation 2026 A');
    $xp = sepaXpath($xml);

    expect($xp->document->documentElement->namespaceURI)->toBe('urn:iso:std:iso:20022:tech:xsd:pain.008.001.02')
        ->and($xp->evaluate('string(//d:GrpHdr/d:NbOfTxs)'))->toBe('2')
        ->and($xp->evaluate('string(//d:GrpHdr/d:CtrlSum)'))->toBe('42.50')
        ->and($xp->evaluate('string(//d:CdtrSchmeId//d:Othr/d:Id)'))->toBe('FR12ZZZ123456')
        ->and($xp->evaluate('string(//d:ReqdColltnDt)'))->toBe('2026-11-05')
        ->and($xp->evaluate('string(//d:DrctDbtTxInf[1]//d:MndtId)'))->toBe('OB-1')
        // Accents are folded to the SEPA character set; a missing BIC becomes NOTPROVIDED.
        ->and($xp->evaluate('string(//d:DrctDbtTxInf[2]/d:Dbtr/d:Nm)'))->toBe('PETIT Zoe')
        ->and($xp->evaluate('string(//d:DrctDbtTxInf[2]/d:DbtrAgt//d:Othr/d:Id)'))->toBe('NOTPROVIDED');
});

test('pain.001 file debits the section account and credits each member', function () {
    $ops = collect([
        ['name' => 'DURAND Léa', 'amount' => 10.0, 'iban' => SEPA_GOOD_IBAN, 'bic' => '',
            'mandate_id' => 'OB-1', 'mandate_date' => '2025-01-15', 'end_to_end' => 'COTIS-2026-A-6'],
    ]);

    $xp = sepaXpath(app(SepaExportService::class)->transferXml($ops, ['IBAN' => SEPA_GOOD_IBAN, 'BIC' => null], '2026-11-05', 'Remboursement'));

    expect($xp->document->documentElement->namespaceURI)->toBe('urn:iso:std:iso:20022:tech:xsd:pain.001.001.03')
        ->and($xp->evaluate('string(//d:PmtInf/d:DbtrAcct//d:IBAN)'))->toBe(SEPA_GOOD_IBAN)
        ->and($xp->evaluate('string(//d:CdtTrfTxInf/d:Amt/d:InstdAmt)'))->toBe('10.00')
        ->and($xp->evaluate('count(//d:CdtTrfTxInf/d:CdtrAgt)'))->toBe(0.0);
});
