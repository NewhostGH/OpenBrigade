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
{{-- One day of a member's month: a button per period (or a lock when absent, resting or working); read only when $readonly. --}}
@php
    $slots = $byPersonDate[$pid][$day['key']] ?? [];
@endphp
@foreach ($periods as $per)
    @php
        $on = in_array($per->DP_ID, $slots);
        $isBlocked = ! empty($blocked[$pid][$day['key']][$per->DP_ID]);
    @endphp
    @if ($day['isPast'] || ! empty($readonly))
        @if ($on)
            <span class="ob-av-badge" style="--slot-color:{{ $periodColor[$per->DP_ID] }}" title="{{ $per->DP_NAME }}"><x-ob-period-icon :code="$per->DP_CODE" /><span class="visually-hidden">{{ $per->DP_NAME }}</span></span>
        @endif
    @elseif ($isBlocked)
        <span class="ob-av-slot is-blocked" title="{{ __('availability.slot_blocked') }}"><i class="fas fa-lock" aria-hidden="true"></i><span class="visually-hidden">{{ __('availability.slot_blocked') }}</span></span>
    @else
        <button type="button" class="ob-av-slot {{ $on ? 'is-on' : '' }}" data-av-slot data-date="{{ $day['key'] }}" data-period="{{ $per->DP_ID }}"
                style="--slot-color:{{ $periodColor[$per->DP_ID] }}"
                title="{{ $per->DP_NAME }}" aria-label="{{ $per->DP_NAME }} · {{ $day['key'] }}"><x-ob-period-icon :code="$per->DP_CODE" /></button>
    @endif
@endforeach
