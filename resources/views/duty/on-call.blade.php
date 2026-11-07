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
    @if (auth()->user()->hasPermission(26))
        <a href="{{ route('duty.on-call.create') }}" class="btn btn-sm btn-primary"><i class="fas fa-plus me-1" aria-hidden="true"></i>{{ __('duty.new_on_call') }}</a>
    @endif
    <div class="dropdown">
        <button class="btn btn-sm btn-light dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false"><i class="fas fa-file-export me-1" aria-hidden="true"></i>{{ __('common.export') }}</button>
        <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" target="_blank" href="{{ route('duty.on-call.print', ['month' => $month, 'year' => $year] + request()->only('section')) }}"><i class="fas fa-file-pdf fa-fw me-1" aria-hidden="true"></i>{{ __('duty.export_pdf_title') }}</a></li>
            <li><a class="dropdown-item" href="{{ route('duty.on-call.export.xls', ['month' => $month, 'year' => $year]) }}"><i class="fas fa-file-excel fa-fw me-1" aria-hidden="true"></i>{{ __('duty.export_xls_title') }}</a></li>
            <li><a class="dropdown-item" href="{{ route('duty.on-call.export.csv', ['month' => $month, 'year' => $year]) }}"><i class="fas fa-file-csv fa-fw me-1" aria-hidden="true"></i>{{ __('duty.export_csv_title') }}</a></li>
        </ul>
    </div>
</x-ob-pagebar>

@include('duty._tabs')

<x-ob-board :title="$monthLabel" :hint="$canOnCall ? __('duty.board_hint_month') : null" :eraser="$canOnCall"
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
                            <a class="ob-wb-chip {{ $short ? 'ob-short' : '' }}" href="{{ route('duty.day', ['date' => $d['date']->toDateString()]) }}" title="{{ $s['type'] }}@unless ($s['published']) ({{ __('duty.board_hidden') }})@endunless">
                                <i class="fas fa-{{ $s['shift'] === 2 ? 'moon' : 'sun' }}" aria-hidden="true"></i>{{ __('duty.roster_staffing', ['filled' => $s['filled'], 'required' => $s['required'] ?: '-']) }}
                            </a>
                        @endforeach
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

<div class="mt-3">
<x-ob-commandbar table-id="astreintesTable" :total="$slots->total()" total-label="astreinte">
    <x-ob-table
        :columns="$columns"
        :items="$slots"
        storage-key="astreintesColsV2"
        :row-actions="[
            ['url' => '/duty/monthly/{AS_ID}/edit', 'icon' => 'fas fa-edit', 'title' => __('duty.on_call_edit')],
        ]"
        :show-select="false"
        table-id="astreintesTable"
    />
    <x-slot:pagination>{{ $slots->links() }}</x-slot:pagination>
</x-ob-commandbar>
</div>
</div>
@vite('resources/js/ob-board.js')
@endsection
