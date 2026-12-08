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

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

beforeEach(function () {
    Schema::create('fonctionnalite', function ($t): void {
        $t->integer('F_ID')->primary();
        $t->string('F_DESCRIPTION')->nullable();
    });
    Schema::create('configuration', function ($t): void {
        $t->integer('ID')->primary();
        $t->string('NAME');
        $t->string('VALUE')->nullable();
        $t->string('DESCRIPTION')->nullable();
        $t->string('DISPLAY_NAME')->nullable();
    });
});

test('the release names OpenBrigade where eBrigade described itself and keeps real addresses', function () {
    DB::table('fonctionnalite')->insert([
        ['F_ID' => 0, 'F_DESCRIPTION' => 'Se connecter à eBrigade.'],
        ['F_ID' => 1, 'F_DESCRIPTION' => 'Ajouter un membre.'],
    ]);
    DB::table('configuration')->insert([
        ['ID' => 8, 'NAME' => 'admin_email', 'VALUE' => 'admin@ebrigade.org', 'DESCRIPTION' => null, 'DISPLAY_NAME' => null],
        ['ID' => 88, 'NAME' => 'Logo', 'VALUE' => '0', 'DESCRIPTION' => 'Afficher le logo eBrigade', 'DISPLAY_NAME' => 'Logo eBrigade'],
    ]);

    $step = require database_path('migrations/6.0.0/2026_11_19_000300_openbrigade_name_in_texts.php');
    $step->up();

    expect(DB::table('fonctionnalite')->orderBy('F_ID')->pluck('F_DESCRIPTION')->all())
        ->toBe(['Se connecter à OpenBrigade.', 'Ajouter un membre.'])
        ->and(DB::table('configuration')->where('ID', 8)->value('VALUE'))->toBe('')
        ->and((array) DB::table('configuration')->where('ID', 88)->first(['DESCRIPTION', 'DISPLAY_NAME']))
        ->toBe(['DESCRIPTION' => 'Afficher le logo OpenBrigade', 'DISPLAY_NAME' => 'Logo OpenBrigade']);

    DB::table('configuration')->where('ID', 8)->update(['VALUE' => 'chef@brigade.test']);
    $step->up();
    expect(DB::table('configuration')->where('ID', 8)->value('VALUE'))->toBe('chef@brigade.test');
});
