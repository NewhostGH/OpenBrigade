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
{{-- Members tray beside a whiteboard: magnets taken from here are copies. $tray, $can --}}
<aside class="ob-wb-tray" @if ($can) data-drop="{{ json_encode(['kind' => 'tray']) }}" @endif aria-label="{{ __('duty.board_tray') }}">
    <div class="ob-bh">{{ __('duty.board_tray') }}</div>
    @if ($can)@include('duty.partials.drop-here', ['label' => __('duty.board_tray')])@endif
    <input type="search" class="form-control form-control-sm" data-board-filter placeholder="{{ __('duty.board_tray_search') }}" aria-label="{{ __('duty.board_tray_search') }}">
    <div class="ob-wb-tray-list">
        @foreach ($tray as $m)
            @include('duty.partials.magnet', ['person' => ['id' => (int) $m->P_ID, 'name' => mb_strtoupper((string) $m->P_NOM) . ' ' . $m->P_PRENOM], 'from' => ['kind' => 'tray'], 'can' => $can])
        @endforeach
    </div>
</aside>
