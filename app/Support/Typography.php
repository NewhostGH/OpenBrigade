<?php

namespace App\Support;

/**
 * Typography of joined values in the UI language: the separators come from lang/<locale>/common.php
 * (`typography.dash`, `typography.range`, `typography.range_spaced`), so every UI language sets its
 * own (French: `D26 – Drôme`, `08:00–12:00`; docs/dev/brand-identity.md §4).
 */
final class Typography
{
    /** The separator between two labels. */
    public static function dash(): string
    {
        return (string) __('common.typography.dash');
    }

    /** The non-empty parts joined by the label separator: join('D26', '') = 'D26'. */
    public static function join(mixed ...$parts): string
    {
        return implode(self::dash(), array_filter(array_map(fn ($p) => trim((string) $p), $parts), fn ($p) => $p !== ''));
    }

    /** A range; the spaced separator when an end holds a space (`3 nov. – 9 nov. 2026`). */
    public static function range(string $from, string $to): string
    {
        return $from.__(str_contains($from.$to, ' ') ? 'common.typography.range_spaced' : 'common.typography.range').$to;
    }
}
