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

use App\Exceptions\UploadRejectedException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;

/**
 * Sentry / GlitchTip configuration.
 *
 * GlitchTip is Sentry-API compatible, so the official sentry/sentry-laravel SDK
 * reports to it unchanged: paste the GlitchTip project DSN in Administration ▸
 * Journal d'activité ▸ Paramètres (setting `obs_sentry_dsn`).
 *
 * Reporting is gated at runtime by the `obs_error_tracking` setting
 * (Administration ▸ Journal d'activité ▸ Paramètres): when it is off, or no DSN
 * is set, App\Providers\AppServiceProvider leaves the DSN empty so nothing is sent.
 */
return [

    'dsn' => null,

    // Set at boot to the installed version (App\Providers\AppServiceProvider).
    'release' => null,

    'environment' => env('APP_ENV', 'production'),

    // Capture the authenticated user's id/ip: never the request body by default.
    'send_default_pii' => false,

    // Performance tracing. Off by default (0.0); raise the sample rate to profile.
    'traces_sample_rate' => null,

    // Don't report the framework noise that is handled elsewhere / not actionable.
    'ignore_exceptions' => [
        AuthenticationException::class,
        AuthorizationException::class,
        HttpException::class,
        ValidationException::class,
        UploadRejectedException::class,
    ],

    'breadcrumbs' => [
        'logs' => true,
        'cache' => true,
        'sql_queries' => true,
        'sql_bindings' => false,
    ],

    'tracing' => [
        'queue_job_transactions' => false,
        'sql_queries' => true,
        'views' => true,
        'default_integrations' => true,
    ],
];
