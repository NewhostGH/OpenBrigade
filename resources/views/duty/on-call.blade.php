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

@section('title', vocab('duty_board') . ' · ' . __('duty.tab_month') . ' | ' . config('app.name'))

@section('content')
@php($monthLabel = ucfirst($first->translatedFormat('F Y')))
<div class="mx-2 mx-sm-3 mt-3">
<x-ob-pagebar :items="[['label' => __('nav.groups.operations')], ['label' => vocab('duty_board'), 'url' => route('duty.index')], ['label' => __('duty.tab_month')]]">
    <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('duty.tab_month') }}">
        <a href="{{ route('duty.on-call', ['month' => $prevMonth, 'year' => $prevYear]) }}" class="btn btn-light" title="{{ __('duty.board_prev_month') }}" aria-label="{{ __('duty.board_prev_month') }}"><i class="fas fa-chevron-left" aria-hidden="true"></i></a>
        <span class="btn btn-light ob-pagebar-date">{{ $monthLabel }}</span>
        <a href="{{ route('duty.on-call', ['month' => $nextMonth, 'year' => $nextYear]) }}" class="btn btn-light" title="{{ __('duty.board_next_month') }}" aria-label="{{ __('duty.board_next_month') }}"><i class="fas fa-chevron-right" aria-hidden="true"></i></a>
    </div>
    <a class="btn btn-sm btn-light" target="_blank" href="{{ route('duty.on-call.print', ['month' => $month, 'year' => $year] + request()->only('section')) }}" title="{{ __('duty.export_pdf_title') }}"><i class="fas fa-file-pdf me-1" aria-hidden="true"></i>{{ __('duty.export_pdf') }}</a>
</x-ob-pagebar>

@include('duty._tabs')

<x-ob-board :title="$monthLabel" :hint="$canOnCall ? __('duty.board_hint_month') : null"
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
        <div class="ob-wb-month">
            @foreach ($board[0] as $d)
                <div class="ob-bh">{{ ucfirst($d['date']->translatedFormat('D')) }}</div>
            @endforeach
            @foreach ($board as $week)
                @foreach ($week as $d)
                    @php($place = ['kind' => 'oncall-new', 'section' => $onCallSection, 'day' => $d['date']->toDateString()])
                    <div class="ob-slot ob-wb-day {{ $d['outside'] ? 'ob-outside' : '' }} {{ $d['today'] ? 'ob-today' : '' }}"
                         @if ($canOnCall) data-drop="{{ json_encode($place) }}" @endif role="group"
                         aria-label="{{ $d['date']->translatedFormat('l j F') }}">
                        @if ($canOnCall)@include('duty.partials.drop-here', ['label' => $d['date']->translatedFormat('l j F')])@endif
                        <a class="ob-wb-daynum" href="{{ route('duty.day', ['date' => $d['date']->toDateString()]) }}" title="{{ __('duty.board_open_day', ['date' => $d['date']->translatedFormat('l j F')]) }}">{{ $d['date']->day }}</a>
                        @foreach ($d['shifts'] as $s)
                            @php($short = $s['required'] > 0 && $s['filled'] < $s['required'])
                            @php($shiftName = __('duty.guard_short', ['shift' => __($s['shift'] === 2 ? 'duty.roster_night' : 'duty.roster_day')]))
                            {{-- A name dropped here joins that garde (same move as the week board, R36). --}}
                            <div class="ob-slot ob-wb-chipdrop" @if ($s['canStaff']) data-drop="{{ json_encode(['kind' => 'shift', 'code' => $s['code'], 'shift' => $s['shift']]) }}" @endif role="group"
                                 aria-label="{{ $d['date']->translatedFormat('l j F') }} · {{ $shiftName }}">
                                @if ($s['canStaff'])@include('duty.partials.drop-here', ['label' => $d['date']->translatedFormat('l j F') . ' · ' . $shiftName])@endif
                                <a class="ob-wb-chip {{ $short ? 'ob-short' : '' }}" href="{{ route('duty.day', ['date' => $d['date']->toDateString()]) }}" title="{{ $s['type'] }}@unless ($s['published']) ({{ __('duty.board_hidden') }})@endunless">
                                    <i class="fas fa-{{ $s['shift'] === 2 ? 'moon' : 'sun' }}" aria-hidden="true"></i>{{ $shiftName }} {{ __('duty.roster_staffing', ['filled' => $s['filled'], 'required' => $s['required'] ?: '-']) }}
                                </a>
                            </div>
                        @endforeach
                        @if (count($d['onCall']))<span class="ob-wb-kind">{{ __('duty.board_on_call') }}</span>@endif
                        @foreach ($d['onCall'] as $a)
                            @include('duty.partials.magnet', ['person' => $a['person'], 'from' => ['kind' => 'oncall', 'id' => $a['id']], 'can' => $canOnCall, 'role' => $a['role']])
                        @endforeach
                    </div>
                @endforeach
            @endforeach
        </div>
        @if ($canOnCall)
            @include('duty.partials.tray', ['tray' => $tray, 'can' => true])
        @endif
    </div>
</x-ob-board>

</div>
@vite('resources/js/ob-board.js')
@endsection
