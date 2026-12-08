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

use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * « Moi / Mon équipe » switch of the Mon planning pages (UI plan item 4): a
 * manager sees their own time by default and their team on request
 * (?view=team, then remembered for the session). Only what is displayed
 * changes; what a member may change is still checked by permission.
 */
final class TeamView
{
    private const KEY = 'ob.team_view';

    /** Whether the page shows the team: the viewer may, and chose it. */
    public static function team(Request $request, bool $allowed): bool
    {
        if (! $allowed) {
            return false;
        }
        $asked = $request->query('view');
        if (in_array($asked, ['me', 'team'], true) && $request->hasSession()) {
            $request->session()->put(self::KEY, $asked);
        }
        $choice = in_array($asked, ['me', 'team'], true) ? $asked : ($request->hasSession() ? $request->session()->get(self::KEY) : null);

        return $choice === 'team';
    }

    /** The viewer alone, shaped like the planning personnel rows. @return Collection<int, object> */
    public static function self(Request $request): Collection
    {
        $user = $request->user();

        return collect([(object) ['P_ID' => (int) $user->P_ID, 'P_NOM' => $user->P_NOM, 'P_PRENOM' => $user->P_PRENOM, 'P_SECTION' => $user->P_SECTION]]);
    }
}
