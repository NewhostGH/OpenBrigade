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

use App\Services\FeatureService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Gates a tab or a dialog behind a feature (`feature:<key>` in routes/redirects.php or a
 * form modal). Whole routes are gated from config/features.php by GateFeatureRoutes.
 * A disabled feature answers 404; unknown keys count as enabled.
 */
class RequireFeature
{
    public function __construct(private readonly FeatureService $features) {}

    public function handle(Request $request, Closure $next, string $key): Response
    {
        abort_unless($this->features->isEnabled($key), 404);

        return $next($request);
    }
}
