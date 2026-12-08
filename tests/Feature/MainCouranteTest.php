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
use App\Services\MainCouranteService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Main courante as the log of the day (UI plan item 3): one MC activity per
 * section and day, opened by its first entry, and the reversible command that
 * groups older entries into day logs.
 */

beforeEach(function () {
    Schema::create('evenement', function ($t): void {
        $t->integer('E_CODE')->primary();
        $t->string('TE_CODE');
        $t->integer('S_ID');
        $t->string('E_LIBELLE')->default('');
        foreach (['E_LIEU'] as $c) {
            $t->string($c)->nullable();
        }
        foreach (['E_NB', 'E_PARTIES', 'E_OPEN_TO_EXT', 'E_CLOSED', 'E_CANCELED', 'E_VISIBLE_INSIDE', 'E_ALLOW_REINFORCEMENT', 'E_MAIL1', 'E_MAIL2', 'E_MAIL3',
            'TAV_ID', 'E_FLAG1', 'E_VISIBLE_OUTSIDE', 'E_REPAS', 'E_TRANSPORT', 'E_EXTERIEUR', 'E_COLONNE_RENFORT', 'E_ANOMALIE', 'E_CREATED_BY'] as $c) {
            $t->integer($c)->default(0);
        }
        $t->dateTime('E_CREATE_DATE')->nullable();
        $t->integer('E_PARENT')->nullable();
    });
    Schema::create('evenement_horaire', fn ($t) => [$t->integer('E_CODE'), $t->integer('EH_ID'), $t->date('EH_DATE_DEBUT'), $t->date('EH_DATE_FIN')->nullable(),
        $t->time('EH_DEBUT')->nullable(), $t->time('EH_FIN')->nullable(), $t->float('EH_DUREE')->nullable(), $t->string('EH_DESCRIPTION')->nullable()]);
    Schema::create('evenement_log', function ($t): void {
        $t->increments('EL_ID');
        $t->integer('E_CODE');
        $t->string('TEL_CODE');
        $t->dateTime('EL_DEBUT')->nullable();
        $t->string('EL_TITLE')->nullable();
        $t->text('EL_COMMENTAIRE')->nullable();
        $t->integer('EL_IMPORTANT')->default(0);
        $t->integer('EL_AUTHOR')->nullable();
        $t->dateTime('EL_DATE_ADD')->nullable();
    });
    Schema::create('pompier', fn ($t) => [$t->integer('P_ID'), $t->string('P_NOM'), $t->string('P_PRENOM')]);
    Schema::create('type_evenement', fn ($t) => [$t->string('TE_CODE'), $t->string('TE_LIBELLE')]);
    Schema::create('intervention_equipe', fn ($t) => [$t->integer('EL_ID'), $t->integer('E_CODE'), $t->integer('EE_ID')]);
    Schema::create('victime', fn ($t) => [$t->integer('VI_ID'), $t->integer('EL_ID')]);
    Schema::create('centre_accueil_victime', fn ($t) => [$t->integer('CAV_ID'), $t->integer('E_CODE')]);
    Schema::create('bilan_victime', fn ($t) => [$t->integer('V_ID')]);
    Schema::create('document', fn ($t) => [$t->integer('D_ID'), $t->integer('E_CODE')->nullable(), $t->integer('EL_ID')->nullable()]);
    (include database_path('migrations/6.0.0/2026_11_07_000100_create_main_courante_tables.php'))->up();

    DB::table('pompier')->insert(['P_ID' => 9, 'P_NOM' => 'Garde', 'P_PRENOM' => 'Chef']);
    DB::table('type_evenement')->insert(['TE_CODE' => 'DPS', 'TE_LIBELLE' => 'Poste de secours']);
});

afterEach(function () {
    foreach (['evenement', 'evenement_horaire', 'evenement_log', 'pompier', 'type_evenement', 'intervention_equipe', 'victime', 'centre_accueil_victime', 'bilan_victime', 'document', 'ob_log_link', 'ob_mc_regroup'] as $table) {
        Schema::dropIfExists($table);
    }
});

function mcUser(): User
{
    return (new User)->forceFill(['P_ID' => 9]);
}

function mcEntry(array $data = []): array
{
    return $data + ['TEL_CODE' => 'I', 'time' => '08:12', 'EL_TITLE' => 'Malaise', 'EL_COMMENTAIRE' => null, 'EL_IMPORTANT' => false, 'link' => null];
}

test('the first entry opens the day log of the section; later ones go to the same log', function () {
    $logs = app(MainCouranteService::class);
    $day = CarbonImmutable::parse('2026-11-07');

    expect($logs->day(10, $day))->toBeNull();
    $logs->write(10, $day, mcEntry(), mcUser());
    $logs->write(10, $day, mcEntry(['TEL_CODE' => 'M', 'time' => '09:30', 'EL_TITLE' => 'CODIS']), mcUser());
    $logs->write(20, $day, mcEntry(), mcUser()); // another section, its own log

    $code = (int) $logs->day(10, $day)->E_CODE;
    $entries = $logs->entries($code);
    expect(DB::table('evenement')->where('TE_CODE', 'MC')->count())->toBe(2)
        ->and(array_column($entries, 'time'))->toBe(['08:12', '09:30'])
        ->and($entries[0]['author'])->toBe('Chef GARDE')
        ->and($logs->counts($entries))->toBe(['I' => 1, 'M' => 1])
        ->and($logs->day(10, $day->addDay()))->toBeNull();
});

test('a day log goes away with its last entry', function () {
    Schema::create('evenement_participation', fn ($t) => [$t->integer('E_CODE'), $t->integer('P_ID')]);
    $logs = app(MainCouranteService::class);
    $day = CarbonImmutable::parse('2026-11-07');
    $id = $logs->write(10, $day, mcEntry(), mcUser());
    $code = (int) $logs->day(10, $day)->E_CODE;

    expect($logs->dropIfEmpty($code))->toBeFalse();
    DB::table('evenement_log')->where('EL_ID', $id)->delete();
    expect($logs->dropIfEmpty($code))->toBeTrue()
        ->and($logs->day(10, $day))->toBeNull()
        ->and(DB::table('evenement')->where('E_CODE', $code)->exists())->toBeFalse();
    Schema::dropIfExists('evenement_participation');
});

test('an entry may point to an activity of the day', function () {
    DB::table('evenement')->insert(['E_CODE' => 50, 'TE_CODE' => 'DPS', 'S_ID' => 10, 'E_LIBELLE' => 'Marathon']);
    DB::table('evenement_horaire')->insert(['E_CODE' => 50, 'EH_ID' => 1, 'EH_DATE_DEBUT' => '2026-11-07', 'EH_DATE_FIN' => '2026-11-07']);
    $logs = app(MainCouranteService::class);
    $day = CarbonImmutable::parse('2026-11-07');

    expect($logs->activities(10, $day))->toBe([['code' => 50, 'label' => 'Marathon', 'type' => 'Poste de secours']]);
    $logs->write(10, $day, mcEntry(['link' => 50]), mcUser());

    expect($logs->entries((int) $logs->day(10, $day)->E_CODE)[0]['link'])->toBe(['code' => 50, 'label' => 'Marathon']);
});

test('the group command moves entries into day logs, keeps those with teams, and rolls back', function () {
    // An older main courante spanning two days, with an entry on each and one with a team engaged.
    DB::table('evenement')->insert(['E_CODE' => 60, 'TE_CODE' => 'MC', 'S_ID' => 10, 'E_LIBELLE' => 'Crue']);
    DB::table('evenement_horaire')->insert([
        ['E_CODE' => 60, 'EH_ID' => 1, 'EH_DATE_DEBUT' => '2026-11-02', 'EH_DATE_FIN' => '2026-11-02'],
        ['E_CODE' => 60, 'EH_ID' => 2, 'EH_DATE_DEBUT' => '2026-11-03', 'EH_DATE_FIN' => '2026-11-03'],
    ]);
    DB::table('evenement_log')->insert([
        ['E_CODE' => 60, 'TEL_CODE' => 'M', 'EL_DEBUT' => '2026-11-02 10:30:00'],
        ['E_CODE' => 60, 'TEL_CODE' => 'I', 'EL_DEBUT' => '2026-11-03 11:00:00'],
        ['E_CODE' => 60, 'TEL_CODE' => 'I', 'EL_DEBUT' => '2026-11-03 12:00:00'],
    ]);
    DB::table('intervention_equipe')->insert(['EL_ID' => 3, 'E_CODE' => 60, 'EE_ID' => 1]);
    DB::table('document')->insert(['D_ID' => 1, 'E_CODE' => 60, 'EL_ID' => 2]);

    Artisan::call('ob:main-courante:group', ['--dry-run' => true]);
    expect(DB::table('evenement_log')->where('E_CODE', 60)->count())->toBe(3);

    Artisan::call('ob:main-courante:group');
    $logs = app(MainCouranteService::class);
    $d2 = (int) $logs->day(10, CarbonImmutable::parse('2026-11-02'))->E_CODE;
    $d3 = (int) $logs->day(10, CarbonImmutable::parse('2026-11-03'))->E_CODE;
    expect(DB::table('evenement_log')->where('EL_ID', 1)->value('E_CODE'))->toBe($d2)
        ->and(DB::table('evenement_log')->where('EL_ID', 2)->value('E_CODE'))->toBe($d3)
        ->and(DB::table('evenement_log')->where('EL_ID', 3)->value('E_CODE'))->toBe(60) // team engaged: kept
        ->and(DB::table('document')->value('E_CODE'))->toBe($d3);

    // Running it again changes nothing.
    Artisan::call('ob:main-courante:group');
    expect(DB::table('ob_mc_regroup')->count())->toBe(2);

    Artisan::call('ob:main-courante:group', ['--rollback' => true]);
    expect(DB::table('evenement_log')->pluck('E_CODE')->unique()->values()->all())->toBe([60])
        ->and(DB::table('document')->value('E_CODE'))->toBe(60)
        ->and(DB::table('evenement')->where('TE_CODE', 'MC')->pluck('E_CODE')->all())->toBe([60])
        ->and(DB::table('ob_mc_regroup')->count())->toBe(0);
});
