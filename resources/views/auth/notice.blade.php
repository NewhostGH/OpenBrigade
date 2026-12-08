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
<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}" data-theme="transition" data-theme-pref="{{ $themePref ?? 'auto' }}">

<head>
    @include('layout._theme')
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __('auth_views.notice_page_title') }} | {{ config('app.name') }}</title>
    @vite('resources/css/app.css')
</head>

<body>
<div class="ob-charter-shell">
<div class="ob-charter-wrap">

    <div class="text-center mb-4">
        <img class="ob-logo" src="{{ asset('images/logo.svg') }}" alt="{{ config('app.name') }}"
             style="max-height:64px; max-width:80%;" onerror="this.style.display='none'">
    </div>

    <x-ob-card :title="__('auth_views.notice_section_title')" icon="bullhorn">
        <x-ob-info-banner :banner="$banner" class="mb-3" />

        @if ($readAt)
            <p class="text-muted mb-3" style="font-size:var(--font-size-sm);">
                <i class="fas fa-check-circle me-1"></i>
                {{ __('auth_views.notice_read_on', ['date' => \Carbon\Carbon::parse($readAt)->format(__('common.datetime_at'))]) }}
            </p>
            <a href="{{ route('dashboard') }}" class="btn btn-primary">
                <i class="fas fa-home me-1"></i> {{ __('auth_views.charter_back_dashboard') }}
            </a>
        @else
            <form method="POST" action="{{ route('account.notice.accept') }}">
                @csrf
                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-check me-1"></i> {{ __('auth_views.notice_btn_read') }}
                </button>
            </form>
        @endif
    </x-ob-card>

    <div class="text-center mt-3" style="font-size:var(--font-size-xs); color:var(--ob-muted);">
        {{ config('app.name') }}
    </div>

</div>
</div>
</body>
</html>
