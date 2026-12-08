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

/*
|--------------------------------------------------------------------------
| Error / status page metadata
|--------------------------------------------------------------------------
|
| Drives the custom error views (resources/views/errors/*). Each entry maps
| an HTTP status code to the node of the
| client → réseau → serveur diagram that is "at fault" (client | network |
| server). `relogin` marks codes after which the user must authenticate
| again, so the page is shown standalone (outside the app shell) even when
| the rest of the 4xx family keeps the normal layout.
| Titles and messages live in lang/fr/errors.php (`errors.<code>.title|message`).
|
*/

return [

    // Fallback when a rendered code is not listed below.
    'default' => [
        'node' => 'server',
    ],

    'codes' => [

        // ── 4xx : client side ───────────────────────────────────────────
        400 => ['node' => 'client'],
        401 => ['node' => 'client', 'relogin' => true],
        403 => ['node' => 'client'],
        404 => ['node' => 'client'],
        405 => ['node' => 'client'],
        407 => ['node' => 'network'],
        408 => ['node' => 'client'],
        409 => ['node' => 'client'],
        410 => ['node' => 'client'],
        411 => ['node' => 'client'],
        412 => ['node' => 'client'],
        413 => ['node' => 'client'],
        416 => ['node' => 'client'],
        424 => ['node' => 'server'], // a plugin failed: the app itself is fine
        418 => ['node' => 'client'],
        419 => ['node' => 'client', 'relogin' => true],
        429 => ['node' => 'client'],

        // ── 5xx : server / network side ─────────────────────────────────
        500 => ['node' => 'server'],
        502 => ['node' => 'network'],
        503 => ['node' => 'server'],
        504 => ['node' => 'network'],
        505 => ['node' => 'server'],
    ],
];
