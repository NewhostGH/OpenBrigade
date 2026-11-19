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
@php
    $status = $i->I_STATUS ?? 'ATT';
    $isPending = $status === 'ATT';
    $isActive = in_array($status, ['ATT', 'VAL'], true);
@endphp
<div class="d-flex gap-1 justify-content-end">
    @if($canManage && $isPending && ! ($isSelf ?? false))
        <form method="POST" action="{{ route('unavailability.decide', $i->I_CODE) }}">
            @csrf
            <button type="submit" name="decision" value="accept" class="btn btn-xs btn-success" title="{{ __('unavailability.accept') }}">
                <i class="fas fa-check"></i>
            </button>
        </form>
        <form method="POST" action="{{ route('unavailability.decide', $i->I_CODE) }}">
            @csrf
            <button type="submit" name="decision" value="reject" class="btn btn-xs btn-outline-danger" title="{{ __('unavailability.reject') }}">
                <i class="fas fa-times"></i>
            </button>
        </form>
    @endif
    @if(($canManage || $isSelf) && $isActive)
        <form method="POST" action="{{ route('unavailability.cancel', $i->I_CODE) }}"
              data-confirm="{{ __('unavailability.confirm_cancel') }}">
            @csrf
            <button type="submit" class="btn btn-xs btn-outline-secondary" title="{{ __('unavailability.cancel_absence') }}">
                <i class="fas fa-ban"></i>
            </button>
        </form>
    @endif
</div>
