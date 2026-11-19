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

namespace App\Http\Controllers;

use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListPreferenceService;
use App\Services\ListSearch\ListRegistry;
use App\Services\SectionScopeService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * List search choices (UI plan D2.2): columns, saved searches. Every action
 * comes back to the list page it was made on (`back`, a local path only).
 */
class ListSearchController extends Controller
{
    public function __construct(private ListRegistry $registry, private ListPreferenceService $prefs) {}

    public function columns(Request $request, string $list): RedirectResponse
    {
        $def = $this->list($list);
        $pid = (int) $request->user()->P_ID;
        if ($request->boolean('reset')) {
            $this->prefs->resetColumns($def, $pid);
        } else {
            $order = array_map('strval', (array) $request->input('order', []));
            $show = array_map('strval', (array) $request->input('show', []));
            $keys = array_values(array_filter($order, fn ($k) => in_array($k, $show, true)));
            if ($keys !== []) {
                $this->prefs->saveColumns($def, $pid, $keys);
            }
        }

        return redirect($this->back($request))->with('success', __('list_search.flash_columns'));
    }

    public function store(Request $request, string $list): RedirectResponse
    {
        $def = $this->list($list);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'share' => ['required', Rule::in([ListPreferenceService::SHARE_NONE, ListPreferenceService::SHARE_SECTION, ListPreferenceService::SHARE_ALL])],
        ]);
        $user = $request->user();
        $this->prefs->saveSearch($def, (int) $user->P_ID, [
            'name' => $data['name'],
            'criteria' => (array) $request->input('c', []),
            'columns' => $request->boolean('with_columns') ? $this->prefs->columns($def, (int) $user->P_ID) : null,
            'sort' => is_string($request->input('sort')) ? $request->input('sort') : null,
            'dir' => is_string($request->input('dir')) ? $request->input('dir') : null,
            'share' => $data['share'],
            'S_ID' => $user->P_SECTION !== null ? (int) $user->P_SECTION : null,
            'is_default' => $request->boolean('is_default'),
        ]);

        return redirect($this->back($request))->with('success', __('list_search.flash_saved', ['name' => $data['name']]));
    }

    /** Open the list with a saved search (its columns become the member's). */
    public function apply(Request $request, string $list, int $id, SectionScopeService $scope): RedirectResponse
    {
        $def = $this->list($list);
        $pid = (int) $request->user()->P_ID;
        $row = $this->prefs->find($def, $pid, $scope->baseVisibleSectionIds(), $id);
        abort_if($row === null, 404);
        if (is_array($row->columns) && $row->columns !== []) {
            $this->prefs->saveColumns($def, $pid, $row->columns);
        }
        $query = ['cs' => 1] + array_filter(['c' => $row->criteria, 'sort' => $row->sort, 'dir' => $row->dir]);
        $path = strtok($this->back($request), '?') ?: '/';

        return redirect($path.'?'.http_build_query($query));
    }

    public function star(Request $request, string $list, int $id): RedirectResponse
    {
        abort_unless($this->prefs->toggleDefault($this->list($list), (int) $request->user()->P_ID, $id), 404);

        return redirect($this->back($request));
    }

    public function destroy(Request $request, string $list, int $id): RedirectResponse
    {
        $def = $this->list($list);
        abort_unless($this->prefs->deleteSearch($def, (int) $request->user()->P_ID, $id), 404);

        return redirect($this->back($request))->with('success', __('list_search.flash_deleted'));
    }

    private function list(string $key): ListDefinition
    {
        $def = $this->registry->find($key);
        abort_if($def === null, 404);

        return $def;
    }

    /** A local path to come back to; anything else goes home. */
    private function back(Request $request): string
    {
        $back = (string) $request->input('back', '');

        return str_starts_with($back, '/') && ! str_starts_with($back, '//') && ! str_contains($back, '\\') ? $back : '/';
    }
}
