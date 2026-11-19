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
    ob-period-icon: the icon of a part of the day, shared by Disponibilités and Repos.

    Props
    ─────
    code   string   Period code (M, AM, S, N) or 'J' (day rest) / 'N' (night rest).
    Slot            none. Unknown codes fall back to the code's first letter.
--}}
@props(['code'])

@php
    $icon = ['M' => 'cloud-sun', 'AM' => 'sun', 'J' => 'sun', 'S' => 'cloud-moon', 'N' => 'moon'][strtoupper((string) $code)] ?? null;
@endphp
@if ($icon)
    <i class="fas fa-{{ $icon }} ob-period-icon" aria-hidden="true"></i>
@else
    <span class="ob-period-icon" aria-hidden="true">{{ mb_substr((string) $code, 0, 1) }}</span>
@endif
