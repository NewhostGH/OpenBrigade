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

namespace App\Support;

use App\Services\GeneralSettingService;

/**
 * Money formatting fed by the administrable currency settings (configuration
 * rows `default_money` / `default_money_symbol`). French-style separators to
 * match the rest of the UI; falls back to € when the settings are unreadable.
 */
class Money
{
    public static function format(int|float|string $amount, int $decimals = 2): string
    {
        return number_format((float) $amount, $decimals, ',', ' ').' '.self::symbol();
    }

    public static function symbol(): string
    {
        try {
            return app(GeneralSettingService::class)->currencySymbol();
        } catch (\Throwable) {
            return '€';
        }
    }
}
