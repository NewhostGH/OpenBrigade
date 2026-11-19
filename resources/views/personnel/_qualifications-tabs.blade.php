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
<ul class="nav nav-tabs mx-3 mt-3 noprint">
    <li class="nav-item">
        <a class="nav-link {{ $active === 'list' ? 'active' : '' }}" href="{{ route('personnel.qualifications', ['tab' => 'list']) }}">
            <i class="fas fa-list me-1"></i>{{ __('personnel.qual_tab_list') }}
        </a>
    </li>
    @if ($canBulk)
        <li class="nav-item">
            <a class="nav-link {{ $active === 'bulk' ? 'active' : '' }}" href="{{ route('personnel.qualifications', ['tab' => 'bulk']) }}">
                <i class="fas fa-user-check me-1"></i>{{ __('personnel.qual_tab_bulk') }}
            </a>
        </li>
    @endif
</ul>
