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

use App\Services\PreferenceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Shell preferences saved as the user changes them (UI migration plan §4):
 * theme variant from the user menu, sidebar rail from the sidebar.
 */
class UiPreferenceController extends Controller
{
    public function update(Request $request, PreferenceService $prefs): JsonResponse
    {
        $data = $request->validate([
            'theme' => ['sometimes', Rule::in(PreferenceService::THEMES)],
            'rail' => ['sometimes', 'boolean'],
        ]);
        $values = [];
        if (isset($data['theme'])) {
            $values[PreferenceService::THEME] = (string) $data['theme'];
        }
        if (array_key_exists('rail', $data)) {
            $values[PreferenceService::SIDEBAR_RAIL] = $request->boolean('rail') ? '1' : '0';
        }
        $pid = (int) $request->user()->P_ID;
        $prefs->save($pid, $values);

        return response()->json(['theme' => $prefs->theme($pid), 'rail' => $prefs->sidebarRail($pid)]);
    }
}
