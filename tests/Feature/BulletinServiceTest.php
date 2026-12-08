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

use App\Services\BulletinService;
use Carbon\CarbonImmutable;
use Com\Tecnick\Pdf\Tcpdf;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Bulletin de renseignement (#127, legacy pdf_bulletin.php).
 */

beforeEach(function () {
    Schema::create('type_evenement', fn ($t) => [$t->string('TE_CODE')->primary(), $t->string('TE_LIBELLE'), $t->integer('TE_VICTIMES')->default(0)]);
    Schema::create('evenement', function ($t): void {
        $t->integer('E_CODE')->primary();
        $t->string('TE_CODE');
        $t->integer('S_ID');
        $t->integer('E_PARENT')->nullable();
        $t->integer('E_CANCELED')->default(0);
        $t->integer('E_COLONNE_RENFORT')->default(0);
        $t->integer('TAV_ID')->nullable();
        $t->string('E_LIBELLE')->default('');
        $t->string('E_LIEU')->default('');
    });
    Schema::create('evenement_horaire', fn ($t) => [$t->integer('E_CODE'), $t->integer('EH_ID'), $t->date('EH_DATE_DEBUT'), $t->date('EH_DATE_FIN')]);
    Schema::create('evenement_participation', fn ($t) => [$t->integer('E_CODE'), $t->integer('P_ID'), $t->integer('EP_ABSENT')->default(0)]);
    Schema::create('type_bilan', fn ($t) => [$t->string('TE_CODE'), $t->integer('TB_NUM'), $t->string('TB_LIBELLE')]);
    Schema::create('bilan_evenement', fn ($t) => [$t->integer('E_CODE'), $t->integer('TB_NUM'), $t->integer('BE_VALUE')]);
    Schema::create('evenement_log', function ($t): void {
        $t->increments('EL_ID');
        $t->integer('E_CODE');
        $t->string('TEL_CODE')->default('I');
        $t->integer('EL_IMPORTANT')->default(0);
        $t->dateTime('EL_DEBUT');
        $t->dateTime('EL_FIN')->nullable();
        $t->string('EL_TITLE')->default('');
    });
    Schema::create('victime', fn ($t) => [$t->increments('VI_ID'), $t->integer('EL_ID'), $t->integer('VI_DECEDE')->default(0), $t->integer('VI_DETRESSE_VITALE')->default(0)]);
    Schema::create('section', fn ($t) => [$t->integer('S_ID')->primary(), $t->string('S_CODE')]);
    Schema::create('type_agrement_valeur', fn ($t) => [$t->integer('TAV_ID')->primary(), $t->string('TA_SHORT')]);

    DB::table('type_evenement')->insert([
        ['TE_CODE' => 'DPS', 'TE_LIBELLE' => 'Dispositif de secours', 'TE_VICTIMES' => 1],
        ['TE_CODE' => 'OPS', 'TE_LIBELLE' => 'Opération', 'TE_VICTIMES' => 1],
        ['TE_CODE' => 'FOR', 'TE_LIBELLE' => 'Formation', 'TE_VICTIMES' => 0],
    ]);
    DB::table('section')->insert([['S_ID' => 10, 'S_CODE' => 'VAL'], ['S_ID' => 20, 'S_CODE' => 'LYO']]);
    DB::table('type_agrement_valeur')->insert([['TAV_ID' => 1, 'TA_SHORT' => '-'], ['TAV_ID' => 3, 'TA_SHORT' => 'DPS-PE']]);
    $event = function (int $code, string $type, int $section, string $day, array $more = []): void {
        DB::table('evenement')->insert(['E_CODE' => $code, 'TE_CODE' => $type, 'S_ID' => $section, 'E_LIBELLE' => 'Activité '.$code, 'E_LIEU' => 'Valence'] + $more);
        DB::table('evenement_horaire')->insert(['E_CODE' => $code, 'EH_ID' => 1, 'EH_DATE_DEBUT' => $day, 'EH_DATE_FIN' => $day]);
    };
    $event(1, 'DPS', 10, '2026-11-05', ['TAV_ID' => 3]);
    $event(2, 'DPS', 10, '2026-11-06', ['TAV_ID' => 1]);
    $event(3, 'OPS', 10, '2026-11-06', ['E_COLONNE_RENFORT' => 1]);
    $event(4, 'OPS', 20, '2026-11-06', ['E_PARENT' => 3]); // reinforcement of 3, another section
    $event(5, 'FOR', 10, '2026-11-06');                    // not operational
    $event(6, 'DPS', 10, '2026-11-06', ['E_CANCELED' => 1]);
    $event(7, 'DPS', 10, '2026-12-01');                    // outside the period
    DB::table('evenement_participation')->insert([['E_CODE' => 3, 'P_ID' => 1, 'EP_ABSENT' => 0], ['E_CODE' => 4, 'P_ID' => 2, 'EP_ABSENT' => 0], ['E_CODE' => 4, 'P_ID' => 3, 'EP_ABSENT' => 1]]);
    DB::table('type_bilan')->insert([['TE_CODE' => 'DPS', 'TB_NUM' => 1, 'TB_LIBELLE' => 'soins'], ['TE_CODE' => 'DPS', 'TB_NUM' => 2, 'TB_LIBELLE' => 'évacuations']]);
    DB::table('bilan_evenement')->insert([['E_CODE' => 1, 'TB_NUM' => 1, 'BE_VALUE' => 4], ['E_CODE' => 2, 'TB_NUM' => 1, 'BE_VALUE' => 3], ['E_CODE' => 2, 'TB_NUM' => 2, 'BE_VALUE' => 0]]);
});

afterEach(function () {
    foreach (['type_evenement', 'evenement', 'evenement_horaire', 'evenement_participation', 'type_bilan', 'bilan_evenement', 'evenement_log', 'victime', 'section', 'type_agrement_valeur'] as $table) {
        Schema::dropIfExists($table);
    }
});

function bulletin(?array $sections = [10, 20]): array
{
    $blocks = app(BulletinService::class)->blocks($sections, CarbonImmutable::parse('2026-11-01'), CarbonImmutable::parse('2026-11-30'));

    return collect($blocks)->keyBy('title')->all();
}

test('operational activities are counted by type, main activities of the period only', function () {
    expect(bulletin()['Activités opérationnelles']['rows'])->toBe([['Dispositif de secours', 2], ['Opération', 1]]);
});

test('reinforcement columns count their reinforcements and the people present', function () {
    expect(bulletin()['Colonnes de renfort']['rows'])->toBe([
        ['Nombre de colonnes de renfort', 1], ['Nombre de renforts', 1], ['Nombre de personnels engagés', 2],
    ])->and(bulletin([20]))->not->toHaveKey('Colonnes de renfort');
});

test('recorded figures are summed by label, zeros left out', function () {
    expect(bulletin()['Statistiques opérationnelles']['rows'])->toBe([['Soins', 7]])
        ->and(bulletin([20])['Statistiques opérationnelles']['rows'])->toBe([]);
});

test('important interventions are listed with the worst victim state, and big operations from ten victims', function () {
    expect(bulletin())->not->toHaveKey('Interventions marquantes');

    $log = DB::table('evenement_log')->insertGetId(['E_CODE' => 1, 'EL_IMPORTANT' => 1, 'EL_DEBUT' => '2026-11-05 14:30:00', 'EL_TITLE' => 'Malaise tribune nord']);
    DB::table('evenement_log')->insert(['E_CODE' => 1, 'EL_IMPORTANT' => 0, 'EL_DEBUT' => '2026-11-05 15:00:00', 'EL_TITLE' => 'Bobologie']);
    DB::table('victime')->insert(array_map(fn ($i) => ['EL_ID' => $log, 'VI_DETRESSE_VITALE' => $i === 0 ? 1 : 0], range(0, 9)));

    $b = bulletin();
    expect($b['Interventions marquantes']['rows'])->toBe([['05/11/2026 14:30', 'VAL', 'Valence', 'Détresse vitale – Malaise tribune nord']])
        ->and($b['Opérations de secours importantes (10 victimes ou plus)']['rows'])->toBe([['05/11/2026', 'VAL', 'Activité 1', 10]]);
});

test('DPS are counted by category and the bulletin renders as a PDF', function () {
    expect(bulletin()['Nombre de DPS par catégorie']['rows'])->toBe([['non défini', 1], ['DPS-PE', 1]]);

    $pdf = app(BulletinService::class)->pdf([10, 20], 'Antenne de Valence', CarbonImmutable::parse('2026-11-01'), CarbonImmutable::parse('2026-11-30'));
    expect($pdf)->toStartWith('%PDF-');
})->skip(fn () => ! is_dir(base_path('vendor/tecnickcom/tc-lib-pdf-font/target/fonts')) && ! class_exists(Tcpdf::class), 'PDF engine not installed');
