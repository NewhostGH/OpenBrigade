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

namespace App\Services;

use App\Models\ObFeature;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Single source of truth for feature/module flags (the `ob_feature` table).
 *
 * Reads are memoised per request so the menu, the feature middlewares and any
 * controller share one query. Writes keep the legacy `configuration` row in
 * sync so code that has not yet been migrated off `configuration` keeps working.
 */
class FeatureService
{
    /** @var array<string,bool>|null */
    private ?array $map = null;

    /**
     * Whether a feature is enabled. Unknown keys default to enabled so a missing
     * registry row never hides an existing screen.
     */
    public function isEnabled(string $key): bool
    {
        return $this->enabledMap()[$key] ?? true;
    }

    /**
     * The features that own a route (config/features.php), most specific pattern first.
     *
     * @return list<string>
     */
    public function ofRoute(?string $routeName): array
    {
        if ($routeName === null || $routeName === '') {
            return [];
        }
        $matches = [];
        foreach ((array) config('features.routes', []) as $key => $patterns) {
            foreach ((array) $patterns as $pattern) {
                if (Str::is($pattern, $routeName)) {
                    $matches[(string) $key] = max($matches[(string) $key] ?? 0, strlen($pattern));
                }
            }
        }
        arsort($matches);

        return array_keys($matches);
    }

    /** The first switched-off feature among those that own a route, or null when it may show. */
    public function offFor(?string $routeName): ?string
    {
        foreach ($this->ofRoute($routeName) as $key) {
            if (! $this->isEnabled($key)) {
                return $key;
            }
        }

        return null;
    }

    /** Whether a route may show: every feature that owns it is on. */
    public function routeEnabled(?string $routeName): bool
    {
        return $this->offFor($routeName) === null;
    }

    /** All features ordered for display (group, then ordering, then name). */
    public function all(): Collection
    {
        return ObFeature::orderBy('group')
            ->orderBy('ordering')
            ->orderBy('name')
            ->get();
    }

    /**
     * Toggle a feature on/off, propagating to the legacy configuration row.
     *
     * Side-effects on specific keys:
     *  - multi_site ON → assign every user without a section to the root section.
     */
    public function setEnabled(ObFeature $feature, bool $enabled): void
    {
        $feature->update(['enabled' => $enabled]);

        if ($feature->legacy_config_id !== null) {
            DB::table('configuration')
                ->where('ID', $feature->legacy_config_id)
                ->update(['VALUE' => $enabled ? '1' : '0']);
        }

        if ($feature->key === 'multi_site' && $enabled) {
            $this->backfillSectionlessUsers();
        }

        $this->map = null;
    }

    /**
     * When multi_site is switched on, every user whose P_SECTION is NULL
     * is assigned to the organizational root section (S_ID = 0; its own
     * S_PARENT is the -1 virtual node). A legacy fallback covers installs
     * where the root carries a NULL/negative parent instead.
     */
    private function backfillSectionlessUsers(): void
    {
        $rootId = DB::table('section')->where('S_ID', 0)->value('S_ID')
            ?? DB::table('section')
                ->where(fn ($q) => $q->where('S_PARENT', '<', 0)->orWhereNull('S_PARENT'))
                ->value('S_ID');

        if ($rootId === null) {
            return;
        }

        DB::table('personnel')
            ->whereNull('P_SECTION')
            ->update(['P_SECTION' => $rootId]);

        // Also insert ob_personnel_section rows for those users (they had none).
        $missing = DB::table('personnel as p')
            ->where('p.P_SECTION', $rootId)
            ->whereNotExists(function ($q) use ($rootId): void {
                $q->from('ob_personnel_section')
                    ->whereColumn('person_id', 'p.P_ID')
                    ->where('section_id', $rootId);
            })
            ->pluck('p.P_ID');

        foreach ($missing as $personId) {
            DB::table('ob_personnel_section')->insertOrIgnore([
                'person_id' => $personId,
                'section_id' => $rootId,
            ]);
        }
    }

    /** @return array<string,bool> */
    private function enabledMap(): array
    {
        if ($this->map === null) {
            $this->map = ObFeature::query()
                ->pluck('enabled', 'key')
                ->map(fn ($v) => (bool) $v)
                ->all();
        }

        return $this->map;
    }
}
