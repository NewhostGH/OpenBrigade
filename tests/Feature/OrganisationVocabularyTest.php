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

use App\Services\OrganisationSetupService;
use App\Support\Vocabulary;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * D7: the five organisation types. setOrgType() picks the vocabulary family; a key a
 * family does not define falls back to the SDIS wording, and no family invents a key.
 */

beforeEach(function () {
    Schema::create('configuration', function ($t): void {
        $t->integer('ID')->primary();
        $t->string('NAME');
        $t->text('VALUE')->nullable();
    });
    Vocabulary::flush();
});

afterEach(fn () => Vocabulary::flush());

/** The vocabulary file a type id reads (sdis when it has none of its own). */
function vocabFamilyFor(int $type): string
{
    return [1 => 'association', 4 => 'armee', 6 => 'hopital'][$type] ?? 'sdis';
}

test('every organisation type shows its own words for activities, vehicles and sections', function () {
    $setup = app(OrganisationSetupService::class);
    $sdis = require lang_path('fr/vocabulary/sdis.php');

    foreach (array_keys($setup->types()) as $type) {
        $setup->setOrgType($type);
        Vocabulary::flush();

        $family = require lang_path('fr/vocabulary/'.vocabFamilyFor($type).'.php');

        foreach (['activities', 'vehicles', 'sections'] as $key) {
            expect(vocab($key))->toBe($family[$key] ?? $sdis[$key], "type {$type}, key {$key}");
        }
    }
});

test('a vocabulary file only holds keys the SDIS fallback knows', function () {
    $sdis = array_keys(require lang_path('fr/vocabulary/sdis.php'));

    foreach (['association', 'armee', 'hopital'] as $family) {
        $keys = array_keys(require lang_path("fr/vocabulary/{$family}.php"));

        expect(array_diff($keys, $sdis))->toBe([], "{$family}.php has keys missing from sdis.php");
    }
});

test('changing the type changes the words and going back restores them', function () {
    $setup = app(OrganisationSetupService::class);

    $setup->setOrgType(3);
    Vocabulary::flush();
    $before = vocab('personnel');

    $setup->setOrgType(1);
    Vocabulary::flush();
    expect(vocab('personnel'))->toBe('Membres');

    $setup->setOrgType(3);
    Vocabulary::flush();
    expect(vocab('personnel'))->toBe($before);
    expect(DB::table('configuration')->where('ID', 79)->value('VALUE'))->toBe('3');
});
