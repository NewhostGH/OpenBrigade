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
use App\Services\VictimService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * #56 victims: interventions with engaged teams, reception centres, victim
 * sheets (numbering, CNIL initials, transport sync), PSE assessment, growing
 * statistics.
 */

beforeEach(function () {
    Schema::create('type_evenement', function ($t): void {
        $t->string('TE_CODE')->primary();
        $t->string('TE_LIBELLE')->default('');
        $t->integer('TE_VICTIMES')->default(1);
        $t->integer('TE_MAIN_COURANTE')->default(1);
    });
    Schema::create('evenement', function ($t): void {
        $t->integer('E_CODE')->primary();
        $t->string('TE_CODE');
        $t->integer('S_ID');
        $t->integer('E_PARENT')->nullable();
        $t->integer('E_CHEF')->nullable();
        $t->integer('E_CANCELED')->default(0);
    });
    Schema::create('evenement_chef', fn ($t) => [$t->integer('E_CODE'), $t->integer('E_CHEF')]);
    Schema::create('evenement_participation', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('P_ID');
        $t->integer('TP_ID')->default(0);
        $t->integer('EP_ABSENT')->default(0);
    });
    Schema::create('type_participation', fn ($t) => [$t->integer('TP_ID')->primary(), $t->string('TP_LIBELLE')]);
    Schema::create('evenement_log', function ($t): void {
        $t->increments('EL_ID');
        $t->integer('E_CODE');
        $t->string('TEL_CODE');
        $t->integer('EL_IMPORTANT')->default(0);
        $t->integer('EL_IMPRIMER')->default(1);
        $t->dateTime('EL_DEBUT');
        $t->time('EL_SLL')->nullable();
        $t->dateTime('EL_FIN')->nullable();
        foreach (['EL_ADDRESS', 'EL_ORIGINE', 'EL_DESTINATAIRE', 'EL_TITLE', 'EL_COMMENTAIRE'] as $c) {
            $t->string($c)->nullable();
        }
        $t->integer('EL_RESPONSABLE')->nullable();
        $t->dateTime('EL_DATE_ADD');
        $t->integer('EL_AUTHOR')->nullable();
        $t->dateTime('EL_DATE_UPDATE')->nullable();
        $t->integer('EL_UPDATED_BY')->nullable();
    });
    Schema::create('evenement_equipe', function ($t): void {
        $t->integer('E_CODE');
        $t->integer('EE_ID');
        $t->string('EE_NAME');
        $t->integer('EE_ORDER')->default(0);
        $t->integer('IS_ID')->default(1);
    });
    Schema::create('intervention_equipe', fn ($t) => [$t->integer('EL_ID'), $t->integer('E_CODE'), $t->integer('EE_ID')]);
    Schema::create('centre_accueil_victime', function ($t): void {
        $t->increments('CAV_ID');
        $t->integer('E_CODE');
        $t->string('CAV_NAME');
        $t->string('CAV_ADDRESS')->nullable();
        $t->string('CAV_COMMENTAIRE')->nullable();
        $t->integer('CAV_RESPONSABLE')->nullable();
        $t->integer('CAV_OUVERT')->default(1);
    });
    Schema::create('victime', function ($t): void {
        $t->increments('VI_ID');
        $t->integer('EL_ID')->default(0);
        $t->integer('CAV_ID')->default(0);
        $t->integer('VI_NUMEROTATION')->nullable();
        $t->string('VI_NOM')->nullable();
        $t->string('VI_PRENOM')->nullable();
        $t->string('VI_ADDRESS')->nullable();
        $t->date('VI_BIRTHDATE')->nullable();
        $t->integer('VI_AGE')->nullable();
        $t->string('VI_SEXE')->default('M');
        $t->integer('VI_PAYS')->default(65);
        foreach (VictimService::FLAGS as $f) {
            $t->integer($f)->default(0);
        }
        $t->string('D_CODE')->default('NR');
        $t->string('T_CODE')->default('ASS');
        $t->string('VI_COMMENTAIRE')->nullable();
        $t->dateTime('CAV_ENTREE')->nullable();
        $t->dateTime('CAV_SORTIE')->nullable();
        $t->string('CAV_RAISON')->nullable();
        $t->integer('CAV_REGULATED')->default(0);
        $t->string('IDENTIFICATION')->nullable();
        $t->time('HEURE_HOPITAL')->nullable();
    });
    Schema::create('document', function ($t): void {
        $t->increments('D_ID');
        foreach (['P_ID', 'V_ID', 'M_ID', 'E_CODE', 'VI_ID'] as $c) {
            $t->integer($c)->default(0);
        }
        $t->string('D_NAME');
    });
    Schema::create('pays', fn ($t) => [$t->integer('ID')->primary(), $t->string('NAME')]);
    Schema::create('destination', fn ($t) => [$t->string('D_CODE')->primary(), $t->string('D_NAME')]);
    Schema::create('transporteur', fn ($t) => [$t->string('T_CODE')->primary(), $t->string('T_NAME')]);
    Schema::create('bilan_victime_category', function ($t): void {
        $t->string('BVC_CODE')->primary();
        $t->string('BVC_TITLE');
        $t->string('BVC_PAGE');
        $t->integer('BVC_ORDER');
    });
    Schema::create('bilan_victime_param', function ($t): void {
        $t->integer('BVP_ID')->primary();
        $t->string('BVC_CODE');
        $t->string('BVP_TITLE');
        $t->string('BVP_COMMENT')->nullable();
        $t->string('BVP_TYPE');
    });
    Schema::create('bilan_victime_values', function ($t): void {
        $t->integer('BVP_ID');
        $t->integer('BVP_INDEX');
        $t->string('BVP_TEXT');
        $t->string('BVP_SPECIAL')->nullable();
    });
    Schema::create('bilan_victime', fn ($t) => [$t->integer('V_ID'), $t->integer('BVP_ID'), $t->string('BVP_VALUE')]);
    Schema::create('type_bilan', function ($t): void {
        $t->increments('TB_ID');
        $t->string('TE_CODE');
        $t->integer('TB_NUM');
        $t->string('TB_LIBELLE');
        $t->string('VICTIME_DETAIL')->nullable();
        $t->string('VICTIME_DETAIL2')->nullable();
    });
    Schema::create('bilan_evenement', fn ($t) => [$t->integer('E_CODE'), $t->integer('TB_NUM'), $t->integer('BE_VALUE')]);

    DB::table('type_evenement')->insert(['TE_CODE' => 'DPS']);
    DB::table('evenement')->insert([['E_CODE' => 1, 'TE_CODE' => 'DPS', 'S_ID' => 30, 'E_PARENT' => null], ['E_CODE' => 2, 'TE_CODE' => 'DPS', 'S_ID' => 31, 'E_PARENT' => 1]]);
    DB::table('type_participation')->insert([['TP_ID' => 1, 'TP_LIBELLE' => 'Opérateur PC'], ['TP_ID' => 2, 'TP_LIBELLE' => 'Équipier']]);
    DB::table('evenement_participation')->insert([['E_CODE' => 2, 'P_ID' => 7, 'TP_ID' => 1], ['E_CODE' => 1, 'P_ID' => 8, 'TP_ID' => 2]]);
    DB::table('evenement_equipe')->insert([['E_CODE' => 1, 'EE_ID' => 1, 'EE_NAME' => 'Alpha'], ['E_CODE' => 1, 'EE_ID' => 2, 'EE_NAME' => 'Bravo']]);
    DB::table('destination')->insert([['D_CODE' => 'NR', 'D_NAME' => 'Non renseigné'], ['D_CODE' => 'HOSP', 'D_NAME' => 'Centre hospitalier']]);
    DB::table('transporteur')->insert([['T_CODE' => 'ASS', 'T_NAME' => 'Association'], ['T_CODE' => 'SP', 'T_NAME' => 'Pompiers']]);
    DB::table('bilan_victime_category')->insert([['BVC_CODE' => 'DEVENIR', 'BVC_TITLE' => 'Devenir', 'BVC_PAGE' => 'PSE', 'BVC_ORDER' => 8], ['BVC_CODE' => 'NEURO', 'BVC_TITLE' => 'Neuro', 'BVC_PAGE' => 'PSE', 'BVC_ORDER' => 3]]);
    DB::table('bilan_victime_param')->insert([
        ['BVP_ID' => 100, 'BVC_CODE' => 'NEURO', 'BVP_TITLE' => 'Consciente', 'BVP_TYPE' => 'radio'],
        ['BVP_ID' => 1050, 'BVC_CODE' => 'DEVENIR', 'BVP_TITLE' => 'Transport', 'BVP_TYPE' => 'checkbox'],
        ['BVP_ID' => 1060, 'BVC_CODE' => 'DEVENIR', 'BVP_TITLE' => 'Evacuation par', 'BVP_TYPE' => 'dropdown'],
        ['BVP_ID' => 1070, 'BVC_CODE' => 'DEVENIR', 'BVP_TITLE' => 'Destination', 'BVP_TYPE' => 'dropdown'],
        ['BVP_ID' => 1072, 'BVC_CODE' => 'DEVENIR', 'BVP_TITLE' => 'Heure arrivée', 'BVP_TYPE' => 'time'],
    ]);
    DB::table('bilan_victime_values')->insert([
        ['BVP_ID' => 1060, 'BVP_INDEX' => 1, 'BVP_TEXT' => 'Notre association', 'BVP_SPECIAL' => 'ASS'],
        ['BVP_ID' => 1060, 'BVP_INDEX' => 2, 'BVP_TEXT' => 'Sapeurs pompiers', 'BVP_SPECIAL' => 'SP'],
        ['BVP_ID' => 1070, 'BVP_INDEX' => 2, 'BVP_TEXT' => 'Centre hospitalier', 'BVP_SPECIAL' => 'HOSP'],
    ]);
    DB::table('type_bilan')->insert([
        ['TE_CODE' => 'DPS', 'TB_NUM' => 1, 'TB_LIBELLE' => 'Secours', 'VICTIME_DETAIL' => 'VI_SOINS', 'VICTIME_DETAIL2' => 'VI_MALAISE'],
        ['TE_CODE' => 'DPS', 'TB_NUM' => 2, 'TB_LIBELLE' => 'Évacuations', 'VICTIME_DETAIL' => 'VI_TRANSPORT', 'VICTIME_DETAIL2' => null],
        ['TE_CODE' => 'DPS', 'TB_NUM' => 3, 'TB_LIBELLE' => 'Interventions', 'VICTIME_DETAIL' => 'INTERVENTIONS', 'VICTIME_DETAIL2' => null],
    ]);

    $settings = Mockery::mock(GeneralSettingService::class);
    $settings->shouldReceive('int')->andReturnUsing(fn (string $n) => $n === 'default_pays_id' ? 65 : 0); // initials only
    app()->instance(GeneralSettingService::class, $settings);
});

afterEach(function () {
    foreach (['type_evenement', 'evenement', 'evenement_chef', 'evenement_participation', 'type_participation', 'evenement_log', 'evenement_equipe',
        'intervention_equipe', 'centre_accueil_victime', 'victime', 'destination', 'transporteur', 'bilan_victime_category', 'bilan_victime_param',
        'bilan_victime_values', 'bilan_victime', 'type_bilan', 'bilan_evenement', 'pays', 'document'] as $table) {
        Schema::dropIfExists($table);
    }
});

function victimUser(int $pid, array $permissions = []): User
{
    $u = Mockery::mock(User::class)->makePartial();
    $u->forceFill(['P_ID' => $pid]);
    $u->shouldReceive('hasPermissionInSection')->andReturnUsing(fn (int $p, int $s) => in_array($p, $permissions, true) && $s === 30);
    $u->shouldReceive('hasPermission')->andReturnUsing(fn (int $p) => in_array($p, $permissions, true));

    return $u;
}

test('managers: permission 15, PC operators of a reinforcement, centre responsables', function () {
    $service = app(VictimService::class);
    $event = $service->event(1);
    $cav = (object) ['CAV_RESPONSABLE' => 9];

    expect($service->canManage(victimUser(5, [15]), $event))->toBeTrue()
        ->and($service->canManage(victimUser(7), $event))->toBeTrue()  // "Opérateur PC" on the reinforcement
        ->and($service->canManage(victimUser(8), $event))->toBeFalse() // plain team member
        ->and($service->canManage(victimUser(9), $event, $cav))->toBeTrue()
        ->and($service->canView(victimUser(8, [15, 24]), $event))->toBeTrue();
});

test('an intervention engages teams, which follow its status; releasing one frees it', function () {
    $service = app(VictimService::class);
    $event = $service->event(1);
    $id = $service->saveIntervention($event, null, ['title' => 'Malaise tribune', 'start' => now()->subMinutes(10)->format('Y-m-d H:i'), 'on_site' => null, 'end' => null, 'teams' => [1, 2, 99]], victimUser(5, [15]));

    expect(DB::table('intervention_equipe')->where('EL_ID', $id)->pluck('EE_ID')->all())->toBe([1, 2])
        ->and(DB::table('evenement_equipe')->where('EE_ID', 1)->value('IS_ID'))->toBe(3);

    $service->saveIntervention($event, $service->intervention(1, $id), ['title' => 'Malaise tribune', 'start' => now()->subMinutes(10)->format('Y-m-d H:i'), 'on_site' => null, 'end' => null, 'teams' => [1]], victimUser(5, [15]));
    expect(DB::table('evenement_equipe')->where('EE_ID', 2)->value('IS_ID'))->toBe(1);
});

test('victims are numbered per activity, keep initials only, sync transport and feed the statistics', function () {
    $service = app(VictimService::class);
    $event = $service->event(1);
    $inter = $service->saveIntervention($event, null, ['title' => 'Chute', 'start' => now()->format('Y-m-d H:i'), 'on_site' => null, 'end' => null], victimUser(5, [15]));
    $cav = $service->saveCav(1, null, ['name' => 'PMA', 'open' => 1]);

    $a = $service->saveVictim($event, null, ['intervention' => $inter, 'last_name' => 'Dupont', 'first_name' => 'Marie', 'flags' => ['VI_SOINS' => 1, 'VI_DETRESSE_VITALE' => 1], 'birthdate' => null, 'hospital_time' => null]);
    $b = $service->saveVictim($event, null, ['cav' => $cav, 'flags' => ['VI_MALAISE' => 1, 'VI_TRANSPORT' => 1], 'carrier' => 'SP', 'destination' => 'HOSP', 'hospital_time' => '14:30', 'birthdate' => null]);

    $va = DB::table('victime')->where('VI_ID', $a)->first();
    $vb = DB::table('victime')->where('VI_ID', $b)->first();
    expect([(int) $va->VI_NUMEROTATION, (int) $vb->VI_NUMEROTATION])->toBe([1, 2])
        ->and([$va->VI_NOM, $va->VI_PRENOM])->toBe(['d', 'm'])
        ->and($vb->VI_NOM)->toBe('?')
        ->and($vb->CAV_ENTREE)->not->toBeNull()
        ->and((int) DB::table('evenement_log')->where('EL_ID', $inter)->value('EL_IMPORTANT'))->toBe(1)
        ->and(DB::table('bilan_victime')->where('V_ID', $b)->orderBy('BVP_ID')->pluck('BVP_VALUE', 'BVP_ID')->all())->toBe([1050 => '1', 1060 => '2', 1070 => '2', 1072 => '14:30'])
        ->and(DB::table('bilan_evenement')->orderBy('TB_NUM')->pluck('BE_VALUE', 'TB_NUM')->all())->toBe([1 => 2, 2 => 1, 3 => 1])
        ->and($service->list(1, ['scope' => 'cav'])->pluck('VI_ID')->all())->toBe([$b])
        ->and($service->list(1, ['to_regulate' => true])->pluck('VI_ID')->all())->toBe([$b]);

    // Statistics never go down (legacy).
    $service->deleteVictim($service->victim($a));
    $service->updateStatistics($event);
    expect(DB::table('bilan_evenement')->where('TB_NUM', 1)->value('BE_VALUE'))->toBe(2);
});

test('the PSE assessment is built from its definition and copies transport back to the sheet', function () {
    $service = app(VictimService::class);
    $event = $service->event(1);
    $id = $service->saveVictim($event, null, ['last_name' => 'X', 'flags' => [], 'birthdate' => null, 'hospital_time' => null]);

    $form = $service->assessment($id, 'PSE');
    expect(array_column($form, 'code'))->toBe(['NEURO', 'DEVENIR'])
        ->and($form[1]['fields'][1]['options'])->toBe([1 => 'Notre association', 2 => 'Sapeurs pompiers']);

    $service->saveAssessment($event, $id, 'PSE', [100 => 'Oui', 1060 => '2', 1070 => '2', 1072 => '15:10']);
    $v = DB::table('victime')->where('VI_ID', $id)->first();
    expect([(int) $v->VI_TRANSPORT, $v->T_CODE, $v->D_CODE, substr((string) $v->HEURE_HOPITAL, 0, 5)])->toBe([1, 'SP', 'HOSP', '15:10'])
        ->and(DB::table('bilan_victime')->where(['V_ID' => $id, 'BVP_ID' => 100])->value('BVP_VALUE'))->toBe('Oui');
});

test('identification codes are unique; deleting a centre removes its victims', function () {
    $service = app(VictimService::class);
    $event = $service->event(1);
    $cav = $service->saveCav(1, null, ['name' => 'PMA', 'open' => 1]);
    $id = $service->saveVictim($event, null, ['cav' => $cav, 'identification' => 'QR-001', 'flags' => [], 'birthdate' => null, 'hospital_time' => null]);

    expect($service->identificationTaken('QR-001'))->toBe($id)
        ->and($service->identificationTaken('QR-001', $id))->toBeNull();

    $service->deleteCav($service->cav(1, $cav));
    expect(DB::table('victime')->count())->toBe(0);
});

test('victim pages need a login', function () {
    $this->get('/operations/events/1?tab=victims&embed=1')->assertRedirect('/login');
});
