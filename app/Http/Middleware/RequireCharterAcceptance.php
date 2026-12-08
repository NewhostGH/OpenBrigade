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

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

/**
 * Enforces charter acceptance when `charte_active = 1` (configuration).
 *
 * Authenticated users who have not yet accepted are locked to the charter
 * page until they accept or explicitly reject (which logs them out). The
 * charter routes themselves are whitelisted so the redirect doesn't loop.
 */
class RequireCharterAcceptance
{
    /** Routes that must remain accessible while charter gate is enforced. */
    private const ALLOWED_ROUTES = [
        'account.charter',
        'account.charter.accept',
        'account.charter.reject',
        'logout',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        if (in_array($request->route()?->getName(), self::ALLOWED_ROUTES, true)) {
            return $next($request);
        }

        if (! $this->charteActive()) {
            return $next($request);
        }

        if (! $this->userHasAccepted((int) $user->P_ID)) {
            return redirect()->route('account.charter');
        }

        return $next($request);
    }

    private function charteActive(): bool
    {
        try {
            return (bool) DB::table('configuration')->where('NAME', 'charte_active')->value('VALUE');
        } catch (\Throwable) {
            return false;
        }
    }

    private function userHasAccepted(int $userId): bool
    {
        try {
            $updatedAt = DB::table('configuration')->where('NAME', 'charte_updated_at')->value('VALUE');

            $query = DB::table('pompier')
                ->where('P_ID', $userId)
                ->whereNotNull('P_ACCEPT_DATE');

            if ($updatedAt !== null) {
                $query->where('P_ACCEPT_DATE', '>=', $updatedAt);
            }

            return $query->exists();
        } catch (\Throwable) {
            return true; // fail-open: let the request through on DB error
        }
    }
}
