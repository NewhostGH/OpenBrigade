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
    ob-pagebar: the page's first row (UI migration plan §2). The breadcrumb names
    the page (no duplicate title); page commands sit on the same row.

    Props
    ─────
    items   array   Breadcrumb steps after the home icon:
                    [['label' => 'Personnel', 'url' => route('personnel.index')], ['label' => 'Jean Dupont']]
                    The last step is the current page (no link). Optional 'icon' (FA classes).
    Slot            Page commands (buttons, dropdowns). The window button joins them.
--}}

@props([
    'items' => [],
])

<div {{ $attributes->merge(['class' => 'ob-pagebar noprint']) }}>
    <nav class="ob-breadcrumb" aria-label="{{ __('components.breadcrumb_nav_label') }}">
        <span class="ob-breadcrumb-item">
            <a href="{{ route('dashboard') }}" title="{{ __('components.breadcrumb_home_title') }}" aria-label="{{ __('components.breadcrumb_home_title') }}">
                <i class="fas fa-home" aria-hidden="true"></i>
            </a>
        </span>
        @foreach ($items as $item)
            <i class="fas fa-chevron-right ob-breadcrumb-sep" aria-hidden="true"></i>
            <span class="ob-breadcrumb-item {{ $loop->last ? 'ob-breadcrumb-current' : '' }}" @if ($loop->last) aria-current="page" @endif>
                @if (! $loop->last && ! empty($item['url']))
                    <a href="{{ $item['url'] }}">@if (! empty($item['icon']))<i class="{{ $item['icon'] }} me-1" aria-hidden="true"></i>@endif{{ $item['label'] }}</a>
                @else
                    @if (! empty($item['icon']))<i class="{{ $item['icon'] }} me-1" aria-hidden="true"></i>@endif{{ $item['label'] }}
                @endif
            </span>
        @endforeach
    </nav>
    <div class="ob-pagebar-actions">{{ $slot }}</div>
</div>
