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

use App\Services\MemberLetterService;
use App\Services\OrganisationSetupService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Letter to a new member (#127, legacy pdf_courrier_nouvel_adherent.php).
 */

beforeEach(function () {
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->string('P_CODE')->nullable();
        $t->string('P_NOM');
        $t->string('P_PRENOM');
        $t->integer('P_CIVILITE')->default(1);
        $t->string('P_ADDRESS')->nullable();
        $t->string('P_ZIP_CODE')->nullable();
        $t->string('P_CITY')->nullable();
        $t->integer('P_SECTION');
        $t->string('P_PROFESSION')->nullable();
        $t->integer('TP_ID')->nullable();
        $t->date('P_DATE_ENGAGEMENT')->nullable();
    });
    Schema::create('type_civilite', fn ($t) => [$t->integer('TC_ID')->primary(), $t->string('TC_LIBELLE')]);
    Schema::create('type_paiement', fn ($t) => [$t->integer('TP_ID')->primary(), $t->string('TP_DESCRIPTION')]);
    Schema::create('personnel_cotisation', fn ($t) => [$t->increments('PC_ID'), $t->integer('P_ID'), $t->date('PC_DATE')->nullable(), $t->integer('REMBOURSEMENT')->default(0)]);
    Schema::create('section_cotisation', fn ($t) => [$t->integer('S_ID'), $t->string('TP_CODE'), $t->float('MONTANT')->nullable()]);
    Schema::create('section', function ($t): void {
        $t->integer('S_ID')->primary();
        $t->integer('S_PARENT')->default(0);
        $t->string('S_DESCRIPTION')->default('');
        $t->string('S_CITY')->nullable();
        $t->string('S_IMAGE_SIGNATURE')->nullable();
        foreach (['S_PDF_PAGE', 'S_PDF_MARGE_TOP', 'S_PDF_MARGE_LEFT', 'S_PDF_TEXTE_TOP', 'S_PDF_TEXTE_BOTTOM'] as $c) {
            $t->string($c)->nullable();
        }
    });
    Schema::create('ob_user_assignment', fn ($t) => [$t->integer('person_id'), $t->integer('section_id'), $t->integer('group_id')]);
    Schema::create('ob_group', fn ($t) => [$t->integer('id')->primary(), $t->string('name'), $t->string('kind'), $t->integer('ordering')->default(50)]);

    DB::table('section')->insert([['S_ID' => 1, 'S_PARENT' => 0, 'S_DESCRIPTION' => 'Fédération', 'S_CITY' => 'Lyon'], ['S_ID' => 10, 'S_PARENT' => 1, 'S_DESCRIPTION' => 'Antenne de Valence', 'S_CITY' => 'Valence']]);
    DB::table('section_cotisation')->insert(['S_ID' => 1, 'TP_CODE' => 'SPV', 'MONTANT' => 120]);
    DB::table('ob_group')->insert(['id' => 1020, 'name' => 'Présidente', 'kind' => 'role']);
    DB::table('ob_user_assignment')->insert(['person_id' => 1, 'section_id' => 10, 'group_id' => 1020]);
    DB::table('type_civilite')->insert(['TC_ID' => 2, 'TC_LIBELLE' => 'Mme']);
    DB::table('type_paiement')->insert(['TP_ID' => 1, 'TP_DESCRIPTION' => 'Prélèvement']);
    DB::table('pompier')->insert([
        ['P_ID' => 1, 'P_CODE' => 'slambert', 'P_NOM' => 'Lambert', 'P_PRENOM' => 'Sophie', 'P_CIVILITE' => 2, 'P_ADDRESS' => '3 rue Haute', 'P_ZIP_CODE' => '26000', 'P_CITY' => 'Valence',
            'P_SECTION' => 10, 'P_PROFESSION' => 'SPV', 'TP_ID' => 1, 'P_DATE_ENGAGEMENT' => '2026-10-01'],
        ['P_ID' => 2, 'P_CODE' => 'tgirard', 'P_NOM' => 'Girard', 'P_PRENOM' => 'Thomas', 'P_CIVILITE' => 1, 'P_ADDRESS' => null, 'P_ZIP_CODE' => null, 'P_CITY' => null,
            'P_SECTION' => 10, 'P_PROFESSION' => 'SPV', 'TP_ID' => null, 'P_DATE_ENGAGEMENT' => null],
    ]);

    $setup = Mockery::mock(OrganisationSetupService::class);
    $setup->shouldReceive('identity')->andReturn(['organisation_name' => 'Brigade régionale']);
    app()->instance(OrganisationSetupService::class, $setup);
});

afterEach(function () {
    foreach (['pompier', 'type_civilite', 'type_paiement', 'personnel_cotisation', 'section_cotisation', 'section', 'ob_user_assignment', 'ob_group', 'ob_document_model'] as $table) {
        Schema::dropIfExists($table);
    }
});

test('the letter fills the template with the member, the dues of the parent section and the signatory', function () {
    $pdf = app(MemberLetterService::class)->pdf(1);
    $data = ['html' => app(MemberLetterService::class)->body(1)];

    expect($pdf['filename'])->toBe('courrier-nouvel-adherent-1.pdf')
        ->and($pdf['bytes'])->toStartWith('%PDF')
        ->and($data['html'])->toContain('Mme Sophie LAMBERT<br>3 rue Haute<br>26000 Valence')
        ->and($data['html'])->toContain('bienvenue au sein de Brigade régionale')
        ->and($data['html'])->toContain('Votre adhésion prend effet le 01/10/2026.')
        ->and($data['html'])->toContain('Votre identifiant : slambert')
        ->and($data['html'])->toContain('Montant mensuel : 10,00 €') // 120 € a year at the parent section
        ->and($data['html'])->toContain('Sophie LAMBERT<br>Présidente')
        ->and($data['html'])->toContain('##signature##');
});

test('without direct debit the SEPA paragraph is left out, and the first payment dates the membership', function () {
    DB::table('personnel_cotisation')->insert([['P_ID' => 2, 'PC_DATE' => '2026-05-12'], ['P_ID' => 2, 'PC_DATE' => '2026-03-02']]);
    $service = app(MemberLetterService::class);

    expect($service->body(2))->not->toContain('prélèvement SEPA')
        ->and($service->tags(2)['membre.date_adhesion'])->toBe('02/03/2026')
        ->and($service->pdf(99))->toBeNull();
});

test('an edited template is used as saved', function () {
    // The root section's model of the unified editor (#118).
    DB::table('ob_document_model')->insert([
        'type' => MemberLetterService::TEMPLATE, 'section_id' => 0, 'name' => 'Courrier', 'page' => '{}', 'items' => '[]', 'letterhead' => true,
        'body_html' => '<p>Bonjour ##membre.prenom##, cotisation ##cotisation.montant## €.</p>', 'created_at' => now(), 'updated_at' => now(),
    ]);

    expect(app(MemberLetterService::class)->body(1))->toBe('<p>Bonjour Sophie, cotisation 120,00 €.</p>');
});
