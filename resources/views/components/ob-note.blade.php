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
    ob-note: sticky note pinned on the page, for explanations (UI migration plan §2).

    Props
    ─────
    title   string|null   Bold first line.
    Slot                  The explanation.
--}}

@props(['title' => null])

<aside {{ $attributes->merge(['class' => 'ob-note']) }}>
    <i class="fas fa-thumbtack ob-note-pin" aria-hidden="true"></i>
    @if ($title)
        <p class="ob-note-title">{{ $title }}</p>
    @endif
    {{ $slot }}
</aside>
