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

namespace App\Http\Controllers\Concerns;

use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListPreferenceService;
use App\Services\ListSearch\ListSearchService;
use App\Services\PreferenceService;
use App\Services\TableExportService;
use Illuminate\Contracts\Database\Query\Builder;
use Illuminate\Http\Request;

/**
 * Wiring shared by the lists on the list search (UI plan D2.4): criteria +
 * sort on the list query, shown columns for the table and the exports.
 */
trait UsesListSearch
{
    /**
     * Apply the request's criteria and sort; $fallback orders the query when
     * no known sort is asked. ob-table sort headers send ?order=, read as sort.
     *
     * @template TQuery of Builder
     *
     * @param  TQuery  $query
     * @return TQuery
     */
    protected function listSearch(Builder $query, ListDefinition $list, Request $request, ?callable $fallback = null): Builder
    {
        if ($request->filled('order') && ! $request->filled('sort')) {
            $request->merge(['sort' => $request->input('order')]);
        }
        $search = app(ListSearchService::class);
        $search->apply($query, $list, $request);
        $field = $search->fieldMap($list)[(string) $request->input('sort')] ?? null;
        if (($field === null || ! $field->sortable) && $fallback !== null) {
            $fallback($query);
        }

        return $query;
    }

    /** Choices of the footer « par page » select (x-ob-commandbar, D2.9). */
    public const PER_PAGE = [25, 50, 100, 200, 500];

    /**
     * Lines per page: ?perPage= (one of PER_PAGE, remembered for every table),
     * else Mes préférences, else the last choice, else $default.
     */
    protected function perPage(Request $request, int $default = 50): int
    {
        $prefs = app(PreferenceService::class);
        $pid = (int) $request->user()?->P_ID;
        $asked = (int) $request->integer('perPage');
        if (in_array($asked, self::PER_PAGE, true)) {
            if ($pid > 0 && $prefs->get($pid, PreferenceService::LIST_PER_PAGE_LAST) !== (string) $asked) {
                $prefs->save($pid, [PreferenceService::LIST_PER_PAGE_LAST => (string) $asked]);
            }

            return $asked;
        }

        return $pid > 0 ? $prefs->listPerPage($pid, $default) : $default;
    }

    /**
     * The ob-table columns the member chose, in their order (always visible, so
     * the old localStorage toggle never hides one).
     *
     * @param  list<array<string, mixed>>  $columns  every column, keyed by `key`
     * @return list<array<string, mixed>>
     */
    protected function shownColumns(ListDefinition $list, array $columns): array
    {
        $byKey = collect($columns)->keyBy('key');
        $user = auth()->user();

        return collect(app(ListPreferenceService::class)->columns($list, $user !== null ? (int) $user->P_ID : null))
            ->filter(fn ($k) => $byKey->has($k))
            ->map(fn ($k) => ['default' => true, 'alwaysVisible' => true] + $byKey[$k])
            ->values()->all();
    }

    /**
     * Export columns = the shown columns (resolved for TableExportService).
     *
     * @param  list<array<string, mixed>>  $columns
     * @return list<array{0: string, 1: callable}>
     */
    protected function exportColumns(ListDefinition $list, array $columns): array
    {
        return (new TableExportService)->resolveColumns(
            array_map(fn ($c) => ['alwaysVisible' => false] + $c, $this->shownColumns($list, $columns)),
            new Request,
        );
    }
}
