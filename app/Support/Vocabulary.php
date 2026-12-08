<?php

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
