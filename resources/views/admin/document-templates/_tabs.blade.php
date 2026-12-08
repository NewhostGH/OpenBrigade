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
{{-- Paramétrage tab bar. $active: lists|conventions (Modèles de documents, diplomas included) --}}
<ul class="nav nav-tabs mx-3 mt-3">
    @if (auth()->user()->hasPermission(5))
        <li class="nav-item">
            <a class="nav-link {{ $active === 'lists' ? 'active' : '' }}" href="{{ route('admin.references') }}">
                <i class="fas fa-list-alt me-1" aria-hidden="true"></i>{{ __('convention.templates.tab_lists') }}
            </a>
        </li>
    @endif
    @if (auth()->user()->hasPermission(14) || auth()->user()->hasPermission(54))
        <li class="nav-item">
            <a class="nav-link {{ $active === 'conventions' ? 'active' : '' }}" href="{{ route('admin.document-templates.index') }}">
                <i class="fas fa-file-signature me-1" aria-hidden="true"></i>{{ __('convention.templates.tab_conventions') }}
            </a>
        </li>
    @endif
</ul>
