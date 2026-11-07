@extends('layout.app')

@php($heading = $today ? vocab('duty_today') : vocab('duty_board'))
@section('title', $heading . ' | ' . config('app.name'))

@section('content')
<div class="mx-2 mx-sm-3 mt-3">
<x-ob-pagebar :items="$today
    ? [['label' => __('nav.groups.operations')], ['label' => $heading]]
    : [['label' => __('nav.groups.operations')], ['label' => $heading, 'url' => route('duty.index')], ['label' => __('duty.tab_day')]]">
    @unless ($today)
        <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('duty.tab_day') }}">
            <a href="{{ route('duty.day', ['date' => $date->subDay()->toDateString()]) }}" class="btn btn-light" title="{{ __('duty.board_prev_day') }}" aria-label="{{ __('duty.board_prev_day') }}"><i class="fas fa-chevron-left" aria-hidden="true"></i></a>
            <span class="btn btn-light ob-pagebar-date">{{ ucfirst($date->translatedFormat('l d/m/Y')) }}</span>
            <a href="{{ route('duty.day', ['date' => $date->addDay()->toDateString()]) }}" class="btn btn-light" title="{{ __('duty.board_next_day') }}" aria-label="{{ __('duty.board_next_day') }}"><i class="fas fa-chevron-right" aria-hidden="true"></i></a>
        </div>
    @endunless
    @if (count($boards) > 1)
        <div class="nav nav-tabs ob-shift-pick" role="tablist" aria-label="{{ __('duty.board_shift') }}">
            @foreach ($boards as $i => $b)
                <button type="button" class="nav-link {{ $i === $open ? 'active' : '' }}" data-bs-toggle="tab" data-bs-target="#shift-{{ $b['code'] }}-{{ $b['shift'] }}" role="tab" aria-selected="{{ $i === $open ? 'true' : 'false' }}">
                    <i class="fas fa-{{ $b['night'] ? 'moon' : 'sun' }} me-1" aria-hidden="true"></i>{{ __($b['night'] ? 'duty.roster_night' : 'duty.roster_day') }}@if (collect($boards)->pluck('type')->unique()->count() > 1) · {{ $b['type'] }}@endif
                </button>
            @endforeach
        </div>
    @endif
</x-ob-pagebar>

@unless ($today)
    @include('duty._tabs')
@endunless

@if ($boards === [])
    <x-ob-note>{{ __('duty.board_empty_day') }}</x-ob-note>
@else
    <div class="tab-content">
        @foreach ($boards as $i => $b)
            <div class="tab-pane {{ $i === $open ? 'show active' : '' }}" id="shift-{{ $b['code'] }}-{{ $b['shift'] }}" role="tabpanel">
                @include('duty.partials.crew-board', ['b' => $b])
            </div>
        @endforeach
    </div>
@endif

@if ($absent !== [])
    <p class="ob-board-absent mt-2">
        <strong>{{ __('duty.board_absent') }} :</strong>
        @foreach ($absent as $a)
            <a href="{{ route('personnel.show', $a['id']) }}">{{ $a['name'] }}</a>@if ($a['reason'] !== '') ({{ $a['reason'] }})@endif{{ $loop->last ? '' : ',' }}
        @endforeach
    </p>
@endif
</div>
@vite('resources/js/ob-board.js')
@endsection
