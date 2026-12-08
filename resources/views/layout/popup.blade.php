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

{{-- Minimal chrome-less layout for content opened in a popup window. --}}
<body class="p-2">

    <x-ob-flash/>

    @yield('content')

    @vite(['resources/js/app.js'])
    @stack('scripts')
</body>

</html>
