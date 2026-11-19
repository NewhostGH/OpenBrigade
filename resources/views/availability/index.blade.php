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

@section('title', __('availability.title') . ' | ' . config('app.name'))

@section('content')

@php
    // Period colour palette, assigned by position.
    $palette = ['#2563eb', '#16a34a', '#d97706', '#7c3aed', '#0891b2', '#db2777'];
    $periodColor = [];
    foreach ($periods as $i => $per) {
        $periodColor[$per->DP_ID] = $palette[$i % count($palette)];
    }
    $showFilter = $canSeeOthers && $personnel->count() > 1;
    $blocked = $blocked ?? [];
@endphp

<div class="mx-2 mx-sm-3 mt-3">
<x-ob-pagebar :items="[['label' => __('availability.breadcrumb')]]">
    @if ($monthMode)
        <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('availability.title') }}">
            <a href="{{ route('availability.index', ['month' => $prevMonth]) }}"
               class="btn btn-light" title="{{ __('common.previous') }}" aria-label="{{ __('common.previous') }}"><i class="fas fa-chevron-left" aria-hidden="true"></i></a>
            <a href="{{ route('availability.index') }}" class="btn btn-light ob-pagebar-date"
               title="{{ __('availability.this_month') }}">{{ ucfirst($first->locale('fr')->isoFormat('MMMM YYYY')) }}</a>
            <a href="{{ route('availability.index', ['month' => $nextMonth]) }}"
               class="btn btn-light" title="{{ __('common.next') }}" aria-label="{{ __('common.next') }}"><i class="fas fa-chevron-right" aria-hidden="true"></i></a>
        </div>
    @else
    <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('availability.title') }}">
            <a href="{{ route('availability.index', ['week' => $prevWeek] + request()->only('section')) }}"
               class="btn btn-light" title="{{ __('common.previous') }}" aria-label="{{ __('common.previous') }}"><i class="fas fa-chevron-left" aria-hidden="true"></i></a>
            <a href="{{ route('availability.index', request()->only('section')) }}" class="btn btn-light ob-pagebar-date"
               title="{{ __('availability.this_week') }}">{{ ucfirst($first->locale('fr')->isoFormat('D MMM')) }} - {{ ucfirst($end->locale('fr')->isoFormat('D MMM YYYY')) }}</a>
            <a href="{{ route('availability.index', ['week' => $nextWeek] + request()->only('section')) }}"
               class="btn btn-light" title="{{ __('common.next') }}" aria-label="{{ __('common.next') }}"><i class="fas fa-chevron-right" aria-hidden="true"></i></a>
        </div>
    @endif
    @if($team)
        @feature('multi_site')
            <form method="GET" action="{{ route('availability.index') }}" class="d-inline-block">
                <input type="hidden" name="week" value="{{ $week }}">
                <x-ob-section-select :selected="$sectionId" name="section" id="av-section"
                    all-label="{{ __('availability.all_sections') }}" :auto-submit="true" />
            </form>
        @endfeature
    @endif
    @if ($canSeeOthers)<x-ob-team-switch :team="$team" />@endif
    <a href="{{ route('availability.print', ($monthMode ? ['month' => $month] : ['week' => $week]) + request()->only('section')) }}" target="_blank"
       class="btn btn-sm btn-light" title="{{ __('availability.export_pdf_title') }}">
        <i class="fas fa-file-pdf me-1" aria-hidden="true"></i> PDF
    </a>
</x-ob-pagebar>
</div>

@if($periods->isEmpty())
    <div class="mx-2 mx-sm-3 mt-3"><p class="ob-widget-empty p-3">{{ __('availability.no_periods') }}</p></div>
@else
<div class="mx-2 mx-sm-3 mt-3 row g-3">

    {{-- Personnel filter (managers) --}}
    <div class="col-lg-3 {{ $showFilter ? '' : 'd-none' }}">
        <div class="ob-roster ob-ruled">
            <i class="fas fa-thumbtack ob-note-pin" aria-hidden="true"></i>
            <div class="ob-roster-title"><i class="fas fa-users me-1" aria-hidden="true"></i>{{ __('availability.people_title') }}
                <span class="ob-roster-count">{{ $personnel->count() }}</span></div>
            <div class="ob-roster-tools">
                <button type="button" class="btn btn-xs btn-light" data-av-toggle="all">{{ __('availability.select_all') }}</button>
                <button type="button" class="btn btn-xs btn-light" data-av-toggle="none">{{ __('availability.select_none') }}</button>
            </div>
            <div id="av-people" class="ob-sp-people">
                @foreach($personnel as $p)
                    <label class="ob-sp-person">
                        <input type="checkbox" data-av-person value="{{ $p->P_ID }}" checked>
                        <span class="ob-sp-person-name">{{ mb_strtoupper($p->P_NOM) }} {{ $p->P_PRENOM }}</span>
                    </label>
                @endforeach
            </div>
        </div>
        <x-ob-note class="mt-3">
            <div>{{ __('availability.legend_note') }}</div>
            @foreach($periods as $per)
                <div class="ob-sp-legend-row" style="--slot-color:{{ $periodColor[$per->DP_ID] ?? '#64748b' }}"><x-ob-period-icon :code="$per->DP_CODE" /> {{ $per->DP_NAME }}</div>
            @endforeach
        </x-ob-note>
    </div>

    {{-- Availability grid --}}
    <div class="{{ $showFilter ? 'col-lg-9' : 'col-12' }}">
        @if ($monthMode)
            <div class="ob-wallcal" id="av-grid" data-toggle-url="{{ route('availability.toggle') }}">
                @include('components.partials.ob-self-month', ['days' => $days, 'first' => $first, 'cellView' => 'availability._self-cell',
                    'data' => ['pid' => (int) $personnel->first()->P_ID, 'periods' => $periods, 'byPersonDate' => $byPersonDate, 'blocked' => $blocked, 'periodColor' => $periodColor]])
            </div>
        @else
        <div class="ob-sp-wrap ob-widget-card ob-ruled">
            <table class="ob-sp-table mb-0" id="av-grid" data-toggle-url="{{ route('availability.toggle') }}">
                <thead>
                    <tr>
                        <th class="ob-sp-name">{{ __('availability.col_personnel') }}</th>
                        @foreach($days as $day)
                            <th class="{{ $day['isWeekend'] ? 'ob-sp-weekend' : '' }} {{ $day['isToday'] ? 'ob-sp-today' : '' }}">
                                {{ $day['day'] }}<span class="ob-sp-wd">{{ $day['weekday'] }}</span>
                            </th>
                        @endforeach
                    </tr>
                </thead>
                <tbody>
                    @foreach($personnel as $p)
                        @php $isSelf = (int) $p->P_ID === auth()->id(); @endphp
                        <tr data-av-row="{{ $p->P_ID }}">
                            <td class="ob-sp-name">
                                {{ mb_strtoupper($p->P_NOM) }} {{ $p->P_PRENOM }}
                                @if($isSelf)<i class="fas fa-pen fa-xs text-muted ms-1" title="{{ __('availability.editable_hint') }}"></i>@endif
                            </td>
                            @foreach($days as $day)
                                @php $slots = $byPersonDate[$p->P_ID][$day['key']] ?? []; @endphp
                                <td class="ob-sp-cell {{ $day['isWeekend'] ? 'ob-sp-weekend' : '' }} {{ $day['isToday'] ? 'ob-sp-today' : '' }}">
                                    <div class="ob-slots">
                                    @if($isSelf && ! $day['isPast'])
                                        @foreach($periods as $per)
                                            @php
                                                $on = in_array($per->DP_ID, $slots);
                                                $isBlocked = ! empty($blocked[$p->P_ID][$day['key']][$per->DP_ID]);
                                            @endphp
                                            @if($isBlocked)
                                                <span class="ob-av-slot is-blocked" title="{{ __('availability.slot_blocked') }}">
                                                    <i class="fas fa-lock"></i>
                                                </span>
                                            @else
                                                <button type="button"
                                                        class="ob-av-slot {{ $on ? 'is-on' : '' }}"
                                                        data-av-slot data-date="{{ $day['key'] }}" data-period="{{ $per->DP_ID }}"
                                                        style="--slot-color:{{ $periodColor[$per->DP_ID] ?? '#64748b' }}"
                                                        title="{{ $per->DP_NAME }}" aria-label="{{ $per->DP_NAME }}"><x-ob-period-icon :code="$per->DP_CODE" /></button>
                                            @endif
                                        @endforeach
                                    @else
                                        @foreach($slots as $periodId)
                                            <span class="ob-av-badge" style="--slot-color:{{ $periodColor[$periodId] ?? '#64748b' }}" title="{{ optional($periodMap[$periodId] ?? null)->DP_NAME }}"><x-ob-period-icon :code="optional($periodMap[$periodId] ?? null)->DP_CODE ?? '·'" /></span>
                                        @endforeach
                                    @endif
                                    </div>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @endif
    </div>
</div>
@endif

@endsection

@push('scripts')
    @vite(['resources/js/ob-availability.js', 'resources/js/ob-ruled.js'])
@endpush
