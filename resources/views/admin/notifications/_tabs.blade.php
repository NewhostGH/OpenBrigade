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
{{-- Administration ▸ Notifications tab bar. $active: settings|notifications|templates|layout|queue --}}
<ul class="nav nav-tabs mx-3 mt-3">
    @foreach ([
        'settings' => 'sliders-h',
        'notifications' => 'bell',
        'templates' => 'file-alt',
        'layout' => 'paint-brush',
        'queue' => 'inbox',
    ] as $key => $icon)
        <li class="nav-item">
            <a class="nav-link {{ $active === $key ? 'active' : '' }}" href="{{ route('admin.notifications', ['tab' => $key]) }}">
                <i class="fas fa-{{ $icon }} me-1"></i>{{ __('notification.tab_'.$key) }}
            </a>
        </li>
    @endforeach
</ul>
