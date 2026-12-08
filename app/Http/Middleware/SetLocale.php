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

namespace App\Http\Middleware;

use App\Services\PreferenceService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

/**
 * Picks the interface language of the request:
 *   1. the signed-in member's choice (Mes préférences ▸ Apparence),
 *   2. else the browser's preferred language among config('app.supported_locales'),
 *   3. else config('app.locale').
 */
class SetLocale
{
    public function __construct(private PreferenceService $prefs) {}

    public function handle(Request $request, Closure $next): Response
    {
        App::setLocale($this->resolve($request));

        return $next($request);
    }

    private function resolve(Request $request): string
    {
        $supported = array_values((array) config('app.supported_locales', [config('app.locale')]));
        $default = (string) config('app.locale');

        $id = $request->user()?->getAuthIdentifier();
        if (is_numeric($id) && ($chosen = $this->prefs->locale((int) $id)) !== null) {
            return $chosen;
        }

        if ($request->headers->has('Accept-Language')) {
            // The default first, so a browser that accepts neither language gets it.
            $offered = array_values(array_unique([$default, ...$supported]));
            $preferred = $request->getPreferredLanguage($offered);
            if (is_string($preferred)) {
                // getPreferredLanguage() may answer "en_GB" for "en-GB": keep the language.
                $language = strtolower(substr($preferred, 0, 2));
                if (in_array($language, $supported, true)) {
                    return $language;
                }
            }
        }

        return $default;
    }
}
