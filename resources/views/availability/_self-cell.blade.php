{{-- One day of one's own month: a button per period (or a lock when absent, resting or working). --}}
@php
    $slots = $byPersonDate[$pid][$day['key']] ?? [];
@endphp
@foreach ($periods as $per)
    @php
        $on = in_array($per->DP_ID, $slots);
        $isBlocked = ! empty($blocked[$pid][$day['key']][$per->DP_ID]);
    @endphp
    @if ($day['isPast'])
        @if ($on)
            <span class="ob-av-badge" style="--slot-color:{{ $periodColor[$per->DP_ID] ?? '#64748b' }}" title="{{ $per->DP_NAME }}"><x-ob-period-icon :code="$per->DP_CODE" /><span class="visually-hidden">{{ $per->DP_NAME }}</span></span>
        @endif
    @elseif ($isBlocked)
        <span class="ob-av-slot is-blocked" title="{{ __('availability.slot_blocked') }}"><i class="fas fa-lock" aria-hidden="true"></i><span class="visually-hidden">{{ __('availability.slot_blocked') }}</span></span>
    @else
        <button type="button" class="ob-av-slot {{ $on ? 'is-on' : '' }}" data-av-slot data-date="{{ $day['key'] }}" data-period="{{ $per->DP_ID }}"
                style="--slot-color:{{ $periodColor[$per->DP_ID] ?? '#64748b' }}"
                title="{{ $per->DP_NAME }}" aria-label="{{ $per->DP_NAME }} · {{ $day['key'] }}"><x-ob-period-icon :code="$per->DP_CODE" /></button>
    @endif
@endforeach
