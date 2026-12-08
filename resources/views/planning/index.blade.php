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

@section('title', __('planning.title') . ' | ' . config('app.name'))

@section('content')

@php $showFilter = $canSeeOthers && $personnel->count() > 1; @endphp

<div class="mx-2 mx-sm-3 mt-3">
<x-ob-pagebar :items="[['label' => __('planning.breadcrumb')]]">
    @if ($canSeeOthers)
        <x-ob-team-switch :team="$team" />
        @if ($team)
            @feature('multi_site')
                <form method="GET" action="{{ route('planning.index') }}">
                    <x-ob-section-select :selected="$sectionId" name="section" id="pl-section"
                        all-label="{{ __('planning.all_sections') }}" :auto-submit="true" />
                </form>
            @endfeature
            <a href="{{ route('planning.export.xls') }}" data-sp-selection-link class="btn btn-sm btn-light" title="{{ __('planning.export_xls_title') }}"><i class="fas fa-file-excel me-1" aria-hidden="true"></i>XLS</a>
            <a href="{{ route('planning.export.csv') }}" data-sp-selection-link class="btn btn-sm btn-light" title="{{ __('planning.export_csv_title') }}"><i class="fas fa-file-csv me-1" aria-hidden="true"></i>CSV</a>
        @endif
    @endif
    <a href="{{ route('planning.print') }}" id="planning-print-link" data-sp-selection-link target="_blank" class="btn btn-sm btn-light" title="{{ __('planning.export_pdf_title') }}"><i class="fas fa-file-pdf me-1" aria-hidden="true"></i>PDF</a>
</x-ob-pagebar>

<div class="row g-3">

    {{-- ── Personnel filter (managers only) ─────────────────────────────── --}}
    <div class="col-lg-3 {{ $showFilter ? '' : 'd-none' }}">
        <div class="ob-roster ob-ruled">
            <i class="fas fa-thumbtack ob-note-pin" aria-hidden="true"></i>
            <div class="ob-roster-title"><i class="fas fa-users me-1" aria-hidden="true"></i>{{ __('planning.people_title') }}
                <span class="ob-roster-count">{{ $personnel->count() }}</span></div>
            <div class="ob-roster-tools">
                <button type="button" class="btn btn-xs btn-light" data-sp-toggle="all">{{ __('planning.select_all') }}</button>
                <button type="button" class="btn btn-xs btn-light" data-sp-toggle="none">{{ __('planning.select_none') }}</button>
            </div>
            <div id="planning-people" class="ob-sp-people">
                @foreach($personnel as $p)
                    <label class="ob-sp-person">
                        <input type="checkbox" data-sp-person value="{{ $p->P_ID }}" @checked((int) $p->P_ID === auth()->id())>
                        <span class="ob-sp-swatch" style="background:{{ $p->color }}"></span>
                        <span class="ob-sp-person-name">{{ mb_strtoupper($p->P_NOM) }} {{ $p->P_PRENOM }}@if ((int) $p->P_ID === auth()->id()) <span class="text-muted">({{ __('planning.me') }})</span>@endif</span>
                    </label>
                @endforeach
            </div>
        </div>
        <x-ob-note class="mt-3">
            <div>{{ __('planning.legend_note') }}</div>
            <label class="ob-sp-legend-row"><input type="checkbox" data-sp-kind="activity" checked><span class="ob-sp-legend-swatch"></span> {{ __('planning.legend_event') }}</label>
            <label class="ob-sp-legend-row"><input type="checkbox" data-sp-kind="absence" checked><span class="ob-sp-legend-swatch ob-sp-legend-swatch--abs"></span> {{ __('planning.legend_abs_ok') }}</label>
            <label class="ob-sp-legend-row"><input type="checkbox" data-sp-kind="pending" checked><span class="ob-sp-legend-swatch ob-sp-legend-swatch--pending"></span> {{ __('planning.legend_abs_pending') }}</label>
        </x-ob-note>
    </div>

    {{-- Hidden single-person filter for solo members (feeds the calendar JS) --}}
    @unless($showFilter)
        <div id="planning-people" class="d-none">
            @foreach($personnel as $p)
                <input type="checkbox" data-sp-person value="{{ $p->P_ID }}" checked>
            @endforeach
        </div>
    @endunless

    {{-- ── Calendar ─────────────────────────────────────────────────────── --}}
    <div class="{{ $showFilter ? 'col-lg-9' : 'col-12' }}">
        {{-- Wall calendar: FullCalendar on a spiral-bound sheet (ob-calendar.css). --}}
        <div class="ob-wallcal">
            <div data-ob-section-planning
                 data-events-url="{{ route('planning.events') }}"
                 data-filter="#planning-people"
                 data-print="#planning-print-link"></div>
        </div>

        @unless($showFilter)
            <div class="ob-cal-legend mt-2">
                <label class="ob-sp-legend-row"><input type="checkbox" data-sp-kind="activity" checked><span class="ob-cal-legend-dot ob-cal-legend-dot--activity"></span> {{ __('planning.legend_event') }}</label>
                <label class="ob-sp-legend-row"><input type="checkbox" data-sp-kind="absence" checked><span class="ob-cal-legend-dot ob-cal-legend-dot--abs-ok"></span> {{ __('planning.legend_abs_ok') }}</label>
                <label class="ob-sp-legend-row"><input type="checkbox" data-sp-kind="pending" checked><span class="ob-cal-legend-dot ob-cal-legend-dot--abs-pending"></span> {{ __('planning.legend_abs_pending') }}</label>
            </div>
        @endunless
    </div>
</div>
</div>

@endsection

@push('scripts')
    @vite(['resources/js/ob-section-planning.js', 'resources/js/ob-ruled.js'])
@endpush
