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

// This program is free software; you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation; either version 2 of the License, or
// (at your option) any later version.

// This program is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
// You should have received a copy of the GNU General Public License
// along with this program; if not, write to the Free Software
// Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307  USA

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Member preferences ("Mes préférences", legacy personnel_preferences.php).
 * Values live in personnel_preferences (P_ID, PP_ID, PP_VALUE); the favorite
 * section is pompier.P_FAVORITE_SECTION (legacy PP 3).
 *
 * Retired legacy preferences: PP 1 (big tooltips), PP 2 (language, now PP 21), PP 10-14
 * (navbar buttons, superseded by pinned shortcuts).
 */
class PreferenceService
{
    public const SECTION_ORDER = 4;

    public const ACTIVITIES_COUNT = 15;

    public const SHOW_STATS = 16;

    /** Theme variant: auto (follow the device), transition or nuit. */
    public const THEME = 17;

    /** Sidebar folded to an icon rail on desktop: '1' or '0'. */
    public const SIDEBAR_RAIL = 18;

    /** Lines per page set in Mes préférences ('' = none); wins over the last choice. */
    public const LIST_PER_PAGE = 19;

    /** Lines per page last chosen in any table footer, remembered for every table. */
    public const LIST_PER_PAGE_LAST = 20;

    /** Interface language: 'auto' (the browser's), or a code of config('app.supported_locales'). */
    public const LOCALE = 21;

    /** Lines-per-page choices (same as the footer select, UsesListSearch::PER_PAGE). */
    public const LIST_PER_PAGES = ['25', '50', '100', '200', '500'];

    public const THEMES = ['auto', 'transition', 'nuit'];

    /** Items listed by the widgets and the statistics: very little, little, normal, many, very many, all. */
    public const ACTIVITIES_COUNTS = ['5', '10', '20', '40', '80', 'all'];

    /** What « all » stands for (a cap, the lists stay a page). */
    public const ALL_ITEMS = 1000;

    public const SECTION_ORDERS = ['hierarchique', 'alphabetique'];

    /** @var array<int, string> */
    private const DEFAULTS = [
        self::SECTION_ORDER => 'hierarchique',
        self::ACTIVITIES_COUNT => '20',
        self::SHOW_STATS => '1',
        self::THEME => 'auto',
        self::SIDEBAR_RAIL => '0',
        self::LIST_PER_PAGE => '',
        self::LIST_PER_PAGE_LAST => '',
        self::LOCALE => 'auto',
    ];

    /** @var array<int, array<int, string>> per-request cache, by P_ID */
    private array $cache = [];

    /** @return array<int, string> PP_ID => value, defaults filled in */
    public function all(int $personId): array
    {
        if (! isset($this->cache[$personId])) {
            try {
                $stored = DB::table('personnel_preferences')
                    ->where('P_ID', $personId)
                    ->whereIn('PP_ID', array_keys(self::DEFAULTS))
                    ->pluck('PP_VALUE', 'PP_ID')
                    ->all();
            } catch (\Throwable) {
                $stored = [];
            }

            $values = self::DEFAULTS;
            foreach ($stored as $id => $value) {
                $values[(int) $id] = (string) $value;
            }
            $this->cache[$personId] = $values;
        }

        return $this->cache[$personId];
    }

    public function get(int $personId, int $ppId): string
    {
        return $this->all($personId)[$ppId] ?? (self::DEFAULTS[$ppId] ?? '');
    }

    public function alphabeticalSections(int $personId): bool
    {
        return $this->get($personId, self::SECTION_ORDER) === 'alphabetique';
    }

    public function activitiesCount(int $personId): int
    {
        $value = $this->get($personId, self::ACTIVITIES_COUNT);

        return $value === 'all' ? self::ALL_ITEMS : (int) $value;
    }

    public function showStats(int $personId): bool
    {
        return $this->get($personId, self::SHOW_STATS) === '1';
    }

    public function theme(int $personId): string
    {
        $theme = $this->get($personId, self::THEME);

        return in_array($theme, self::THEMES, true) ? $theme : 'auto';
    }

    /** The member's interface language, or null to follow the browser. */
    public function locale(int $personId): ?string
    {
        $locale = $this->get($personId, self::LOCALE);

        return in_array($locale, (array) config('app.supported_locales'), true) ? $locale : null;
    }

    public function sidebarRail(int $personId): bool
    {
        return $this->get($personId, self::SIDEBAR_RAIL) === '1';
    }

    /**
     * Lines per page for a table: the preference when set, else the last
     * footer choice, else $default.
     */
    public function listPerPage(int $personId, int $default): int
    {
        foreach ([self::LIST_PER_PAGE, self::LIST_PER_PAGE_LAST] as $pp) {
            $value = $this->get($personId, $pp);
            if (in_array($value, self::LIST_PER_PAGES, true)) {
                return (int) $value;
            }
        }

        return $default;
    }

    /** @param  array<int, string>  $values  PP_ID => value (unknown ids are ignored) */
    public function save(int $personId, array $values): void
    {
        foreach ($values as $ppId => $value) {
            if (! array_key_exists($ppId, self::DEFAULTS)) {
                continue;
            }

            $updated = DB::table('personnel_preferences')
                ->where('P_ID', $personId)
                ->where('PP_ID', $ppId)
                ->update(['PP_VALUE' => $value, 'PP_DATE' => now()]);

            if ($updated === 0 && ! DB::table('personnel_preferences')->where('P_ID', $personId)->where('PP_ID', $ppId)->exists()) {
                DB::table('personnel_preferences')->insert([
                    'P_ID' => $personId, 'PP_ID' => $ppId, 'PP_VALUE' => $value, 'PP_DATE' => now(),
                ]);
            }
        }

        unset($this->cache[$personId]);
    }

    public function favoriteSection(int $personId): ?int
    {
        try {
            $value = DB::table('pompier')->where('P_ID', $personId)->value('P_FAVORITE_SECTION');
        } catch (\Throwable) {
            return null;
        }

        return $value === null || $value === '' ? null : (int) $value;
    }

    public function saveFavoriteSection(int $personId, ?int $sectionId): void
    {
        DB::table('pompier')->where('P_ID', $personId)->update(['P_FAVORITE_SECTION' => $sectionId]);
    }
}
