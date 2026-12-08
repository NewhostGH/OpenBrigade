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
{{-- Monitoring tab bar. $active: logs|health|settings|connections --}}
<ul class="nav nav-tabs">
    @if (auth()->user()->hasPermission(49))
        @foreach ([['logs', 'stream', 'tab_logs'], ['health', 'heart-pulse', 'tab_health'], ['settings', 'sliders', 'tab_settings']] as [$id, $icon, $label])
            <li class="nav-item">
                <a class="nav-link {{ $active === $id ? 'active' : '' }}" href="{{ route('admin.monitoring', ['tab' => $id]) }}">
                    <i class="fas fa-{{ $icon }} me-1" aria-hidden="true"></i> {{ __('admin.monitoring.'.$label) }}
                </a>
            </li>
        @endforeach
    @endif
    @if (auth()->user()->hasPermission(20))
        <li class="nav-item">
            <a class="nav-link {{ $active === 'connected-users' ? 'active' : '' }}" href="{{ route('admin.monitoring', ['tab' => 'connected-users']) }}">
                <i class="fas fa-user-clock me-1" aria-hidden="true"></i> {{ __('admin.monitoring.tab_connections') }}
            </a>
        </li>
    @endif
</ul>
