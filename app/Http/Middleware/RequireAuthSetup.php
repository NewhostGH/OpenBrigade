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
use App\Services\PasswordPolicyService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Symfony\Component\HttpFoundation\Response;

/**
 * Blocks authenticated users from navigating the app until they have:
 *   1. A non-expired password (P_MDP_EXPIRY in the past → redirect to password tab)
 *   2. TOTP enrolled when their group policy requires it (redirect to 2FA tab)
 *
 * The authentication page itself and its form-action routes are whitelisted
 * so the gate can never cause an infinite redirect loop.
 */
class RequireAuthSetup
{
    /** Also honoured by RequireSetup, so the two gates can never ping-pong. */
    public const ALLOWED_ROUTES = [
        'account.password.update',
        'totp.confirm',
        'totp.codes.regenerate',
        'totp.disable',
        'account.charter',
        'account.charter.accept',
        'account.charter.reject',
        'logout',
    ];

    /** Whitelisted routes, plus the Sécurité tab of one's own preferences (UI plan D1.3). */
    public static function allows(Request $request): bool
    {
        $route = $request->route();
        if (in_array($route?->getName(), self::ALLOWED_ROUTES, true)) {
            return true;
        }
        if ($route?->getName() !== 'personnel.preferences' || $request->query('tab') !== 'security') {
            return false;
        }
        $target = $route->parameter('personnel');
        $targetId = is_object($target) ? (int) $target->getKey() : (int) $target;

        return $targetId === (int) $request->user()?->getAuthIdentifier();
    }

    public function handle(Request $request, Closure $next): Response
    {
        /** @var User|null $user */
        $user = $request->user();

        if ($user === null) {
            return $next($request);
        }

        if (self::allows($request)) {
            return $next($request);
        }

        try {
            if ($this->isPasswordExpired($user)) {
                return redirect()->route('personnel.preferences', ['personnel' => $user->P_ID, 'tab' => 'security', 'expired' => 1])
                    ->with('warning', __('Votre mot de passe a expiré. Veuillez en choisir un nouveau.'));
            }
        } catch (\Throwable) {
            // Fail open on DB errors so a schema issue doesn't lock everyone out.
        }

        try {
            $policy = app(PasswordPolicyService::class)->policyForUser($user);
            if (! empty($policy['require_2fa']) && ! $user->hasEnabledTwoFactorAuthentication()) {
                return redirect()->route('personnel.preferences', ['personnel' => $user->P_ID, 'tab' => 'security', 'part' => '2fa'])
                    ->with('warning', __('Votre groupe requiert la double authentification. Veuillez configurer votre application TOTP.'));
            }
        } catch (\Throwable) {
            // Fail open.
        }

        return $next($request);
    }

    private function isPasswordExpired(User $user): bool
    {
        $expiry = $user->P_MDP_EXPIRY;
        if ($expiry === null || $expiry === '') {
            return false;
        }

        return Carbon::parse($expiry)->startOfDay()->lte(now()->startOfDay());
    }
}
