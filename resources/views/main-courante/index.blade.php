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

@section('title', vocab('main_courante') . ' | ' . config('app.name'))

@section('content')
@php
    $closed = $day && (int) $day->E_CLOSED === 1;
    $keep = request()->filled('section') ? ['section' => $section->S_ID] : [];
    $rows = array_map(fn ($e) => [
        'time' => $e['time'],
        'important' => $e['important'],
        'title' => $e['title'],
        'text' => $e['comment'],
        'link' => $e['link'] ? ['url' => route('event.show', $e['link']['code']), 'label' => $e['link']['label']] : null,
        'stamp' => ['text' => $e['type'] === 'I' ? __('main_courante.count_interventions') : __('main_courante.count_messages'), 'tone' => $e['type'] === 'I' ? 'red' : 'ink'],
        'author' => $e['author'],
    ], $entries);
@endphp
<div class="mx-2 mx-sm-3 mt-3">
<x-ob-pagebar :items="[['label' => __('nav.groups.operations')], ['label' => vocab('main_courante')]]">
    <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('main_courante.col_date') }}">
        <a href="{{ route('logbook.index', ['date' => $date->subDay()->toDateString()] + $keep) }}" class="btn btn-light" title="{{ __('main_courante.prev_day') }}" aria-label="{{ __('main_courante.prev_day') }}"><i class="fas fa-chevron-left" aria-hidden="true"></i></a>
        <a href="{{ route('logbook.index', $keep) }}" class="btn btn-light ob-pagebar-date" title="{{ __('main_courante.today') }}">{{ ucfirst($date->translatedFormat('l d/m/Y')) }}</a>
        <a href="{{ route('logbook.index', ['date' => $date->addDay()->toDateString()] + $keep) }}" class="btn btn-light" title="{{ __('main_courante.next_day') }}" aria-label="{{ __('main_courante.next_day') }}"><i class="fas fa-chevron-right" aria-hidden="true"></i></a>
    </div>
    <a href="{{ route('logbook.history') }}" class="btn btn-sm btn-light"><i class="fas fa-book me-1" aria-hidden="true"></i>{{ __('main_courante.history') }}</a>
    @if ($day)
        <a href="{{ route('event.report', $day->E_CODE) }}" class="btn btn-sm btn-light" target="_blank" title="{{ __('main_courante.print') }}" aria-label="{{ __('main_courante.print') }}"><i class="fas fa-print" aria-hidden="true"></i></a>
    @endif
    @if ($canClose)
        <form method="POST" action="{{ route('logbook.close') }}" class="d-inline" @unless ($closed) data-confirm="{{ __('main_courante.close_confirm') }}" @endunless>
            @csrf
            <input type="hidden" name="date" value="{{ $date->toDateString() }}">
            @if (request()->filled('section'))<input type="hidden" name="section" value="{{ $section->S_ID }}">@endif
            <input type="hidden" name="closed" value="{{ $closed ? 0 : 1 }}">
            <button type="submit" class="btn btn-sm {{ $closed ? 'btn-light' : 'btn-outline-danger' }}"><i class="fas fa-{{ $closed ? 'lock-open' : 'lock' }} me-1" aria-hidden="true"></i>{{ $closed ? __('main_courante.reopen_day') : __('main_courante.close_day') }}</button>
        </form>
    @endif
</x-ob-pagebar>

<div class="row g-3">
    <div class="col-xl-8">
        <x-ob-logbook :entries="$rows" :empty="$day ? __('main_courante.empty_day') : __('main_courante.not_opened')">
            <x-slot:head>
                <span class="ob-log-time">{{ $date->format('d/m') }}</span>
                <span>{{ vocab('main_courante') }} · {{ $section->S_CODE ?? '' }}</span>
                <span>@if ($day)<x-ob-stamp :tone="$closed ? 'red' : 'ok'">{{ $closed ? __('main_courante.closed') : __('main_courante.open') }}</x-ob-stamp>@endif</span>
            </x-slot:head>
            @if ($canWrite)
                <form method="POST" action="{{ route('logbook.store') }}" class="ob-log-row ob-log-form" aria-label="{{ __('main_courante.new_entry') }}">
                    @csrf
                    <input type="hidden" name="date" value="{{ $date->toDateString() }}">
                    @if (request()->filled('section'))<input type="hidden" name="section" value="{{ $section->S_ID }}">@endif
                    <input type="time" name="time" class="ob-log-input ob-log-time" value="{{ old('time', $date->isToday() ? now()->format('H:i') : '12:00') }}" required aria-label="{{ __('main_courante.entry_time') }}">
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <select name="TEL_CODE" class="form-select form-select-sm w-auto" aria-label="{{ __('main_courante.entry_type') }}">
                            <option value="I" @selected(old('TEL_CODE') === 'I')>{{ __('main_courante.count_interventions') }}</option>
                            <option value="M" @selected(old('TEL_CODE', 'M') === 'M')>{{ __('main_courante.count_messages') }}</option>
                        </select>
                        <input type="text" name="EL_TITLE" class="ob-log-input flex-grow-1 w-auto" maxlength="50" required value="{{ old('EL_TITLE') }}"
                               placeholder="{{ __('main_courante.entry_title_placeholder') }}" aria-label="{{ __('main_courante.entry_title') }}">
                        <button class="btn btn-sm btn-primary" type="submit"><i class="fas fa-pen-nib me-1" aria-hidden="true"></i>{{ __('main_courante.write') }}</button>
                        <details class="w-100">
                            <summary class="small">{{ __('main_courante.entry_more') }}</summary>
                            <div class="d-flex flex-column gap-2 mt-2">
                                <textarea name="EL_COMMENTAIRE" class="form-control form-control-sm" rows="2" maxlength="3000" aria-label="{{ __('main_courante.entry_comment') }}" placeholder="{{ __('main_courante.entry_comment') }}">{{ old('EL_COMMENTAIRE') }}</textarea>
                                <div class="d-flex flex-wrap gap-3 align-items-center">
                                    <label class="small" for="mcLink">{{ __('main_courante.entry_link') }}</label>
                                    <select id="mcLink" name="link" class="form-select form-select-sm w-auto">
                                        <option value="">{{ __('main_courante.entry_link_none') }}</option>
                                        @foreach ($activities as $a)<option value="{{ $a['code'] }}" @selected((int) old('link') === $a['code'])>{{ $a['label'] }}</option>@endforeach
                                    </select>
                                    <div class="form-check mb-0">
                                        <input class="form-check-input" type="checkbox" name="EL_IMPORTANT" value="1" id="mcImportant" @checked(old('EL_IMPORTANT'))>
                                        <label class="form-check-label small" for="mcImportant">{{ __('main_courante.entry_important') }}</label>
                                    </div>
                                </div>
                            </div>
                        </details>
                    </div>
                </form>
            @endif
        </x-ob-logbook>
    </div>
    <div class="col-xl-4 d-flex flex-column gap-3">
        <div class="ob-flapboard ob-flapboard-compact" role="group" aria-label="{{ __('main_courante.day_summary') }}">
            <div><x-ob-flap :value="$counts['I'] ?? 0" :label="__('main_courante.count_interventions')" /><span class="ob-flap-label">{{ __('main_courante.count_interventions') }}</span></div>
            <div><x-ob-flap :value="$counts['M'] ?? 0" :label="__('main_courante.count_messages')" /><span class="ob-flap-label">{{ __('main_courante.count_messages') }}</span></div>
            <div><x-ob-flap :value="collect($entries)->where('important', true)->count()" :label="__('main_courante.count_important')" /><span class="ob-flap-label">{{ __('main_courante.count_important') }}</span></div>
        </div>
        <x-ob-card :title="__('main_courante.activities')" icon="calendar-check" body-class="p-0">
            @if ($activities === [])
                <p class="ob-widget-empty p-3 mb-0">{{ __('main_courante.no_activity') }}</p>
            @else
                <ul class="list-group list-group-flush">
                    @foreach ($activities as $a)
                        <li class="list-group-item"><a href="{{ route('event.show', $a['code']) }}">{{ $a['label'] }}</a>@if ($a['type'] !== '') <span class="text-muted small">· {{ $a['type'] }}</span>@endif</li>
                    @endforeach
                </ul>
            @endif
        </x-ob-card>
    </div>
</div>
</div>
@endsection
