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
    ob-key-model: one of four car keys drawn in the corner of a key tag (decorative, tilted by CSS).
    0 remote with a blade · 1 flip key · 2 plain key with a plastic head · 3 smart-card fob without blade.

    Props
    ─────
    model  int  0-3 (anything else is taken modulo 4).
--}}
@props(['model' => 0])

<svg class="ob-key-model" viewBox="0 0 40 40" aria-hidden="true" focusable="false">
    @switch(((int) $model % 4 + 4) % 4)
        @case(1)
            <rect class="plastic" x="11" y="2" width="18" height="18" rx="9"/>
            <ellipse class="shine" cx="20" cy="11" rx="4.5" ry="3"/>
            <path class="metal" d="M18 20h4v15l-2 3-2-3zm4 17"/>
            <path class="notch" d="M22 25h-2v2h2zm0 5h-2v2h2z"/>
            @break
        @case(2)
            <rect class="plastic" x="10" y="2" width="20" height="14" rx="4"/>
            <circle class="hole" cx="20" cy="8" r="2.6"/>
            <rect class="plastic" x="16" y="16" width="8" height="5"/>
            <path class="metal" d="M18 21h4v16l-2 2-2-2z"/>
            <path class="notch" d="M22 25h-2v2h2zm0 5h-2v2h2z"/>
            @break
        @case(3)
            <rect class="plastic" x="8" y="2" width="24" height="31" rx="7"/>
            <circle class="hole" cx="20" cy="7" r="2"/>
            <rect class="shine" x="13" y="13" width="14" height="6" rx="3"/>
            <rect class="shine" x="13" y="22" width="14" height="6" rx="3"/>
            @break
        @default
            <rect class="plastic" x="9" y="2" width="22" height="23" rx="7"/>
            <circle class="shine" cx="20" cy="8" r="2.4"/>
            <circle class="shine" cx="15" cy="16" r="2.2"/>
            <circle class="shine" cx="25" cy="16" r="2.2"/>
            <path class="metal" d="M17.5 25h5v12l-2.5 2-2.5-2z"/>
            <path class="notch" d="M22.5 29h-2v2h2zm0 5h-2v2h2z"/>
    @endswitch
</svg>
