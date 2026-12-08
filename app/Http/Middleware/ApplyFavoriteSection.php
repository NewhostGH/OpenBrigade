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

namespace App\Http\Middleware;

use App\Services\ContextStore;
use App\Services\PreferenceService;
use App\Services\SectionScopeService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Once per session, select the member's favorite section (pompier.P_FAVORITE_SECTION,
 * "Mes préférences") in the navbar section switcher, as legacy did at login.
 * Skipped when a section is already chosen or the favorite is no longer allowed.
 */
class ApplyFavoriteSection
{
    private const APPLIED = 'hab.favorite_applied';

    public function __construct(
        private readonly PreferenceService $prefs,
        private readonly SectionScopeService $scope,
        private readonly ContextStore $context,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user !== null && $request->hasSession() && ! $request->session()->has(self::APPLIED)) {
            $request->session()->put(self::APPLIED, true);
            $favorite = $this->prefs->favoriteSection((int) $user->P_ID);

            if ($favorite !== null
                && ! $this->context->has(ContextStore::SECTION)
                && $favorite !== (int) $user->P_SECTION
                && $this->scope->canChoose($favorite)) {
                $this->context->put(ContextStore::SECTION, $favorite);
            }
        }

        return $next($request);
    }
}
