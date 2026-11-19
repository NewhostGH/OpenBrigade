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
@extends('layout.app')

@section('title', vocab('duty_board') . ' · ' . __('duty.tab_week') . ' | ' . config('app.name'))

@section('content')
@php
    $sunday = $monday->addDays(6);
    $canStaff = collect($board['days'])->flatMap(fn ($d) => collect($d['cells'])->flatten(1))->contains(fn ($c) => $c['canStaff']);
    $canMove = $canStaff || $canOnCall;
@endphp
<div class="mx-2 mx-sm-3 mt-3">
<x-ob-pagebar :items="[['label' => __('nav.groups.operations')], ['label' => vocab('duty_board'), 'url' => route('duty.index')], ['label' => __('duty.tab_week')]]">
    <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('duty.tab_week') }}">
        <a href="{{ route('duty.index', ['week' => $weekOffset - 1]) }}" class="btn btn-light" title="{{ __('duty.prev_week') }}" aria-label="{{ __('duty.prev_week') }}"><i class="fas fa-chevron-left" aria-hidden="true"></i></a>
        <a href="{{ route('duty.index') }}" class="btn btn-light ob-pagebar-date" title="{{ __('duty.current_week') }}">{{ __('duty.week_label', ['from' => $monday->translatedFormat('j M'), 'to' => $sunday->translatedFormat('j M Y')]) }}</a>
        <a href="{{ route('duty.index', ['week' => $weekOffset + 1]) }}" class="btn btn-light" title="{{ __('duty.next_week') }}" aria-label="{{ __('duty.next_week') }}"><i class="fas fa-chevron-right" aria-hidden="true"></i></a>
    </div>
</x-ob-pagebar>

@include('duty._tabs')

<x-ob-board :title="__('duty.week_label', ['from' => $monday->translatedFormat('j M'), 'to' => $sunday->translatedFormat('j M Y')])"
            :hint="$canMove ? __('duty.board_hint_week') : null"
            class="ob-wb" data-ob-board="{{ route('duty.board.move') }}" data-failed="{{ __('duty.board_failed') }}">
    @if ($canOnCall && $roles->isNotEmpty())
        <x-slot:actions>
            <label class="ob-board-hint" for="wbRole">{{ __('duty.board_on_call_role') }}</label>
            <select id="wbRole" class="form-select form-select-sm w-auto" data-board-role>
                @foreach ($roles as $id => $name)<option value="{{ $id }}">{{ $name }}</option>@endforeach
            </select>
        </x-slot:actions>
    @endif
    <div class="ob-wb-layout">
        <div class="ob-wb-grid" style="--cols: {{ count($board['columns']) + 1 }}">
            <div class="ob-bh">{{ __('duty.board_date') }}</div>
            @foreach ($board['columns'] as $c)
                <div class="ob-bh"><i class="fas fa-{{ $c['shift'] === 2 ? 'moon' : 'sun' }}" aria-hidden="true"></i> {{ $c['label'] }}</div>
            @endforeach
            <div class="ob-bh">{{ __('duty.board_on_call') }}</div>
            @foreach ($board['days'] as $d)
                <div class="ob-br {{ $d['today'] ? 'ob-today' : '' }}">
                    <a href="{{ route('duty.day', ['date' => $d['date']->toDateString()]) }}" title="{{ __('duty.board_open_day', ['date' => $d['date']->translatedFormat('l j F')]) }}">{{ ucfirst($d['date']->translatedFormat('D j')) }}</a>
                </div>
                @foreach ($d['cells'] as $cell)
                    @if ($cell === [])
                        <div class="ob-na" aria-hidden="true"></div>
                    @else
                        <div class="ob-wb-cell">
                            @foreach ($cell as $s)
                                @php($place = ['kind' => 'shift', 'code' => $s['code'], 'shift' => $s['shift']])
                                @php($short = $s['required'] > 0 && $s['filled'] < $s['required'])
                                <div class="ob-slot ob-wb-shift" @if ($s['canStaff']) data-drop="{{ json_encode($place) }}" @endif role="group"
                                     aria-label="{{ $d['date']->translatedFormat('l j') }} · {{ $s['type'] }} · {{ __($s['shift'] === 2 ? 'duty.roster_night' : 'duty.roster_day') }}">
                                    @if ($s['canStaff'])@include('duty.partials.drop-here', ['label' => $d['date']->translatedFormat('l j') . ' · ' . $s['type']])@endif
                                    <span class="ob-wb-shift-head">
                                        @if (count($cell) > 1)<span>{{ $s['type'] }}</span>@endif
                                        <span class="ob-dot {{ $short ? '' : 'ob-dot-ok' }}">{{ __('duty.roster_staffing', ['filled' => $s['filled'], 'required' => $s['required'] ?: '-']) }}</span>
                                    </span>
                                    @foreach ($s['people'] as $p)
                                        @include('duty.partials.magnet', ['person' => $p, 'from' => $place, 'can' => $s['canStaff']])
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    @endif
                @endforeach
                @php($place = ['kind' => 'oncall-new', 'section' => $onCallSection, 'day' => $d['date']->toDateString()])
                <div class="ob-slot ob-wb-oncall" @if ($canOnCall) data-drop="{{ json_encode($place) }}" @endif role="group"
                     aria-label="{{ __('duty.board_on_call') }} · {{ $d['date']->translatedFormat('l j') }}">
                    @if ($canOnCall)@include('duty.partials.drop-here', ['label' => __('duty.board_on_call') . ' · ' . $d['date']->translatedFormat('l j')])@endif
                    @foreach ($d['onCall'] as $a)
                        @include('duty.partials.magnet', ['person' => $a['person'], 'from' => ['kind' => 'oncall', 'id' => $a['id']], 'can' => $canOnCall, 'role' => $a['role']])
                    @endforeach
                </div>
            @endforeach
        </div>
        @include('duty.partials.tray', ['tray' => $tray, 'can' => $canMove])
    </div>
</x-ob-board>
</div>
@vite('resources/js/ob-board.js')
@endsection
