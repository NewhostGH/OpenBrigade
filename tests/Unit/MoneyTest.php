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

use App\Services\GeneralSettingService;
use App\Support\Money;

test('formats amounts with french separators and the configured symbol', function () {
    // TestCase's default GeneralSettingService mock serves the € symbol.
    expect(Money::format(1234.5))->toBe('1 234,50 €')
        ->and(Money::format(0))->toBe('0,00 €')
        ->and(Money::format('12.345', 1))->toBe('12,3 €');
});

test('uses the administrable currency symbol', function () {
    $svc = Mockery::mock(GeneralSettingService::class)->makePartial();
    $svc->shouldReceive('get')->with('default_money_symbol')->andReturn('CHF');
    app()->instance(GeneralSettingService::class, $svc);

    expect(Money::format(10))->toBe('10,00 CHF')
        ->and(Money::symbol())->toBe('CHF');
});
