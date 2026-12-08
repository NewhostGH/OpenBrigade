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
{{-- Locate a member on request: the consent page of the message link (the token is the key). --}}
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-theme="transition" data-theme-pref="auto">
<head>
    @include('layout._theme')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('locate.page_title') }} | {{ config('app.name') }}</title>
    @vite('resources/css/app.css')
</head>
<body class="ob-login-body">
<main class="container py-4 ob-locate" style="max-width:640px;">
    <h1 class="h4 mb-3"><i class="fas fa-map-marker-alt me-2" aria-hidden="true"></i>{{ __('locate.page_title') }}</h1>

    <section class="ob-slip p-3 mb-3">
        <p class="mb-1 fw-semibold">{{ __('locate.page_ask', ['asker' => $asker]) }}</p>
        <p class="mb-1">{{ __('locate.page_window', ['from' => \Illuminate\Support\Carbon::parse($share->starts_at)->format('d/m/Y H:i'), 'to' => \Illuminate\Support\Carbon::parse($share->ends_at)->format('d/m/Y H:i')]) }}</p>
        @if ($share->reason)
            <p class="mb-1">{{ __('locate.page_reason', ['reason' => $share->reason]) }}</p>
        @endif
        <p class="mb-0 small text-muted">{{ __('locate.page_privacy') }}</p>
    </section>

    @php($over = \Illuminate\Support\Carbon::parse($share->ends_at)->isPast() || $share->state === 'expired')
    @if ($share->state === 'refused')
        <p class="alert alert-secondary">{{ __('locate.state_refused') }}</p>
    @elseif ($share->state === 'withdrawn')
        <p class="alert alert-secondary">{{ __('locate.state_withdrawn') }}</p>
    @elseif ($over)
        <p class="alert alert-secondary">{{ __('locate.state_expired') }}</p>
    @elseif ($share->state === 'asked')
        <form method="POST" action="{{ route('locate.answer', $token) }}" class="d-flex gap-2">
            @csrf
            <button type="submit" name="answer" value="accept" class="btn btn-primary">{{ __('locate.accept') }}</button>
            <button type="submit" name="answer" value="refuse" class="btn btn-outline-secondary">{{ __('locate.refuse') }}</button>
        </form>
    @endif

    @if ($share->state === 'accepted' && ! $over)
        <section class="ob-slip p-3 mb-3">
            <h2 class="h5">{{ __('locate.setup_title') }}</h2>
            <p class="small">{{ __('locate.setup_open_help') }}</p>
            <div class="d-flex flex-wrap align-items-center gap-3 mb-3">
                <a href="{{ $setup }}" class="btn btn-primary"><i class="fas fa-mobile-alt me-1" aria-hidden="true"></i>{{ __('locate.setup_open') }}</a>
                <img src="{{ $qr }}" alt="{{ __('locate.setup_qr') }}" width="180" height="180">
            </div>
            <p class="small mb-1">{{ __('locate.setup_manual') }}</p>
            <dl class="row small mb-0">
                <dt class="col-4">{{ __('locate.setup_mode') }}</dt><dd class="col-8">{{ __('locate.setup_mode_http') }}</dd>
                <dt class="col-4">{{ __('locate.setup_url') }}</dt><dd class="col-8"><code>{{ $endpoint }}</code></dd>
                <dt class="col-4">{{ __('locate.setup_user') }}</dt><dd class="col-8"><code>{{ $user }}</code></dd>
                <dt class="col-4">{{ __('locate.setup_password') }}</dt><dd class="col-8"><code>{{ $password }}</code></dd>
            </dl>
        </section>
    @endif

    @if (in_array($share->state, ['asked', 'accepted'], true) && ! $over)
        <form method="POST" action="{{ route('locate.answer', $token) }}">
            @csrf
            <button type="submit" name="answer" value="withdraw" class="btn btn-outline-danger btn-sm">
                <i class="fas fa-ban me-1" aria-hidden="true"></i>{{ __('locate.withdraw') }}
            </button>
        </form>
    @endif
</main>
</body>
</html>
