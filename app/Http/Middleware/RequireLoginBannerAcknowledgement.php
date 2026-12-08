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

use App\Models\User;
use App\Services\LoginBannerService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * When the login banner requires acknowledgement (info_connexion = 1), sends
 * members who have not read the current version to account.notice. Runs after
 * the charter gate, whose routes stay reachable.
 */
class RequireLoginBannerAcknowledgement
{
    private const ALLOWED_ROUTES = [
        'account.notice',
        'account.notice.accept',
        'account.charter',
        'account.charter.accept',
        'account.charter.reject',
        'logout',
    ];

    public function __construct(private LoginBannerService $banner) {}

    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user === null
            || $request->expectsJson()
            || in_array($request->route()?->getName(), self::ALLOWED_ROUTES, true)
            || ! $this->banner->needsAcknowledgement((int) $user->P_ID)) {
            return $next($request);
        }

        return redirect()->route('account.notice');
    }
}
