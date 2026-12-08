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
    ob-team-switch: « Moi / Mon équipe » on the Mon planning pages (UI plan item 4).
    Shown only to managers; keeps the other query parameters (week, month, section).

    Props
    ─────
    team    bool   The page shows the team.
--}}
@props(['team' => false])

<nav class="nav nav-tabs" aria-label="{{ __('components.team_switch_label') }}">
    <a href="{{ request()->fullUrlWithQuery(['view' => 'me']) }}" class="nav-link {{ $team ? '' : 'active' }}" @unless ($team) aria-current="page" @endunless>
        <i class="fas fa-user me-1" aria-hidden="true"></i>{{ __('components.team_switch_me') }}
    </a>
    <a href="{{ request()->fullUrlWithQuery(['view' => 'team']) }}" class="nav-link {{ $team ? 'active' : '' }}" @if ($team) aria-current="page" @endif>
        <i class="fas fa-users me-1" aria-hidden="true"></i>{{ __('components.team_switch_team') }}
    </a>
</nav>
