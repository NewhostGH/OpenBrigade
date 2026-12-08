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
    | HTTP error pages
    |--------------------------------------------------------------------------
    |
    | Titles and messages for each HTTP code, plus the action button labels
    | and the connection diagram labels. Keys are grouped by code.
    |
    */

    // ── Generic fallback ────────────────────────────────────────────────────
    'default' => [
        'title' => 'Something went wrong',
        'message' => 'An unexpected error occurred. Try again or contact your administrator.',
    ],

    // ── 4xx: client side ───────────────────────────────────────────────────
    '400' => [
        'title' => 'Bad request',
        'message' => 'The server could not understand the request because of invalid syntax.',
    ],
    '401' => [
        'title' => 'Authentication required',
        'message' => 'You must sign in to access this page.',
    ],
    '403' => [
        'title' => 'Access denied',
        'message' => 'You do not have the permissions needed to access this page. Contact your administrator if you think this is a mistake.',
    ],
    '404' => [
        'title' => 'Page not found',
        'message' => 'The requested page does not exist or has been moved.',
    ],
    '405' => [
        'title' => 'Method not allowed',
        'message' => 'The HTTP method used is not allowed for this resource.',
    ],
    '407' => [
        'title' => 'Proxy authentication required',
        'message' => 'The network proxy requires authentication before continuing.',
    ],
    '408' => [
        'title' => 'Request timeout',
        'message' => 'The server took too long to receive the request. Try again.',
    ],
    '409' => [
        'title' => 'Conflict',
        'message' => 'The request conflicts with the current state of the resource.',
    ],
    '410' => [
        'title' => 'Resource deleted',
        'message' => 'This resource is no longer available and has been permanently deleted.',
    ],
    '411' => [
        'title' => 'Length required',
        'message' => 'The server requires the Content-Length header to process the request.',
    ],
    '412' => [
        'title' => 'Precondition failed',
        'message' => 'A precondition given in the request is not met.',
    ],
    '413' => [
        'title' => 'Content too large',
        'message' => 'The content sent exceeds the maximum allowed size.',
    ],
    '416' => [
        'title' => 'Range not satisfiable',
        'message' => 'The requested range cannot be provided for this resource.',
    ],
    '424' => [
        'title' => 'This module hit an error',
        'message' => 'An add-on module (plugin) could not display this page. The rest of the application works: the error is logged. Report it to your administrator or disable the module in Administration ▸ Plugins.',
    ],
    '418' => [
        'title' => 'I’m a teapot',
        'message' => 'This server refuses to brew coffee: it is, by nature, a teapot.',
    ],
    '419' => [
        'title' => 'Session expired',
        'message' => 'Your session expired for security reasons. Reload the page or sign in again.',
    ],
    '429' => [
        'title' => 'Too many requests',
        'message' => 'You made too many requests in a short time. Wait a moment before trying again.',
    ],

    // ── 5xx: server / network side ─────────────────────────────────────────
    '500' => [
        'title' => 'Internal error',
        'message' => 'An unexpected error occurred on our side. The technical team has been notified. Try again in a few moments.',
    ],
    '502' => [
        'title' => 'Bad gateway',
        'message' => 'The server received an invalid response from an upstream service.',
    ],
    '503' => [
        'title' => 'Service unavailable',
        'message' => 'The application is temporarily unavailable (maintenance or overload). Thanks for your patience, the service will be restored shortly.',
    ],
    '504' => [
        'title' => 'Gateway timeout',
        'message' => 'An upstream service did not respond in time.',
    ],
    '505' => [
        'title' => 'HTTP version not supported',
        'message' => 'The server does not support the HTTP protocol version used.',
    ],

    // ── Action buttons ──────────────────────────────────────────────────────
    'btn_login' => 'Sign in',
    'btn_home' => 'Home',
    'btn_retry' => 'Try again',
    'btn_reload' => 'Reload page',
    'btn_back_home' => 'Back to home',
    'btn_prev_page' => 'Previous page',

    // ── Connection diagram (SVG) ────────────────────────────────────────────
    'diagram_aria' => 'Client, network, server connection diagram: failure point highlighted',
    'diagram_client' => 'Client',
    'diagram_network' => 'Network',
    'diagram_server' => 'Server',

];
