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

return [

    /*
    |--------------------------------------------------------------------------
    | Default SMS Driver
    |--------------------------------------------------------------------------
    |
    | The provider-agnostic SMS layer (see App\Services\Sms) resolves one of the
    | drivers below. "log" writes to the log (dev-safe, sends nothing), "null"
    | silently discards, and the rest talk to a real gateway. The provider and
    | its credentials are set in the interface (App\Services\SmsSettingService);
    | the values below are the defaults. See docs/admin/sms.md.
    |
    | Supported: "log", "null", "smsgatewayme", "smsmode", "clickatell",
    |            "smseagle", "http"
    |
    */

    'driver' => 'log',

    /*
    |--------------------------------------------------------------------------
    | Default Sender
    |--------------------------------------------------------------------------
    |
    | The sender id / originator shown to recipients, where the provider allows
    | it. Alphanumeric sender ids are not supported by every gateway or country.
    |
    */

    'from' => 'OpenBrigade',

    /*
    |--------------------------------------------------------------------------
    | Driver Configurations
    |--------------------------------------------------------------------------
    */

    'drivers' => [

        'smsgatewayme' => [
            'token' => null,
            'device_id' => null,
            'endpoint' => 'https://smsgateway.me/api/v4',
        ],

        'smsmode' => [
            'api_key' => null,
            'endpoint' => 'https://rest.smsmode.com',
        ],

        'clickatell' => [
            'api_key' => null,
            'endpoint' => 'https://platform.clickatell.com',
        ],

        'smseagle' => [
            'host' => null,
            'token' => null,
        ],

        // Generic gateway: URL template with {to} {message} {from} {token}.
        'http' => [
            'url' => null,
            'method' => 'GET',
            'token' => null,
        ],

    ],

];
