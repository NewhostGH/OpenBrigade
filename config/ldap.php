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
| LDAP directories are set in Administration ▸ Sécurité ▸ LDAP (table ldap_domains):
| App\Services\Auth\LdapAuthService registers one connection per enabled domain at
| login. This file only holds the LdapRecord package defaults.
*/

return [

    'default' => 'default',

    'connections' => [],

    'logging' => [
        'enabled' => true,
        'channel' => 'stack',
        'level' => 'info',
    ],

    'cache' => [
        'enabled' => false,
        'driver' => env('CACHE_STORE', 'file'),
    ],

];
