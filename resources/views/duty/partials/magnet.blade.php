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
    One name magnet of a duty board.
    $person ['id', 'name' => 'NOM Prénom'] · $from place it sits on (DutyBoardController kinds)
    $can   whether the viewer may move it · $role optional role printed above the name
--}}
@php
    $parts = preg_split('/\s+/u', trim($person['name']));
    $first = count($parts) > 1 ? array_pop($parts) : '';
    $short = ($first !== '' ? mb_substr($first, 0, 1).'. ' : '').implode(' ', $parts);
    $label = ($role ?? null) ? $role.' · '.$person['name'] : $person['name'];
@endphp
@if ($can)
    <button type="button" class="ob-magnet" draggable="true" data-person="{{ $person['id'] }}" data-from="{{ json_encode($from) }}"
            title="{{ $label }}">@if ($role ?? null)<span class="ob-magnet-role">{{ $role }}</span>@endif<span class="ob-magnet-name">{{ $short }}</span><span class="visually-hidden"> ({{ $person['name'] }})</span></button>
@else
    <span class="ob-magnet ob-magnet-fixed" title="{{ $label }}">@if ($role ?? null)<span class="ob-magnet-role">{{ $role }}</span>@endif<span class="ob-magnet-name">{{ $short }}</span></span>
@endif
