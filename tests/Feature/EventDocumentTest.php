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

use App\Http\Controllers\EventDocumentController;
use App\Models\User;
use App\Services\EventDocumentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;
use Symfony\Component\HttpKernel\Exception\HttpException;

/*
 * Activity documents (legacy pdf_document.php modes 1 and 18).
 */

beforeEach(function () {
    Schema::create('evenement', function ($t): void {
        $t->integer('E_CODE')->primary();
        $t->string('TE_CODE');
        $t->integer('S_ID');
        $t->integer('E_PARENT')->nullable();
        $t->integer('E_CHEF')->nullable();
        $t->string('E_LIBELLE');
        $t->string('E_LIEU')->default('');
        $t->string('E_ADDRESS')->nullable();
        $t->string('E_COMMENT')->nullable();
        $t->string('E_CUSTOM_HORAIRE')->nullable();
    });
    Schema::create('evenement_horaire', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('EH_ID');
        $t->date('EH_DATE_DEBUT');
        $t->date('EH_DATE_FIN');
        $t->string('EH_DEBUT')->nullable();
        $t->string('EH_FIN')->nullable();
    });
    Schema::create('evenement_participation', fn ($t) => [$t->integer('E_CODE'), $t->integer('P_ID'), $t->integer('TP_ID')->default(0)]);
    Schema::create('personnel_formation', fn ($t) => [$t->integer('P_ID'), $t->integer('E_CODE'), $t->integer('PF_ADMIS')->default(1), $t->string('PF_DIPLOME')->nullable()]);
    Schema::create('evenement_consommable', fn ($t) => [$t->increments('EC_ID'), $t->integer('E_CODE'), $t->integer('C_ID')->default(0), $t->integer('TC_ID'), $t->integer('EC_NOMBRE')->default(0), $t->date('EC_DATE_CONSO')->nullable()]);
    Schema::create('type_consommable', fn ($t) => [$t->integer('TC_ID')->primary(), $t->string('TC_DESCRIPTION'), $t->string('TC_UNITE_MESURE')->nullable()]);
    Schema::create('consommable', fn ($t) => [$t->integer('C_ID')->primary(), $t->integer('S_ID')->nullable(), $t->string('C_DESCRIPTION')->nullable(), $t->integer('C_NOMBRE')->default(0)]);
    Schema::create('evenement_competences', fn ($t) => [$t->integer('E_CODE'), $t->integer('EH_ID'), $t->integer('PS_ID')->default(0), $t->integer('NB')->default(1)]);
    Schema::create('poste', fn ($t) => [$t->integer('PS_ID')->primary(), $t->string('TYPE')]);
    Schema::create('evenement_vehicule', fn ($t) => [$t->integer('E_CODE'), $t->integer('EH_ID')->default(1), $t->integer('V_ID')]);
    Schema::create('vehicule', fn ($t) => [$t->integer('V_ID')->primary(), $t->string('TV_CODE')]);
    Schema::create('evenement_chef', fn ($t) => [$t->integer('E_CODE'), $t->integer('E_CHEF')]);
    Schema::create('type_participation', fn ($t) => [$t->integer('TP_ID')->primary(), $t->integer('INSTRUCTOR')->default(0), $t->string('TP_LIBELLE')->nullable()]);
    Schema::create('type_evenement', fn ($t) => [$t->string('TE_CODE')->primary(), $t->string('TE_LIBELLE')]);
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        $t->string('P_NOM');
        $t->string('P_PRENOM');
        $t->date('P_BIRTHDATE')->nullable();
        $t->string('P_BIRTHPLACE')->nullable();
        $t->integer('P_SECTION')->default(10);
        $t->string('P_PHONE')->nullable();
        $t->string('P_ADDRESS')->nullable();
        $t->string('P_ZIP_CODE')->nullable();
        $t->string('P_CITY')->nullable();
    });
    Schema::create('section', function ($t): void {
        $t->integer('S_ID')->primary();
        $t->integer('S_PARENT')->default(0);
        $t->string('S_CODE')->default('');
        $t->string('S_DESCRIPTION')->default('');
        $t->string('S_CITY')->nullable();
        $t->string('S_IMAGE_SIGNATURE')->nullable();
        foreach (['S_PDF_PAGE', 'S_PDF_MARGE_TOP', 'S_PDF_MARGE_LEFT', 'S_PDF_TEXTE_TOP', 'S_PDF_TEXTE_BOTTOM'] as $c) {
            $t->string($c)->nullable();
        }
    });
    Schema::create('ob_user_assignment', fn ($t) => [$t->integer('person_id'), $t->integer('section_id'), $t->integer('group_id')]);
    Schema::create('ob_group', fn ($t) => [$t->integer('id')->primary(), $t->string('name'), $t->string('kind'), $t->integer('ordering')->default(50)]);

    DB::table('section')->insert(['S_ID' => 10, 'S_CODE' => 'VAL', 'S_DESCRIPTION' => 'Antenne de Valence', 'S_CITY' => 'Valence']);
    DB::table('ob_group')->insert(['id' => 1020, 'name' => 'Chef de section', 'kind' => 'role']);
    DB::table('ob_user_assignment')->insert(['person_id' => 1, 'section_id' => 10, 'group_id' => 1020]);
    DB::table('type_evenement')->insert(['TE_CODE' => 'FOR', 'TE_LIBELLE' => 'Formation']);
    DB::table('type_participation')->insert([['TP_ID' => 0, 'INSTRUCTOR' => 0, 'TP_LIBELLE' => null], ['TP_ID' => 2, 'INSTRUCTOR' => 1, 'TP_LIBELLE' => 'Formateur']]);
    DB::table('pompier')->insert([
        ['P_ID' => 1, 'P_NOM' => 'Lambert', 'P_PRENOM' => 'Sophie', 'P_BIRTHDATE' => null, 'P_BIRTHPLACE' => null, 'P_PHONE' => '06 11 22 33 44', 'P_ADDRESS' => null, 'P_ZIP_CODE' => null, 'P_CITY' => null],
        ['P_ID' => 2, 'P_NOM' => 'Girard', 'P_PRENOM' => 'Thomas', 'P_BIRTHDATE' => '2000-05-04', 'P_BIRTHPLACE' => 'Lyon', 'P_PHONE' => null, 'P_ADDRESS' => '3 rue Haute', 'P_ZIP_CODE' => '26000', 'P_CITY' => 'Valence'],
        ['P_ID' => 3, 'P_NOM' => 'Roux', 'P_PRENOM' => 'Ana', 'P_BIRTHDATE' => null, 'P_BIRTHPLACE' => null, 'P_PHONE' => null, 'P_ADDRESS' => null, 'P_ZIP_CODE' => null, 'P_CITY' => null],
    ]);
    DB::table('evenement')->insert(['E_CODE' => 50, 'TE_CODE' => 'FOR', 'S_ID' => 10, 'E_CHEF' => 1, 'E_LIBELLE' => 'PSE1 automne', 'E_LIEU' => 'Antenne', 'E_ADDRESS' => '1 quai du Rhône', 'E_COMMENT' => 'Tenue de sport.']);
    DB::table('evenement_horaire')->insert([
        ['E_CODE' => 50, 'EH_ID' => 1, 'EH_DATE_DEBUT' => '2026-11-14', 'EH_DATE_FIN' => '2026-11-14', 'EH_DEBUT' => '08:00:00', 'EH_FIN' => '17:00:00'],
        ['E_CODE' => 50, 'EH_ID' => 2, 'EH_DATE_DEBUT' => '2026-11-15', 'EH_DATE_FIN' => '2026-11-15', 'EH_DEBUT' => '08:00:00', 'EH_FIN' => '17:00:00'],
    ]);
    DB::table('evenement_participation')->insert([
        ['E_CODE' => 50, 'P_ID' => 1, 'TP_ID' => 2], // trainer
        ['E_CODE' => 50, 'P_ID' => 2, 'TP_ID' => 0],
        ['E_CODE' => 50, 'P_ID' => 3, 'TP_ID' => 0],
    ]);
});

afterEach(function () {
    foreach (['evenement', 'evenement_horaire', 'evenement_participation', 'evenement_chef', 'evenement_competences', 'poste', 'evenement_vehicule', 'vehicule', 'evenement_consommable', 'type_consommable', 'consommable', 'personnel_formation', 'type_participation', 'type_evenement', 'pompier', 'section', 'ob_user_assignment', 'ob_group'] as $table) {
        Schema::dropIfExists($table);
    }
});

function documentEvent(): stdClass
{
    return DB::table('evenement')->where('E_CODE', 50)->first();
}

test('the attendance sheet lists the trainees with a signature column per shift and blank lines', function () {
    $data = app(EventDocumentService::class)->document('attendance', documentEvent());
    $page = $data['pages'][0];

    expect($data['filename'])->toBe('fiche-presence-50')
        ->and($page['title'])->toBe('FICHE DE PRÉSENCE')
        ->and($page['subtitle'])->toBe('Formation : PSE1 automne')
        ->and($page['info'])->toBe([
            ['Dates :', '14/11/2026 08:00–17:00, 15/11/2026 08:00–17:00'],
            ['Lieu :', 'Antenne 1 quai du Rhône'],
            ['Responsable :', 'Sophie LAMBERT'],
            ['Formateurs :', 'Sophie LAMBERT'],
        ])
        ->and($page['table']['headers'])->toBe(['Nom Prénom', 'Né(e) le', '14/11', '15/11'])
        ->and($page['table']['rows'][0])->toBe(['GIRARD Thomas', '04/05/2000', '', ''])
        ->and($page['table']['rows'][1][0])->toBe('ROUX Ana')
        ->and($page['table']['rows'])->toHaveCount(12); // the trainer is left out, blank lines fill the sheet
});

test('call-ups are one page per person, or one person only', function () {
    $service = app(EventDocumentService::class);

    $all = $service->document('callup', documentEvent());
    expect($all['pages'])->toHaveCount(3);

    $one = $service->document('callup', documentEvent(), 2);
    expect($one['pages'])->toHaveCount(1)
        ->and($one['filename'])->toBe('convocation-50-2')
        ->and($one['pages'][0]['person'])->toBe('GIRARD Thomas')
        ->and($one['pages'][0]['personDetail'])->toBe('3 rue Haute 26000 Valence')
        ->and($one['pages'][0]['paragraphs'][0])->toBe('Vous êtes convoqué(e) à l\'activité « PSE1 automne », qui aura lieu 14/11/2026 08:00–17:00, 15/11/2026 08:00–17:00, à l\'adresse suivante : Antenne 1 quai du Rhône.')
        ->and($one['pages'][0]['paragraphs'][1])->toBe('Responsable de l\'activité : Sophie LAMBERT 06 11 22 33 44')
        ->and($one['pages'][0]['paragraphs'][2])->toBe('Tenue de sport.')
        ->and($one['pages'][0]['signatory'][0])->toBe('Sophie LAMBERT');

    expect(fn () => $service->document('unknown', documentEvent()))->toThrow(InvalidArgumentException::class);
});

test('a manager gets every document, a participant only their own call-up', function () {
    $as = function (int $viewer, array $perms = []) {
        /** @var User&MockInterface $user */
        $user = Mockery::mock(User::class)->makePartial();
        $user->forceFill(['P_ID' => $viewer]);
        $user->shouldReceive('hasPermissionInSection')->andReturnUsing(fn (int $fid) => in_array($fid, $perms, true));

        return $user;
    };
    $call = function (User $user, string $kind, array $query = []) {
        $request = Request::create('/operations/events/50/documents/'.$kind, 'GET', $query);
        $request->setUserResolver(fn () => $user);

        return app(EventDocumentController::class)->show($request, 50, $kind);
    };

    // The activity responsable, and permission 15 in the section.
    expect($call($as(1), 'attendance')->getStatusCode())->toBe(200)
        ->and($call($as(9, [15]), 'callup')->headers->get('Content-Disposition'))->toContain('convocation-50.pdf')
        ->and(array_column(EventDocumentController::menu($as(1), documentEvent()), 'kind'))->toBe(['attendance', 'callup', 'trainees', 'callup-group', 'mission-order', 'minutes', 'evaluation', 'consumables', 'request']);

    // A participant: own call-up whatever ?pid= says, no attendance sheet.
    $own = $call($as(2), 'callup', ['pid' => 3]);
    expect($own->headers->get('Content-Disposition'))->toContain('convocation-50-2.pdf')
        ->and(substr((string) $own->getContent(), 0, 5))->toBe('%PDF-')
        ->and(array_column(EventDocumentController::menu($as(2), documentEvent()), 'label'))->toBe(['Ma convocation (PDF)', 'Mon ordre de mission (PDF)']);
    expect(fn () => $call($as(2), 'attendance'))->toThrow(HttpException::class)
        ->and(fn () => $call($as(9), 'callup'))->toThrow(HttpException::class) // a stranger
        ->and(fn () => $call($as(1), 'nope'))->toThrow(HttpException::class)
        ->and(EventDocumentController::menu($as(9), documentEvent()))->toBe([]);
});

test('the trainee list has one line per trainee, no blank line, and is offered for trainings only', function () {
    $service = app(EventDocumentService::class);
    $page = $service->document('trainees', documentEvent())['pages'][0];

    expect($page['title'])->toBe('LISTE DES STAGIAIRES')
        ->and($page['table']['headers'])->toBe(['Nom Prénom', 'Né(e) le', 'Lieu de naissance', 'Section'])
        ->and($page['table']['rows'])->toBe([
            ['GIRARD Thomas', '04/05/2000', 'Lyon', 'VAL'],
            ['ROUX Ana', '', '', 'VAL'],
        ]);

    DB::table('evenement')->where('E_CODE', 50)->update(['TE_CODE' => 'DPS']);
    expect($service->kinds(documentEvent()))->toBe(['attendance', 'callup', 'callup-group', 'mission-order', 'consumables', 'request']);
});

test('the group call-up is one page with every person, their phone and function', function () {
    $data = app(EventDocumentService::class)->document('callup-group', documentEvent());
    $page = $data['pages'][0];

    expect($data['pages'])->toHaveCount(1)
        ->and($data['filename'])->toBe('convocation-collective-50')
        ->and($page['title'])->toBe('CONVOCATION COLLECTIVE')
        ->and($page['table']['headers'])->toBe(['Nom Prénom', 'Téléphone', 'Fonction'])
        ->and($page['table']['rows'])->toBe([
            ['GIRARD Thomas', '', ''],
            ['LAMBERT Sophie', '06 11 22 33 44', 'Formateur'],
            ['ROUX Ana', '', ''],
        ])
        ->and($page['signatory'][0])->toBe('Sophie LAMBERT');
});

test('the mission order is one page per person, and a participant may print their own', function () {
    $service = app(EventDocumentService::class);
    $all = $service->document('mission-order', documentEvent());
    $one = $service->document('mission-order', documentEvent(), 3);

    expect($all['pages'])->toHaveCount(3)
        ->and($one['pages'])->toHaveCount(1)
        ->and($one['filename'])->toBe('ordre-mission-50-3')
        ->and($one['pages'][0]['title'])->toBe('ORDRE DE MISSION')
        ->and($one['pages'][0]['person'])->toBe('ROUX Ana')
        ->and($one['pages'][0]['intro'])->toStartWith('Je soussigné(e), Sophie LAMBERT')
        ->and($one['pages'][0]['paragraphs'][0])->toContain('« PSE1 automne »')
        ->and($one['pages'][0]['signatory'][0])->toBe('Sophie LAMBERT');
});

test('the training minutes give each trainee a result, a diploma number and the counts', function () {
    DB::table('personnel_formation')->insert(['P_ID' => 2, 'E_CODE' => 50, 'PF_ADMIS' => 1, 'PF_DIPLOME' => 'D-77']);
    $page = app(EventDocumentService::class)->document('minutes', documentEvent())['pages'][0];

    expect($page['title'])->toBe('PROCÈS-VERBAL DE FORMATION')
        ->and($page['table']['rows'])->toBe([
            ['GIRARD Thomas', '04/05/2000', 'Admis', 'D-77'],
            ['ROUX Ana', '', '—', ''],
        ])
        ->and($page['paragraphs'][0])->toBe('2 stagiaires, 1 admis, 0 ajournés.')
        ->and($page['signatory'][0])->toBe('Sophie LAMBERT');

    DB::table('personnel_formation')->insert(['P_ID' => 3, 'E_CODE' => 50, 'PF_ADMIS' => 0, 'PF_DIPLOME' => null]);
    $page = app(EventDocumentService::class)->document('minutes', documentEvent())['pages'][0];
    expect($page['table']['rows'][1][2])->toBe('Ajourné')
        ->and($page['paragraphs'][0])->toBe('2 stagiaires, 1 admis, 1 ajournés.');
});

test('the evaluation form is a blank grid of criteria and four satisfaction levels', function () {
    $page = app(EventDocumentService::class)->document('evaluation', documentEvent())['pages'][0];

    expect($page['title'])->toBe('FICHE D\'ÉVALUATION DE LA FORMATION')
        ->and($page['table']['headers'])->toBe(['Critère', 'Très satisfait', 'Satisfait', 'Peu satisfait', 'Pas satisfait'])
        ->and($page['table']['rows'])->toHaveCount(8)
        ->and($page['table']['rows'][0])->toBe(['Pertinence des méthodes pédagogiques', '', '', '', ''])
        ->and($page['table']['rowHeight'])->toBe(22)
        ->and($page['paragraphs'])->toBe(['Points forts :', 'Points à améliorer :']);
});

test('the consumables document lists the lines of the activity with a total', function () {
    DB::table('type_consommable')->insert(['TC_ID' => 1, 'TC_DESCRIPTION' => 'compresses', 'TC_UNITE_MESURE' => 'un']);
    DB::table('evenement_consommable')->insert([
        ['E_CODE' => 50, 'C_ID' => 0, 'TC_ID' => 1, 'EC_NOMBRE' => 4, 'EC_DATE_CONSO' => '2026-11-14'],
        ['E_CODE' => 50, 'C_ID' => 0, 'TC_ID' => 1, 'EC_NOMBRE' => 2, 'EC_DATE_CONSO' => null],
    ]);
    $page = app(EventDocumentService::class)->document('consumables', documentEvent())['pages'][0];

    expect($page['title'])->toBe('CONSOMMABLES UTILISÉS')
        ->and($page['table']['headers'])->toBe(['Date', 'Consommable', 'Quantité'])
        ->and($page['table']['rows'])->toBe([
            ['14/11/2026', 'Compresses', '4'],
            ['', 'Compresses', '2'],
            ['Total', '', '6'],
        ]);
});

test('the request for means lists people per competence and vehicles per type', function () {
    DB::table('poste')->insert(['PS_ID' => 4, 'TYPE' => 'PSE1']);
    DB::table('evenement_competences')->insert([['E_CODE' => 50, 'EH_ID' => 1, 'PS_ID' => 0, 'NB' => 6], ['E_CODE' => 50, 'EH_ID' => 1, 'PS_ID' => 4, 'NB' => 2]]);
    DB::table('vehicule')->insert([['V_ID' => 1, 'TV_CODE' => 'VSAV'], ['V_ID' => 2, 'TV_CODE' => 'VSAV']]);
    DB::table('evenement_vehicule')->insert([['E_CODE' => 50, 'V_ID' => 1], ['E_CODE' => 50, 'V_ID' => 2]]);
    $page = app(EventDocumentService::class)->document('request', documentEvent())['pages'][0];

    expect($page['title'])->toBe('DEMANDE DE PERSONNELS ET DE MOYENS')
        ->and($page['table']['rows'])->toBe([['Personnes', '6'], ['PSE1', '2'], ['Véhicules VSAV', '2']])
        ->and($page['paragraphs'][1])->toBe('Tenue de sport.')
        ->and($page['signatory'][0])->toBe('Sophie LAMBERT');
});
