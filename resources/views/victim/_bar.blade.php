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
{{-- Top bar of a victim / centre / intervention page: « Retour » first, then the page's header. --}}
@props(['title', 'icon', 'url'])
<div class="ob-widget-card mx-3 mt-3 noprint">
    <div class="ob-widget-card-header">
        <a href="{{ $url }}" class="btn btn-sm btn-outline-secondary me-2"><i class="fas fa-arrow-left me-1" aria-hidden="true"></i>{{ __('common.back') }}</a>
        <div class="ob-widget-card-title"><i class="fas fa-{{ $icon }}" aria-hidden="true"></i> {{ $title }}</div>
    </div>
</div>
