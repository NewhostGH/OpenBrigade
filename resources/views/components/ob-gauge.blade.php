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
    ob-gauge: analog dial, needle from 0 to 100.

    Props
    ─────
    value   int       0-100 (clamped).
    text    string    Value shown under the dial, e.g. "72 %".
    label   string    What it measures.
--}}
@props(['value' => 0, 'text' => null, 'label' => null])

@php $v = max(0, min(100, (int) $value)); @endphp
<figure {{ $attributes->class(['ob-gauge-wrap m-0']) }}>
    <div class="ob-gauge" style="--v: {{ $v }}" role="meter" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $v }}" @if ($label) aria-label="{{ $label }}" @endif>
        <svg viewBox="0 0 200 120" aria-hidden="true">
            <path d="M 20 100 A 80 80 0 0 1 180 100" fill="none" stroke="currentColor" stroke-width="3"/>
            @for ($i = 0; $i <= 10; $i++)
                @php
                    $a = deg2rad(180 - $i * 18);
                    [$x1, $y1] = [100 + cos($a) * 80, 100 - sin($a) * 80];
                    [$x2, $y2] = [100 + cos($a) * ($i % 5 === 0 ? 66 : 72), 100 - sin($a) * ($i % 5 === 0 ? 66 : 72)];
                @endphp
                <line x1="{{ round($x1, 1) }}" y1="{{ round($y1, 1) }}" x2="{{ round($x2, 1) }}" y2="{{ round($y2, 1) }}" stroke="currentColor" stroke-width="{{ $i % 5 === 0 ? 3 : 1.5 }}"/>
            @endfor
            <g class="ob-gauge-needle">
                <line x1="100" y1="100" x2="100" y2="30" stroke="var(--ob-red-ink)" stroke-width="3" stroke-linecap="round"/>
            </g>
            <circle cx="100" cy="100" r="6" fill="currentColor"/>
        </svg>
        @if ($text !== null)
            <div class="ob-gauge-value">{{ $text }}</div>
        @endif
    </div>
    @if ($label)
        <figcaption class="ob-gauge-label">{{ $label }}</figcaption>
    @endif
</figure>
