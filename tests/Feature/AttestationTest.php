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

use App\Http\Controllers\AttestationController;
use App\Models\User;
use App\Services\AttestationService;
use App\Services\OrganisationSetupService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;

/*
 * Attestations (legacy pdf_attestation_formation.php and
 * pdf_attestation_fiscale.php).
 */

beforeEach(function () {
    Schema::create('evenement', function ($t): void {
        $t->integer('E_CODE')->primary();
        $t->string('TE_CODE');
        $t->integer('S_ID');
        $t->string('E_LIBELLE');
        $t->string('E_LIEU')->default('');
        $t->integer('PS_ID')->nullable();
        $t->string('TF_CODE')->nullable();
    });
    Schema::create('evenement_horaire', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('EH_ID');
        $t->date('EH_DATE_DEBUT');
        $t->date('EH_DATE_FIN');
    });
    Schema::create('evenement_participation', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('EH_ID');
        $t->integer('P_ID');
        $t->integer('TP_ID')->default(0);
        $t->integer('EP_ABSENT')->default(0);
    });
    Schema::create('type_participation', function ($t): void {
        $t->integer('TP_ID')->primary();
        $t->integer('INSTRUCTOR')->default(0);
    });
    Schema::create('type_formation', function ($t): void {
        $t->string('TF_CODE')->primary();
        $t->string('TF_LIBELLE');
    });
    Schema::create('type_civilite', function ($t): void {
        $t->integer('TC_ID')->primary();
        $t->string('TC_LIBELLE');
    });
    Schema::create('poste', function ($t): void {
        $t->integer('PS_ID')->primary();
        $t->string('TYPE');
        $t->string('DESCRIPTION');
    });
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->string('P_NOM');
        $t->string('P_PRENOM');
        $t->string('P_SEXE')->default('M');
        $t->integer('P_CIVILITE')->default(1);
        $t->date('P_BIRTHDATE')->nullable();
        $t->string('P_BIRTHPLACE')->nullable();
        $t->string('P_ADDRESS')->nullable();
        $t->string('P_ZIP_CODE')->nullable();
        $t->string('P_CITY')->nullable();
        $t->integer('P_SECTION');
        $t->integer('P_OLD_MEMBER')->default(0);
        $t->date('P_DATE_ENGAGEMENT')->nullable();
        $t->date('P_FIN')->nullable();
    });
    Schema::create('personnel_formation', function ($t): void {
        $t->increments('PF_ID');
        $t->integer('P_ID');
        $t->integer('PS_ID');
        $t->string('TF_CODE');
        $t->string('PF_DIPLOME')->nullable();
        $t->integer('PF_ADMIS')->default(1);
        $t->date('PF_DATE')->nullable();
        $t->string('PF_LIEU')->nullable();
        $t->integer('E_CODE')->nullable();
    });
    Schema::create('personnel_cotisation', function ($t): void {
        $t->increments('PC_ID');
        $t->integer('P_ID');
        $t->integer('ANNEE');
        $t->float('MONTANT');
        $t->integer('REMBOURSEMENT')->default(0);
        $t->string('PERIODE_CODE')->nullable();
        $t->date('PC_DATE')->nullable();
        $t->integer('TP_ID')->nullable();
        $t->string('NUM_CHEQUE')->nullable();
        $t->string('COMMENTAIRE')->nullable();
    });
    Schema::create('periode', function ($t): void {
        $t->string('P_CODE')->primary();
        $t->string('P_DESCRIPTION');
    });
    Schema::create('type_paiement', function ($t): void {
        $t->integer('TP_ID')->primary();
        $t->string('TP_DESCRIPTION');
    });
    Schema::create('rejet', function ($t): void {
        $t->integer('P_ID');
        $t->integer('ANNEE');
        $t->string('PERIODE_CODE')->default('JAN');
        $t->float('MONTANT_REJET');
        $t->integer('REGULARISE')->default(0);
        $t->integer('REGUL_ID')->nullable();
        $t->date('DATE_REGUL')->nullable();
    });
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
    Schema::create('ob_user_assignment', function ($t): void {
        $t->integer('person_id');
        $t->integer('section_id');
        $t->integer('group_id');
    });
    Schema::create('ob_group', function ($t): void {
        $t->integer('id')->primary();
        $t->string('name');
        $t->string('kind');
        $t->integer('ordering')->default(50);
    });

    DB::table('section')->insert(['S_ID' => 10, 'S_DESCRIPTION' => 'Antenne de Valence', 'S_CITY' => 'Valence']);
    DB::table('ob_group')->insert(['id' => 1020, 'name' => 'Chef de section', 'kind' => 'role']);
    DB::table('ob_user_assignment')->insert(['person_id' => 1, 'section_id' => 10, 'group_id' => 1020]);
    DB::table('type_civilite')->insert(['TC_ID' => 2, 'TC_LIBELLE' => 'Mme']);
    DB::table('type_participation')->insert(['TP_ID' => 2, 'INSTRUCTOR' => 1]);
    DB::table('poste')->insert(['PS_ID' => 102, 'TYPE' => 'PSE1', 'DESCRIPTION' => 'Premiers secours en équipe 1']);
    DB::table('pompier')->insert([
        ['P_ID' => 1, 'P_NOM' => 'Lambert', 'P_PRENOM' => 'Sophie', 'P_SEXE' => 'F', 'P_CIVILITE' => 2, 'P_BIRTHDATE' => null, 'P_SECTION' => 10, 'P_OLD_MEMBER' => 0],
        ['P_ID' => 2, 'P_NOM' => 'Girard', 'P_PRENOM' => 'Thomas', 'P_SEXE' => 'M', 'P_CIVILITE' => 1, 'P_BIRTHDATE' => '2000-05-04', 'P_SECTION' => 10, 'P_OLD_MEMBER' => 0],
        ['P_ID' => 3, 'P_NOM' => 'Absent', 'P_PRENOM' => 'Paul', 'P_SEXE' => 'M', 'P_CIVILITE' => 1, 'P_BIRTHDATE' => null, 'P_SECTION' => 10, 'P_OLD_MEMBER' => 0],
    ]);
    DB::table('evenement')->insert(['E_CODE' => 50, 'TE_CODE' => 'FOR', 'S_ID' => 10, 'E_LIBELLE' => 'Recyclage', 'E_LIEU' => 'Valence', 'PS_ID' => 102, 'TF_CODE' => 'I']);
    DB::table('evenement_horaire')->insert([['E_CODE' => 50, 'EH_ID' => 1, 'EH_DATE_DEBUT' => '2026-11-09', 'EH_DATE_FIN' => '2026-11-09'], ['E_CODE' => 50, 'EH_ID' => 2, 'EH_DATE_DEBUT' => '2026-11-10', 'EH_DATE_FIN' => '2026-11-10']]);
    DB::table('evenement_participation')->insert([
        ['E_CODE' => 50, 'EH_ID' => 1, 'P_ID' => 1, 'TP_ID' => 2, 'EP_ABSENT' => 0], // trainer
        ['E_CODE' => 50, 'EH_ID' => 1, 'P_ID' => 2, 'TP_ID' => 0, 'EP_ABSENT' => 0],
        ['E_CODE' => 50, 'EH_ID' => 2, 'P_ID' => 2, 'TP_ID' => 0, 'EP_ABSENT' => 0],
        ['E_CODE' => 50, 'EH_ID' => 1, 'P_ID' => 3, 'TP_ID' => 0, 'EP_ABSENT' => 1],
    ]);
    DB::table('personnel_formation')->insert(['P_ID' => 2, 'PS_ID' => 102, 'TF_CODE' => 'I', 'PF_DIPLOME' => 'D-2026-7', 'PF_ADMIS' => 1, 'PF_DATE' => '2026-11-10', 'E_CODE' => 50]);

    $setup = Mockery::mock(OrganisationSetupService::class);
    $setup->shouldReceive('identity')->andReturn(['organisation_name' => 'Brigade régionale']);
    app()->instance(OrganisationSetupService::class, $setup);
});

afterEach(function () {
    foreach (['evenement', 'evenement_horaire', 'evenement_participation', 'type_participation', 'type_formation', 'type_civilite', 'poste',
        'pompier', 'personnel_formation', 'personnel_cotisation', 'periode', 'type_paiement', 'rejet', 'section', 'ob_user_assignment', 'ob_group'] as $table) {
        Schema::dropIfExists($table);
    }
});

test('a training activity gives one page per present trainee, with result and diploma', function () {
    $data = app(AttestationService::class)->forEvent(50);

    expect($data['pages'])->toHaveCount(1) // trainer and absentee left out
        ->and($data['pages'][0]['person'])->toBe('GIRARD Thomas')
        ->and($data['pages'][0]['personDetail'])->toBe('né(e) le 04/05/2000')
        ->and($data['pages'][0]['paragraphs'][0])->toBe('a suivi avec succès la formation « Premiers secours en équipe 1 » du 09/11/2026 au 10/11/2026 à Valence et a obtenu le diplôme n° D-2026-7.')
        ->and($data['pages'][0]['intro'])->toContain('Sophie LAMBERT, Chef de section – Antenne de Valence')
        ->and($data['pages'][0]['placeDate'])->toStartWith('Fait à Valence, le');
});

test('continuing training uses its own title and wording', function () {
    DB::table('evenement')->update(['TF_CODE' => 'R']);
    $page = app(AttestationService::class)->forEvent(50, 2)['pages'][0];

    expect($page['title'])->toBe('ATTESTATION DE FORMATION CONTINUE 2026')
        ->and($page['paragraphs'][0])->toContain('formation continue « Premiers secours en équipe 1 »');
});

test('a profile training record without activity gets its own attestation', function () {
    $id = DB::table('personnel_formation')->insertGetId(['P_ID' => 3, 'PS_ID' => 102, 'TF_CODE' => 'I', 'PF_ADMIS' => 0, 'PF_DATE' => '2025-06-01', 'PF_LIEU' => 'Lyon']);

    $page = app(AttestationService::class)->forRecord($id)['pages'][0];
    expect($page['person'])->toBe('ABSENT Paul')
        ->and($page['paragraphs'][0])->toBe('a suivi la formation « Premiers secours en équipe 1 » le 01/06/2025 à Lyon.');
});

test('the fiscal attestation nets rejected dues and is blocked by unresolved rejections', function () {
    DB::table('personnel_cotisation')->insert([['P_ID' => 1, 'ANNEE' => 2025, 'MONTANT' => 60], ['P_ID' => 1, 'ANNEE' => 2025, 'MONTANT' => 60]]);
    $service = app(AttestationService::class);

    $page = $service->fiscal(1, 2025)['pages'][0];
    expect($page['person'])->toBe('Mme LAMBERT Sophie')
        ->and($page['paragraphs'][0])->toBe('a acquitté sa cotisation pour l\'année 2025, d\'un montant de 120,00 €.')
        ->and($page['placeDate'])->toBe('Fait à Valence, le 31/12/2025')
        ->and($service->fiscalBlocked(1, 2025))->toBeFalse();

    DB::table('rejet')->insert(['P_ID' => 1, 'ANNEE' => 2025, 'MONTANT_REJET' => 20, 'REGULARISE' => 0]);
    expect($service->duesPaid(1, 2025))->toEqual(100)
        ->and($service->fiscalBlocked(1, 2025))->toBeTrue();
});

test('the fiscal attestation is the member\'s own unless permission 59, and blocked without 159', function () {
    DB::table('personnel_cotisation')->insert(['P_ID' => 1, 'ANNEE' => 2025, 'MONTANT' => 60]);
    DB::table('rejet')->insert(['P_ID' => 1, 'ANNEE' => 2025, 'MONTANT_REJET' => 20, 'REGULARISE' => 0]);
    $call = function (int $viewer, array $perms) {
        /** @var User&MockInterface $user */
        $user = Mockery::mock(User::class)->makePartial();
        $user->forceFill(['P_ID' => $viewer]);
        $user->shouldReceive('hasPermissionInSection')->andReturnUsing(fn (int $fid) => in_array($fid, $perms, true));
        $request = Request::create('/personnel/1/attestations/fiscal', 'GET', ['year' => 2025]);
        $request->setUserResolver(fn () => $user);

        return app(AttestationController::class)->fiscal($request, 1);
    };

    expect($call(1, [])->getStatusCode())->toBe(302) // own, but blocked by the rejection: back with the reason
        ->and($call(1, [159])->getStatusCode())->toBe(200);
    expect(fn () => $call(2, []))->toThrow(HttpException::class);
});

test('the membership receipt tells since when, or from and to for a former member', function () {
    $service = app(AttestationService::class);
    DB::table('pompier')->where('P_ID', 2)->update(['P_DATE_ENGAGEMENT' => '2020-03-01', 'P_ADDRESS' => '3 rue Haute', 'P_ZIP_CODE' => '26000', 'P_CITY' => 'Valence']);

    $data = $service->membership(2);
    expect($data['pages'][0]['title'])->toBe('REÇU D\'ADHÉSION')
        ->and($data['pages'][0]['person'])->toBe('GIRARD Thomas')
        ->and($data['pages'][0]['personDetail'])->toBe('3 rue Haute 26000 Valence')
        ->and($data['pages'][0]['paragraphs'])->toBe(['est membre de notre association depuis le 01/03/2020.'])
        ->and($data['pages'][0]['intro'])->toContain('Sophie LAMBERT, Chef de section')
        ->and($data['filename'])->toBe('recu-adhesion-2');

    DB::table('pompier')->where('P_ID', 2)->update(['P_OLD_MEMBER' => 1, 'P_FIN' => '2025-12-31']);
    expect($service->membership(2)['pages'][0]['paragraphs'])->toBe(['a été membre de notre association du 01/03/2020 au 31/12/2025.'])
        ->and($service->membership(3)['pages'][0]['paragraphs'])->toBe(['est membre de notre association.'])
        ->and($service->membership(99)['pages'])->toBe([]);
});

test('the dues invoice shows the payment as a line, its amount in words and how it was paid', function () {
    DB::table('periode')->insert(['P_CODE' => 'A', 'P_DESCRIPTION' => 'Annuelle']);
    DB::table('type_paiement')->insert(['TP_ID' => 2, 'TP_DESCRIPTION' => 'Chèque']);
    $id = DB::table('personnel_cotisation')->insertGetId(['P_ID' => 1, 'ANNEE' => 2026, 'MONTANT' => 60.5, 'PERIODE_CODE' => 'A', 'PC_DATE' => '2026-02-03', 'TP_ID' => 2, 'NUM_CHEQUE' => '0042', 'COMMENTAIRE' => 'Réglé en réunion']);
    $refund = DB::table('personnel_cotisation')->insertGetId(['P_ID' => 1, 'ANNEE' => 2026, 'MONTANT' => 10, 'REMBOURSEMENT' => 1]);
    $service = app(AttestationService::class);

    $page = $service->duesInvoice(1, $id)['pages'][0];
    expect($page['title'])->toBe('FACTURE DE COTISATION')
        ->and($page['intro'])->toBe('Antenne de Valence, facture de cotisation établie pour :')
        ->and($page['lines'])->toBe([['Cotisation Annuelle 2026', '60,50 €']])
        ->and($page['paragraphs'][1])->toBe('Mode de paiement : Chèque 0042 le 03/02/2026.')
        ->and($page['paragraphs'][2])->toBe('Réglé en réunion')
        ->and($page['reference'])->toBe('Facture de cotisation 2026 / '.$id);
    if (class_exists(NumberFormatter::class)) {
        expect($page['paragraphs'][0])->toBe('Arrêtée à la somme de soixante euros et cinquante centimes.');
    }

    expect($service->duesInvoice(1, $refund)['pages'])->toBe([]) // a refund is not invoiced
        ->and($service->duesInvoice(2, $id)['pages'])->toBe([]); // someone else's payment
});

test('receipt and invoice are the member\'s own unless permission 59', function () {
    $id = DB::table('personnel_cotisation')->insertGetId(['P_ID' => 1, 'ANNEE' => 2026, 'MONTANT' => 60]);
    $as = function (int $viewer, array $perms) {
        /** @var User&MockInterface $user */
        $user = Mockery::mock(User::class)->makePartial();
        $user->forceFill(['P_ID' => $viewer]);
        $user->shouldReceive('hasPermissionInSection')->andReturnUsing(fn (int $fid) => in_array($fid, $perms, true));
        $request = Request::create('/personnel/1/attestations/membership');
        $request->setUserResolver(fn () => $user);

        return $request;
    };
    $controller = app(AttestationController::class);

    expect($controller->membership($as(1, []), 1)->getStatusCode())->toBe(200)
        ->and($controller->duesInvoice($as(2, [59]), 1, $id)->headers->get('Content-Type'))->toBe('application/pdf');
    expect(fn () => $controller->membership($as(2, []), 1))->toThrow(HttpException::class)
        ->and(fn () => $controller->duesInvoice($as(2, []), 1, $id))->toThrow(HttpException::class)
        ->and(fn () => $controller->duesInvoice($as(1, []), 1, 9999))->toThrow(HttpException::class);
});
