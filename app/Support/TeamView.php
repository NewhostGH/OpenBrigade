<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Collection;

/**
 * « Moi / Mon équipe » switch of the Mon planning pages (UI plan item 4): a
 * manager sees their own time by default and their team on request
 * (?vue=equipe, then remembered for the session). Only what is displayed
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
        $asked = $request->query('vue');
        if (in_array($asked, ['moi', 'equipe'], true) && $request->hasSession()) {
            $request->session()->put(self::KEY, $asked);
        }
        $choice = in_array($asked, ['moi', 'equipe'], true) ? $asked : ($request->hasSession() ? $request->session()->get(self::KEY) : null);

        return $choice === 'equipe';
    }

    /** The viewer alone, shaped like the planning personnel rows. @return Collection<int, object> */
    public static function self(Request $request): Collection
    {
        $user = $request->user();

        return collect([(object) ['P_ID' => (int) $user->P_ID, 'P_NOM' => $user->P_NOM, 'P_PRENOM' => $user->P_PRENOM, 'P_SECTION' => $user->P_SECTION]]);
    }
}
