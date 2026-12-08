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
    ob-fieldset: printed-form group box, the legend sits on the frame (UI migration plan §3).

    Props
    ─────
    legend  string   Group title (from lang/fr).
    help    string   Optional line under the legend.
    Slot             The fields.
--}}

@props([
    'legend',
    'help' => null,
])

<fieldset {{ $attributes->merge(['class' => 'ob-fieldset']) }}>
    <legend>{{ $legend }}</legend>
    @if ($help)
        <p class="ob-fieldset-help">{{ $help }}</p>
    @endif
    {{ $slot }}
</fieldset>
