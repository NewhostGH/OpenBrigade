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

use Illuminate\Support\Facades\Blade;

test('the theme slider shows Jour, Système and Nuit and checks the current choice', function () {
    $html = Blade::render('<x-ob-theme-slider value="nuit" />');

    expect($html)->toContain('ob-theme-slider')
        ->toContain('Jour')->toContain('Système')->toContain('Nuit')
        ->toContain(route('preferences.ui'))
        ->and(preg_match('/value="nuit"\s+checked/', $html))->toBe(1)
        ->and(substr_count($html, 'type="radio"'))->toBe(3)
        ->and(strpos($html, 'value="transition"'))->toBeLessThan(strpos($html, 'value="auto"'))
        ->and(strpos($html, 'value="auto"'))->toBeLessThan(strpos($html, 'value="nuit"'));
});

test('the theme slider follows the device when nothing is chosen', function () {
    $html = Blade::render('<x-ob-theme-slider />');

    expect(preg_match('/value="auto"\s+checked/', $html))->toBe(1);
});
