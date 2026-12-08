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
{{-- Tableau de garde: one URL per tab (UI migration plan §4). Garde du jour is its own page. --}}
<ul class="nav nav-tabs mb-3 noprint">
    @foreach ([
        ['duty.day', 'chalkboard', __('duty.tab_day'), 61],
        ['duty.index', 'calendar-week', __('duty.tab_week'), 61],
        ['duty.on-call', 'calendar-alt', __('duty.tab_month'), 52],
        ['duty.roster', 'th', __('duty.tab_roster'), 61],
    ] as [$route, $icon, $label, $permission])
        @if (auth()->user()?->hasPermission($permission))
            @php($here = request()->routeIs($route) || ($route === 'duty.on-call' && request()->routeIs('duty.on-call.*')))
            <li class="nav-item">
                <a class="nav-link {{ $here ? 'active' : '' }}" href="{{ route($route) }}" @if ($here) aria-current="page" @endif>
                    <i class="fas fa-{{ $icon }} me-1" aria-hidden="true"></i>{{ $label }}
                </a>
            </li>
        @endif
    @endforeach
</ul>
