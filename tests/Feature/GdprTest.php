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
use App\Services\GeneralSettingService;
use App\Services\PersonalDataService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * #7 GDPR: personal data export, anonymisation of former members,
 * retention purge of former members and victim identities.
 */

beforeEach(function () {
    Schema::create('pompier', function ($t): void {
        $t->integer('P_ID')->primary();
        foreach (['P_CODE', 'P_NOM', 'P_PRENOM', 'P_MDP'] as $c) {
            $t->string($c);
        }
        foreach (['P_PRENOM2', 'P_NOM_NAISSANCE', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_confirmed_at', 'ID_API', 'P_BIRTHDATE',
            'P_BIRTHPLACE', 'P_BIRTH_DEP', 'P_EMAIL', 'P_PHONE', 'P_PHONE2', 'P_ABBREGE', 'P_ADDRESS', 'P_ZIP_CODE', 'P_CITY', 'P_RELATION_PRENOM',
            'P_RELATION_NOM', 'P_RELATION_PHONE', 'P_RELATION_MAIL', 'P_URGENCE_PERSON_ID', 'P_PHOTO', 'OBSERVATION', 'P_LICENCE', 'MOTIF_RADIATION', 'P_FIN'] as $c) {
            $t->string($c)->nullable();
        }
        $t->string('P_PROFESSION')->default('');
        $t->integer('P_SECTION')->default(30);
        $t->integer('P_OLD_MEMBER')->default(0);
        $t->integer('P_HIDE')->default(1);
    });
    Schema::create('section', fn ($t) => [$t->integer('S_ID')->primary(), $t->string('S_DESCRIPTION')]);
    Schema::create('personnel_contact', fn ($t) => [$t->integer('P_ID'), $t->string('CONTACT_VALUE')]);
    Schema::create('compte_bancaire', fn ($t) => [$t->string('CB_TYPE'), $t->integer('CB_ID'), $t->string('IBAN')]);
    Schema::create('document', function ($t): void {
        $t->increments('D_ID');
        foreach (['P_ID', 'V_ID', 'M_ID', 'E_CODE', 'VI_ID'] as $c) {
            $t->integer($c)->default(0);
        }
        $t->string('D_NAME');
    });
    Schema::create('qualification', fn ($b) => [$b->integer('P_ID'), $b->integer('PS_ID'), $b->string('Q_VAL')->nullable(), $b->date('Q_EXPIRATION')->nullable()]);
    Schema::create('evenement_participation', fn ($b) => [$b->integer('P_ID'), $b->integer('E_CODE'), $b->integer('EH_ID')->default(1), $b->integer('EP_ABSENT')->default(0)]);
    Schema::create('poste', fn ($t) => [$t->integer('PS_ID'), $t->string('TYPE'), $t->string('DESCRIPTION')]);
    Schema::create('evenement', fn ($t) => [$t->integer('E_CODE'), $t->string('E_LIBELLE'), $t->string('TE_CODE')]);
    Schema::create('evenement_horaire', fn ($t) => [$t->integer('E_CODE'), $t->integer('EH_ID'), $t->date('EH_DATE_DEBUT'), $t->string('EH_DEBUT')->nullable(), $t->string('EH_FIN')->nullable()]);
    Schema::create('evenement_log', fn ($t) => [$t->integer('EL_ID'), $t->integer('E_CODE')]);
    Schema::create('centre_accueil_victime', fn ($t) => [$t->integer('CAV_ID'), $t->integer('E_CODE')]);
    Schema::create('victime', function ($t): void {
        $t->increments('VI_ID');
        $t->integer('EL_ID')->default(0);
        $t->integer('CAV_ID')->default(0);
        foreach (['VI_NOM', 'VI_PRENOM', 'VI_ADDRESS', 'VI_BIRTHDATE', 'IDENTIFICATION', 'VI_COMMENTAIRE'] as $c) {
            $t->string($c)->nullable();
        }
    });

    DB::table('section')->insert(['S_ID' => 30, 'S_DESCRIPTION' => 'Drôme']);
    DB::table('pompier')->insert([
        ['P_ID' => 1, 'P_CODE' => 'lea', 'P_NOM' => 'Faure', 'P_PRENOM' => 'Léa', 'P_MDP' => 'secret', 'P_EMAIL' => 'lea@x.test', 'P_OLD_MEMBER' => 0, 'P_FIN' => null],
        ['P_ID' => 2, 'P_CODE' => 'old', 'P_NOM' => 'Roux', 'P_PRENOM' => 'Paul', 'P_MDP' => 'secret', 'P_EMAIL' => 'paul@x.test', 'P_OLD_MEMBER' => 1, 'P_FIN' => '2015-01-01'],
        ['P_ID' => 3, 'P_CODE' => 'recent', 'P_NOM' => 'Blanc', 'P_PRENOM' => 'Eve', 'P_MDP' => 'secret', 'P_EMAIL' => null, 'P_OLD_MEMBER' => 1, 'P_FIN' => now()->subYear()->toDateString()],
    ]);
    DB::table('personnel_contact')->insert(['P_ID' => 2, 'CONTACT_VALUE' => '@paul']);
    DB::table('compte_bancaire')->insert(['CB_TYPE' => 'P', 'CB_ID' => 2, 'IBAN' => 'FR76...']);
    DB::table('evenement_participation')->insert(['P_ID' => 2, 'E_CODE' => 9]);
    DB::table('evenement')->insert(['E_CODE' => 9, 'E_LIBELLE' => 'DPS 2014', 'TE_CODE' => 'DPS']);
    DB::table('evenement_horaire')->insert(['E_CODE' => 9, 'EH_ID' => 1, 'EH_DATE_DEBUT' => '2014-06-01']);
    DB::table('evenement_log')->insert(['EL_ID' => 4, 'E_CODE' => 9]);
    DB::table('victime')->insert(['EL_ID' => 4, 'VI_NOM' => 'd', 'IDENTIFICATION' => 'QR1']);

    $settings = Mockery::mock(GeneralSettingService::class);
    $settings->shouldReceive('int')->andReturnUsing(fn (string $n) => in_array($n, ['gdpr_member_retention_years', 'gdpr_victim_retention_years'], true) ? 5 : 0);
    app()->instance(GeneralSettingService::class, $settings);
});

afterEach(function () {
    foreach (['pompier', 'section', 'personnel_contact', 'compte_bancaire', 'document', 'qualification', 'evenement_participation', 'poste', 'evenement',
        'evenement_horaire', 'evenement_log', 'centre_accueil_victime', 'victime'] as $table) {
        Schema::dropIfExists($table);
    }
});

test('the export holds the profile without secrets, and the participations', function () {
    $data = app(PersonalDataService::class)->export(2);

    expect($data['profil']['P_NOM'])->toBe('Roux')
        ->and($data['profil'])->not->toHaveKey('P_MDP')
        ->and($data['section'])->toBe('Drôme')
        ->and($data['participations'][0]->E_LIBELLE)->toBe('DPS 2014')
        ->and($data['contacts'])->toHaveCount(1);
});

test('only former members are anonymised, by permission 2 in their section, keeping participations', function () {
    $service = app(PersonalDataService::class);
    $admin = Mockery::mock(User::class)->makePartial();
    $admin->forceFill(['P_ID' => 1]);
    $admin->shouldReceive('hasPermissionInSection')->andReturnUsing(fn (int $p, int $s) => $p === 2 && $s === 30);
    $member = fn (int $id) => DB::table('pompier')->where('P_ID', $id)->first();

    expect($service->canAnonymise($admin, $member(1)))->toBeFalse()
        ->and($service->canAnonymise($admin, $member(2)))->toBeTrue();

    $service->anonymise(2, $admin);
    $p = $member(2);
    expect([$p->P_NOM, $p->P_PRENOM, $p->P_CODE, $p->P_EMAIL])->toBe([PersonalDataService::ANONYMOUS, '2', 'anonyme2', null])
        ->and(DB::table('personnel_contact')->count())->toBe(0)
        ->and(DB::table('compte_bancaire')->count())->toBe(0)
        ->and(DB::table('evenement_participation')->where('P_ID', 2)->count())->toBe(1)
        ->and($service->canAnonymise($admin, $p))->toBeFalse();
});

test('the purge anonymises members and victims past their retention', function () {
    $result = app(PersonalDataService::class)->purge();

    expect($result)->toBe(['members' => 1, 'victims' => 1])
        ->and(DB::table('pompier')->where('P_ID', 3)->value('P_NOM'))->toBe('Blanc') // left a year ago
        ->and(DB::table('victime')->value('IDENTIFICATION'))->toBeNull()
        ->and(app(PersonalDataService::class)->purge())->toBe(['members' => 0, 'victims' => 0]);
});

test('GDPR pages need a login', function () {
    $this->get('/account/data')->assertRedirect('/login');
});
