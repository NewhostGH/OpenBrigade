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

namespace App\Support;

use Illuminate\Support\Facades\Auth;

/**
 * Metadata + layout resolution for the custom error pages.
 *
 * @see config/error_pages.php
 * @see resources/views/errors
 */
class ErrorPage
{
    /**
     * Title / message / diagram-node metadata for a status code.
     *
     * @return array{title:string,message:string,node:string,relogin?:bool}
     */
    public static function meta(int $code): array
    {
        $meta = config("error_pages.codes.$code", config('error_pages.default'));
        $key = trans()->has("errors.$code.title") ? (string) $code : 'default';

        return $meta + ['title' => __("errors.$key.title"), 'message' => __("errors.$key.message")];
    }

    /**
     * Which Blade layout the error view should extend.
     *
     * The normal app shell stays visible for 4xx errors so the user keeps
     * their navigation: except when they must authenticate again (401, 419)
     * or are not logged in. Server-side failures (5xx) render standalone
     * because the shell itself may depend on the broken backend.
     */
    public static function layout(int $code): string
    {
        $meta = self::meta($code);
        $mustRelogin = $meta['relogin'] ?? false;

        if (Auth::check() && $code < 500 && ! $mustRelogin) {
            return 'layout.app';
        }

        return 'errors.standalone';
    }
}
