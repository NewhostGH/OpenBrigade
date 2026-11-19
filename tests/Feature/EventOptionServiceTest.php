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

use App\Services\EventOptionService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Registration options answered with a self-registration or in the participant's dialog.

beforeEach(function () {
    Schema::create('evenement_option', fn ($t) => [$t->integer('EO_ID'), $t->integer('E_CODE'), $t->string('EO_TYPE')]);
    Schema::create('evenement_option_choix', fn ($t) => [$t->integer('EO_ID'), $t->integer('P_ID'), $t->integer('E_CODE'), $t->string('EOC_VALUE')]);
    DB::table('evenement_option')->insert([
        ['EO_ID' => 1, 'E_CODE' => 7, 'EO_TYPE' => 'checkbox'],
        ['EO_ID' => 2, 'E_CODE' => 7, 'EO_TYPE' => 'text'],
        ['EO_ID' => 3, 'E_CODE' => 7, 'EO_TYPE' => 'dropdown'],
        ['EO_ID' => 4, 'E_CODE' => 8, 'EO_TYPE' => 'text'],
    ]);
});

it('saves the answers of the activity, skipping empty ones and other activities', function () {
    app(EventOptionService::class)->saveChoices(7, 42, ['O1' => '1', 'O2' => 'M', 'O3' => '0', 'O4' => 'other activity', 'shifts' => [1]]);

    expect(DB::table('evenement_option_choix')->where('P_ID', 42)->orderBy('EO_ID')->pluck('EOC_VALUE', 'EO_ID')->all())
        ->toBe([1 => '1', 2 => 'M']);
});

it('replaces the previous answers', function () {
    $options = app(EventOptionService::class);
    $options->saveChoices(7, 42, ['O1' => '1', 'O2' => 'M']);
    $options->saveChoices(7, 42, ['O2' => 'XL']);

    expect(DB::table('evenement_option_choix')->where('P_ID', 42)->pluck('EOC_VALUE', 'EO_ID')->all())->toBe([2 => 'XL']);
});
