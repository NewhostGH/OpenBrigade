<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" data-theme="transition" data-theme-pref="{{ $themePref ?? 'auto' }}">

<head>
    @include('layout._theme')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', config('app.name'))</title>

    {{-- Built frontend assets (managed via NPM + Vite) --}}
    @vite(['resources/css/app.css'])

    @stack('styles')
</head>

<body>

    {{-- No-JS notice (replaces legacy noscript.php). OpenBrigade relies on
         JavaScript for navigation, tables and forms; warn rather than break. --}}
    <noscript>
        <div class="ob-noscript">
            {{ __('layout.noscript') }}
        </div>
    </noscript>

    @auth
        @include('layout.navbar')
        @include('layout.sidebar')

        <div class="ob-space-left" id="ob-space-left">
            <x-ob-flash class="mx-3 mt-2"/>

            @yield('content')
        </div>
    @else
        @yield('content')
    @endauth

    {{-- Built frontend JS bundle (imports jQuery/bootstrap and app code) --}}
    @vite(['resources/js/app.js'])
    @stack('scripts')
</body>

</html>