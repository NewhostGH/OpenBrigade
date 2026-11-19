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

namespace App\Http\Middleware;

use App\Services\OrganisationSetupService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * First-run gate (successor to legacy `already_configured`). While the install
 * has not been configured, an authenticated administrator (permission 14) is
 * redirected to the setup wizard; everyone else is left alone.
 *
 * Existing eBrigade databases already have `already_configured = 1`, so this is
 * a no-op there: the wizard only appears on genuinely fresh installs.
 */
class RequireSetup
{
    public function __construct(private readonly OrganisationSetupService $setup) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        // On a genuinely fresh install roles/permissions may not be wired yet, so
        // a super-admin must always reach the wizard even without permission 14.
        $mayConfigure = $user !== null && ($user->isSuperAdmin() || $user->hasPermission(14));

        // The auth-setup gate (expired password, forced 2FA, charter) outranks
        // the wizard: its pages must stay reachable on a fresh install or the
        // two middlewares redirect to each other forever.
        if ($user === null
            || $this->setup->isCompleted()
            || $request->routeIs('setup.*')
            || $request->routeIs('logout')
            || RequireAuthSetup::allows($request)
            || ! $mayConfigure) {
            return $next($request);
        }

        return redirect()->route('setup.show');
    }
}
