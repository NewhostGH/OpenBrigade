{{--
    OpenBrigade
    Copyright (C) 2026 Maximilian NEU

    This program is free software; you can redistribute it and/or modify
    it under the terms of the GNU General Public License as published by
    the Free Software Foundation; either version 2 of the License, or
    (at your option) any later version.

    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
    GNU General Public License for more details.

    You should have received a copy of the GNU General Public License
    along with this program; if not, see <https://www.gnu.org/licenses/>.
--}}
{{--
    Standalone shell for error pages shown OUTSIDE the app layout: 5xx
    failures, unauthenticated visitors, and re-login codes (401, 419).
    See App\Support\ErrorPage::layout(). Performs no DB access; degrades to
    unstyled HTML if the asset build is unavailable.
--}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-theme="transition" data-theme-pref="{{ $themePref ?? 'auto' }}">
<head>
    @include('layout._theme')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', config('app.name'))</title>
    @vite('resources/css/app.css')
</head>
<body class="ob-error-page">
    <main>@yield('content')</main>
</body>
</html>
