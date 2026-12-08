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
    ob-flap: split-flap counter. Thousands are spaced; ob-objects.js flips the
    digits that change when data-value is updated.

    Props
    ─────
    value   int|string   The number.
    label   string|null  Read by screen readers (the digits are decorative).
--}}
@props(['value' => 0, 'label' => null])

@php $digits = number_format((int) $value, 0, '', ' '); @endphp
<span {{ $attributes->class(['ob-flap']) }} data-ob-flap data-value="{{ (int) $value }}" role="img" aria-label="{{ trim(($label ? $label.' : ' : '').$digits) }}">
    @foreach (mb_str_split($digits) as $char)
        <span @class(['ob-flap-gap' => $char === ' ']) aria-hidden="true">{{ $char === ' ' ? '' : $char }}</span>
    @endforeach
</span>
