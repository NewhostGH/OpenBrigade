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

use App\Http\Controllers\EventConventionController;
use App\Models\User;
use App\Services\ConventionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Mockery\MockInterface;

/*
 * Editable conventions (#14, legacy pdf_document.php modes 6 and 26).
 */

beforeEach(function () {
    Schema::create('evenement', function ($t): void {
        $t->integer('E_CODE')->primary();
        $t->string('TE_CODE');
        $t->integer('S_ID');
        $t->integer('E_PARENT')->default(0);
        $t->integer('C_ID')->default(0);
        $t->integer('E_CHEF')->nullable();
        $t->string('E_LIBELLE');
        $t->string('E_LIEU')->default('');
        $t->string('E_ADDRESS')->nullable();
        $t->string('E_TEL')->nullable();
        $t->integer('E_NB')->default(0);
        $t->float('E_TARIF')->nullable();
        $t->integer('PS_ID')->nullable();
        $t->string('TF_CODE')->nullable();
        foreach (['E_CONVENTION', 'E_CUSTOM_HORAIRE', 'E_REPRESENTANT_LEGAL', 'E_MOYENS_INSTALLATION', 'E_CLAUSES_PARTICULIERES', 'E_CLAUSES_PARTICULIERES2', 'E_CONTACT_LOCAL', 'E_CONTACT_TEL'] as $c) {
            $t->string($c)->nullable();
        }
        foreach (['E_NB_VPSP', 'E_NB_AUTRES_VEHICULES', 'E_REPAS', 'E_TRANSPORT'] as $c) {
            $t->integer($c)->default(0);
        }
    });
    Schema::create('type_evenement', fn ($t) => [$t->string('TE_CODE'), $t->string('TE_LIBELLE'), $t->integer('CONVENTION')->default(0)]);
    Schema::create('section', function ($t): void {
        $t->integer('S_ID')->primary();
        $t->integer('S_PARENT')->default(0);
        foreach (['S_CODE', 'S_DESCRIPTION', 'S_ADDRESS', 'S_ADDRESS_COMPLEMENT', 'S_ZIP_CODE', 'S_CITY', 'S_PHONE', 'S_EMAIL', 'S_EMAIL2', 'S_IMAGE_SIGNATURE', 'S_PDF_PAGE'] as $c) {
            $t->string($c)->nullable();
        }
    });
    Schema::create('company', function ($t): void {
        $t->integer('C_ID')->primary();
        foreach (['C_NAME', 'C_ADDRESS', 'C_ZIP_CODE', 'C_CITY', 'C_PHONE', 'C_EMAIL', 'C_CONTACT_NAME'] as $c) {
            $t->string($c)->nullable();
        }
    });
    Schema::create('evenement_horaire', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('EH_ID');
        $t->date('EH_DATE_DEBUT');
        $t->date('EH_DATE_FIN')->nullable();
        $t->string('EH_DEBUT')->nullable();
        $t->string('EH_FIN')->nullable();
        $t->float('EH_DUREE')->nullable();
    });
    Schema::create('pompier', fn ($t) => [$t->integer('P_ID'), $t->string('P_NOM'), $t->string('P_PRENOM'), $t->string('P_PHONE')->nullable()]);
    Schema::create('evenement_participation', fn ($t) => [$t->integer('E_CODE'), $t->integer('P_ID'), $t->integer('TP_ID')->nullable(), $t->integer('EP_ABSENT')->default(0)]);
    Schema::create('type_participation', fn ($t) => [$t->integer('TP_ID'), $t->integer('INSTRUCTOR')->default(0)]);
    Schema::create('poste', fn ($t) => [$t->integer('PS_ID'), $t->string('TYPE'), $t->string('DESCRIPTION')]);
    Schema::create('type_formation', fn ($t) => [$t->string('TF_CODE'), $t->string('TF_LIBELLE')]);
    Schema::create('evenement_facturation', fn ($t) => [$t->integer('E_ID'), $t->float('devis_montant')->nullable()]);
    Schema::create('evenement_vehicule', fn ($t) => [$t->integer('E_CODE'), $t->integer('V_ID')]);
    Schema::create('vehicule', fn ($t) => [$t->integer('V_ID'), $t->string('TV_CODE')]);
    Schema::create('type_vehicule', fn ($t) => [$t->string('TV_CODE'), $t->string('TV_USAGE')]);
    Schema::create('evenement_chef', fn ($t) => [$t->integer('E_CODE'), $t->integer('E_CHEF')]);
    Schema::create('ob_group', fn ($t) => [$t->integer('id'), $t->string('name'), $t->string('kind'), $t->integer('ordering')->default(0)]);
    Schema::create('ob_user_assignment', fn ($t) => [$t->integer('person_id'), $t->integer('section_id'), $t->integer('group_id')]);
    (require database_path('migrations/6.0.0/2026_11_01_000500_create_event_convention.php'))->up();

    DB::table('type_evenement')->insert([
        ['TE_CODE' => 'SPO', 'TE_LIBELLE' => 'Sport', 'CONVENTION' => 1],
        ['TE_CODE' => 'FOR', 'TE_LIBELLE' => 'Formation', 'CONVENTION' => 1],
        ['TE_CODE' => 'REU', 'TE_LIBELLE' => 'Réunion', 'CONVENTION' => 0],
    ]);
    DB::table('section')->insert(['S_ID' => 920, 'S_CODE' => 'D07', 'S_DESCRIPTION' => 'Délégation de l\'Ardèche', 'S_CITY' => 'Privas', 'S_EMAIL' => 'ardeche@brigade.test']);
    DB::table('company')->insert(['C_ID' => 9002, 'C_NAME' => 'Trail des Monts', 'C_CITY' => 'Privas', 'C_CONTACT_NAME' => 'M. Faure']);
    DB::table('pompier')->insert([
        ['P_ID' => 1, 'P_NOM' => 'Roux', 'P_PRENOM' => 'Claire', 'P_PHONE' => '06 11'],
        ['P_ID' => 2, 'P_NOM' => 'Blanc', 'P_PRENOM' => 'Léo', 'P_PHONE' => null],
        ['P_ID' => 3, 'P_NOM' => 'Noir', 'P_PRENOM' => 'Ana', 'P_PHONE' => null],
    ]);
    DB::table('ob_group')->insert(['id' => 50, 'name' => 'Chef de section', 'kind' => 'role', 'ordering' => 1]);
    DB::table('ob_user_assignment')->insert(['person_id' => 1, 'section_id' => 920, 'group_id' => 50]);
    DB::table('evenement')->insert([
        ['E_CODE' => 12, 'TE_CODE' => 'SPO', 'S_ID' => 920, 'C_ID' => 9002, 'E_CHEF' => 1, 'E_LIBELLE' => 'Trail', 'E_LIEU' => 'Col', 'E_NB' => 10,
            'E_TARIF' => null, 'E_CONVENTION' => 'DPS-14', 'E_TRANSPORT' => 0, 'E_REPAS' => 1, 'E_REPRESENTANT_LEGAL' => null, 'TF_CODE' => null],
        ['E_CODE' => 11, 'TE_CODE' => 'FOR', 'S_ID' => 920, 'C_ID' => 9002, 'E_CHEF' => 1, 'E_LIBELLE' => 'PSC1', 'E_LIEU' => 'Salle', 'E_NB' => 10,
            'E_TARIF' => 60, 'E_CONVENTION' => null, 'E_TRANSPORT' => 0, 'E_REPAS' => 0, 'E_REPRESENTANT_LEGAL' => 'Mme Arnaud', 'TF_CODE' => null],
    ]);
    DB::table('evenement_horaire')->insert(['E_CODE' => 11, 'EH_ID' => 1, 'EH_DATE_DEBUT' => '2026-11-14', 'EH_DEBUT' => '09:00', 'EH_FIN' => '17:00', 'EH_DUREE' => 7]);
    DB::table('type_participation')->insert(['TP_ID' => 5, 'INSTRUCTOR' => 1]);
    DB::table('evenement_participation')->insert([
        ['E_CODE' => 11, 'P_ID' => 2, 'TP_ID' => null, 'EP_ABSENT' => 0],
        ['E_CODE' => 11, 'P_ID' => 3, 'TP_ID' => null, 'EP_ABSENT' => 0],
        ['E_CODE' => 11, 'P_ID' => 1, 'TP_ID' => 5, 'EP_ABSENT' => 0],
    ]);
});

afterEach(function () {
    (require database_path('migrations/6.0.0/2026_11_18_000200_create_ob_document_model.php'))->down();
    foreach (['evenement', 'type_evenement', 'section', 'company', 'evenement_horaire', 'pompier', 'evenement_participation', 'type_participation', 'poste',
        'type_formation', 'evenement_facturation', 'evenement_vehicule', 'vehicule', 'type_vehicule', 'evenement_chef', 'ob_group', 'ob_user_assignment', 'ob_event_convention'] as $table) {
        Schema::dropIfExists($table);
    }
});

function conventionEvent(int $code): stdClass
{
    return DB::table('evenement')->where('E_CODE', $code)->first();
}

function conventionUser(int $pid, bool $canEdit): User
{
    /** @var User&MockInterface $user */
    $user = Mockery::mock(User::class)->makePartial();
    $user->forceFill(['P_ID' => $pid]);
    $user->shouldReceive('hasPermissionInSection')->andReturnUsing(fn (int $fid) => $canEdit && $fid === 15);

    return $user;
}

test('each event type picks its own convention model', function () {
    $service = app(ConventionService::class);

    expect($service->templateKey(conventionEvent(12)))->toBe('convention_dps')
        ->and($service->templateKey(conventionEvent(11)))->toBe('convention_formation')
        ->and($service->applies(conventionEvent(12)))->toBeTrue();

    DB::table('evenement')->where('E_CODE', 12)->update(['TE_CODE' => 'REU']);
    expect($service->applies(conventionEvent(12)))->toBeFalse();
});

test('the DPS convention is filled with the client, the section, the flags and the convention fields', function () {
    $html = app(ConventionService::class)->fill(conventionEvent(12));

    expect($html)->toContain('Trail des Monts')
        ->toContain('convention n° DPS-14')
        ->toContain('Délégation de l&apos;Ardèche')
        ->toContain('Représentée par : Claire ROUX')
        ->toContain('Représenté par : M. Faure')
        ->toContain('fournir des repas')                 // E_REPAS = 1
        ->toContain('n\'assure pas le transport')         // E_TRANSPORT = 0
        ->toContain('##signature##');
    expect(str_contains($html, '##client.'))->toBeFalse();
});

test('the training convention lists trainees and trainers and totals the fee', function () {
    $html = app(ConventionService::class)->fill(conventionEvent(11));

    expect($html)->toContain('Nombre de participants : 2')
        ->toContain('Léo BLANC, Ana NOIR</li>')
        ->toContain('Intervenants prévus : Claire ROUX</li>')
        ->toContain('120,00 €')
        ->toContain('14/11/2026 09:00–17:00');
});

test('an adapted text is kept for the activity, still fills typed tags, and can go back to the template', function () {
    $service = app(ConventionService::class);
    $service->save(12, '<p>Texte adapté pour ##client.nom##</p><script>alert(1)</script>', conventionUser(1, true));

    expect($service->body(conventionEvent(12)))->toBe('<p>Texte adapté pour Trail des Monts</p>');

    $service->reset(12);
    expect($service->body(conventionEvent(12)))->toContain('Convention pour la mise en place');
});

test('only the activity responsable or permission 15 prepares the convention; the signed PDF needs a signature image', function () {
    expect(EventConventionController::allowed(conventionUser(1, false), conventionEvent(12)))->toBeTrue()   // chief
        ->and(EventConventionController::allowed(conventionUser(2, false), conventionEvent(12)))->toBeFalse()
        ->and(EventConventionController::allowed(conventionUser(2, true), conventionEvent(12)))->toBeTrue();

    $pdf = app(ConventionService::class)->pdf(conventionEvent(12), signed: true);
    expect(app(ConventionService::class)->signaturePath(920))->toBeNull()
        ->and($pdf['filename'])->toBe('convention-12-signee.pdf')
        ->and($pdf['bytes'])->toStartWith('%PDF')
        ->and(app(ConventionService::class)->body(conventionEvent(12)))->toContain('Trail des Monts');
});
