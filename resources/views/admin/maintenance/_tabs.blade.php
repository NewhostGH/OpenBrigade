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
<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link {{ $active === 'general' ? 'active' : '' }}" href="{{ route('admin.maintenance', ['tab' => 'general']) }}">
            <i class="fas fa-tools me-1"></i> {{ __('nav.items.maintenance') }}
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $active === 'backup' ? 'active' : '' }}" href="{{ route('admin.maintenance', ['tab' => 'backup']) }}">
            <i class="fas fa-database me-1"></i> {{ __('nav.items.backup') }}
        </a>
    </li>
</ul>
