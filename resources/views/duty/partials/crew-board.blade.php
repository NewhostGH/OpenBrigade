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
    Crew board of one garde shift (DutyBoardService::day() entry $b): vehicle
    columns, one row per post, the people present without a seat, then the
    astreinte band. Each move is saved at once (ob-board.js).
--}}
@php
    $cols = count($b['vehicles']);
    $pool = ['kind' => 'pool', 'code' => $b['code'], 'shift' => $b['shift']];
    $span = __('duty.board_shift') . ' ' . \App\Support\Typography::range($b['start']->format('H:i'), $b['end']->format('H:i'));
@endphp
<x-ob-board :title="$b['type'] . ' · ' . \App\Support\Typography::range($b['start']->format('H:i'), $b['end']->format('H:i'))"
            :hint="($b['canSeat'] || $b['canOnCall']) ? __('duty.board_hint_drag') : null"
            data-ob-board="{{ route('duty.board.move') }}" data-failed="{{ __('duty.board_failed') }}">
    <x-slot:actions>
        @unless ($b['published'])<span class="ob-badge ob-badge-archive">{{ __('duty.board_hidden') }}</span>@endunless
        <span class="ob-board-count" title="{{ __('duty.board_staffed') }}">{{ __('duty.roster_staffing', ['filled' => $b['filled'], 'required' => $b['required'] ?: '-']) }}</span>
        <a href="{{ route('event.show', $b['code']) }}" class="btn btn-sm btn-light"><i class="fas fa-folder-open me-1" aria-hidden="true"></i>{{ __('duty.board_open_dossier') }}</a>
    </x-slot:actions>
    @if ($cols > 1)
        <div class="ob-crew-pick" role="group" aria-label="{{ __('duty.board_vehicle_pick') }}">
            @foreach ($b['vehicles'] as $i => $v)
                <button type="button" class="btn btn-sm {{ $i === 0 ? 'active' : '' }}" data-show="{{ $i }}" aria-pressed="{{ $i === 0 ? 'true' : 'false' }}">{{ $v['name'] }}</button>
            @endforeach
        </div>
    @endif
    <div class="ob-board-grid" style="--cols: {{ max(1, $cols) }}; --rows: {{ max(1, count($b['rows'])) }}">
        <div class="ob-bh">{{ __('duty.board_post') }}</div>
        @foreach ($b['vehicles'] as $i => $v)
            <div class="ob-bh {{ $i ? 'ob-off' : '' }}" data-col="{{ $i }}">{{ $v['name'] }}
                <span class="ob-dot {{ $v['armed'] ? 'ob-dot-ok' : '' }}" data-crew-dot="{{ $i }}" data-armed="{{ __('duty.board_armed') }}" data-incomplete="{{ __('duty.board_incomplete') }}">{{ $v['armed'] ? __('duty.board_armed') : __('duty.board_incomplete') }}</span>
            </div>
        @endforeach
        <div class="ob-bh ob-pool-head">{{ __('duty.board_pool') }}</div>
        <div class="ob-pool" role="group" @if ($b['canSeat']) data-drop="{{ json_encode($pool) }}" @endif aria-label="{{ __('duty.board_pool') }}">
            @if ($b['canSeat'])@include('duty.partials.drop-here', ['label' => __('duty.board_pool')])@endif
            @foreach ($b['pool'] as $p)
                @include('duty.partials.magnet', ['person' => $p, 'from' => $pool, 'can' => $b['canSeat']])
            @endforeach
        </div>
        @forelse ($b['rows'] as $row)
            <div class="ob-br {{ $row['seats'][0] === null ? 'ob-off' : '' }}" data-cols="{{ collect($row['seats'])->filter()->keys()->implode(' ') }}">{{ $row['label'] }}</div>
            @foreach ($row['seats'] as $i => $seat)
                @if ($seat === null)
                    <div class="ob-na {{ $i ? 'ob-off' : '' }}" data-col="{{ $i }}" aria-hidden="true"></div>
                @else
                    @php($place = ['kind' => 'seat', 'code' => $b['code'], 'shift' => $b['shift'], 'vehicle' => $b['vehicles'][$i]['id'], 'role' => $seat['role']])
                    <div class="ob-slot {{ $i ? 'ob-off' : '' }}" data-col="{{ $i }}" data-crew="{{ $i }}"
                         @if ($b['canSeat']) data-drop="{{ json_encode($place) }}" data-accepts="{{ implode(' ', $seat['accepts']) }}" @endif role="group"
                         aria-label="{{ $b['vehicles'][$i]['name'] }} · {{ $row['label'] }}">
                        @if ($b['canSeat'])@include('duty.partials.drop-here', ['label' => $b['vehicles'][$i]['name'] . ' · ' . $row['label']])@endif
                        @if ($seat['holder'])
                            @include('duty.partials.magnet', ['person' => $seat['holder'], 'from' => $place, 'can' => $b['canSeat']])
                        @endif
                    </div>
                @endif
            @endforeach
        @empty
            <div class="ob-br ob-board-note">{{ __('duty.board_no_vehicle') }}</div>
        @endforelse

        <div class="ob-br ob-band-label">{{ __('duty.board_on_call') }}</div>
        <div class="ob-band">
            @foreach ($b['onCall'] as $a)
                @php($place = ['kind' => 'oncall', 'id' => $a['id']])
                <div class="ob-slot ob-band-slot" @if ($b['canOnCall']) data-drop="{{ json_encode($place) }}" @endif role="group" aria-label="{{ __('duty.board_on_call') }} · {{ $a['role'] }}">
                    @if ($b['canOnCall'])@include('duty.partials.drop-here', ['label' => __('duty.board_on_call') . ' · ' . $a['role']])@endif
                    <span class="ob-band-role">{{ $a['role'] }}</span>
                    @include('duty.partials.magnet', ['person' => $a['person'], 'from' => $place, 'can' => $b['canOnCall']])
                </div>
            @endforeach
            @if ($b['canOnCall'] && $roles->isNotEmpty())
                @php($place = ['kind' => 'oncall-new', 'section' => $b['section'], 'start' => $b['start']->toDateTimeString(), 'end' => $b['end']->toDateTimeString()])
                <div class="ob-slot ob-band-slot ob-band-new" data-drop="{{ json_encode($place) }}" role="group" aria-label="{{ __('duty.board_on_call_add') }} · {{ $span }}">
                    @include('duty.partials.drop-here', ['label' => __('duty.board_on_call_add')])
                    <select class="form-select form-select-sm" data-board-role aria-label="{{ __('duty.board_on_call_role') }}">
                        @foreach ($roles as $id => $name)
                            <option value="{{ $id }}">{{ $name }}</option>
                        @endforeach
                    </select>
                    <span class="ob-band-role"><i class="fas fa-plus me-1" aria-hidden="true"></i>{{ __('duty.board_on_call_add') }}</span>
                </div>
            @endif
        </div>
    </div>
</x-ob-board>
