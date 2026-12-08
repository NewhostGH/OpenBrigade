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
    ob-info-banner: The administrator's login banner (LoginBannerService::visible()).

    Props
    ─────
    banner  array|null  ['text' => …, 'level' => info|warning]; renders nothing when null.

    Example
    ───────
    <x-ob-info-banner :banner="$loginBanner" class="mb-3" />
--}}
@props(['banner' => null])
@if (! empty($banner))
    @php($warning = $banner['level'] === 'warning')
    <div {{ $attributes->merge(['class' => 'alert '.($warning ? 'alert-warning' : 'alert-info').' d-flex gap-2']) }} role="status">
        <i class="fas {{ $warning ? 'fa-exclamation-triangle' : 'fa-info-circle' }} mt-1"></i>
        <div>{!! nl2br(e($banner['text'])) !!}</div>
    </div>
@endif
