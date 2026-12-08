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

use App\Services\OrganisationSetupService;

/**
 * Words that depend on the organisation type (UI migration plan §4): "Membres"
 * in an association, "Effectifs" in the army… Read from
 * lang/fr/vocabulary/{family}.php, with sdis.php as the fallback. Use the
 * vocab('personnel') helper in views, menus and breadcrumbs.
 */
final class Vocabulary
{
    /** config('brigade.organisation_types') id => vocabulary family. */
    private const FAMILIES = [1 => 'association', 4 => 'armee', 6 => 'hopital'];

    private static ?string $family = null;

    public static function term(string $key): string
    {
        $family = self::family();
        foreach (["vocabulary/{$family}.{$key}", "vocabulary/sdis.{$key}"] as $lang) {
            if (trans()->has($lang)) {
                return (string) __($lang);
            }
        }

        return $key;
    }

    public static function family(): string
    {
        if (self::$family === null) {
            try {
                $type = app(OrganisationSetupService::class)->orgType();
            } catch (\Throwable) {
                $type = 0; // no database yet (tests, setup)
            }
            self::$family = self::FAMILIES[$type] ?? 'sdis';
        }

        return self::$family;
    }

    /** Forget the cached family (after the organisation type changes, in tests). */
    public static function flush(): void
    {
        self::$family = null;
    }
}
