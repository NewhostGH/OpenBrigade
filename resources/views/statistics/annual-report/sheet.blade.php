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

@section('title', __('statistics.annual_report_title').' | '.__('statistics.tab_'.$activeTab).' | '.config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('statistics.title')],
    ['label' => __('statistics.annual_report_title'), 'url' => route('statistics.annual-report')],
    ['label' => __('statistics.tab_'.$activeTab)],
]">
    <form method="GET" action="{{ url()->current() }}" class="d-inline-flex">
        <input type="hidden" name="year" value="{{ $year }}">
        <x-ob-section-select :selected="$sectionId" :all-label="__('bilan.all_sections')" auto-submit/>
    </form>
    <x-ob-timepicker :year="$year" :years="$years" :action="url()->current()" />
</x-ob-breadcrumb>

<div class="ob-sheet">
    @include('statistics.annual-report._tabs')

    <div class="ob-bilan-content">
        @php $fig = 0; @endphp
        @foreach ($blocks as $block)
            @switch($block['kind'])
                @case('heading')
                    <h2 class="ob-sheet-heading"><span class="ob-sheet-letter">{{ $block['n'] }}</span><i class="fas fa-{{ $block['icon'] }}" aria-hidden="true"></i>{{ $block['title'] }}</h2>
                    @break
                @case('kpis')
                    <div class="ob-sheet-kpis">
                        @foreach ($block['items'] as $kpi)
                            <div class="ob-sheet-kpi">
                                <span class="ob-sheet-kpi-label">{{ $kpi['label'] }}</span>
                                <span class="ob-sheet-kpi-value">{{ $kpi['value'] }}</span>
                                @if ($kpi['sub'] !== '')<span class="ob-sheet-kpi-sub">{{ $kpi['sub'] }}</span>@endif
                            </div>
                        @endforeach
                    </div>
                    @break
                @case('chart')
                    @php $fig++; $hasData = collect($block['series'])->flatMap(fn ($s) => $s['data'])->sum() > 0; @endphp
                    <figure class="ob-sheet-fig ob-sheet-fig-{{ $block['type'] }}">
                        @if ($hasData)
                            <div class="ob-sheet-chart" role="img" aria-label="{{ $block['title'] }}"
                                 data-bilan-chart="{{ json_encode(['type' => $block['type'], 'labels' => $block['labels'], 'series' => $block['series'], 'mirror' => $block['mirror']], JSON_UNESCAPED_UNICODE) }}"></div>
                        @else
                            <div class="ob-sheet-chart ob-sheet-chart-empty">{{ __('statistics.sheet_no_data') }}</div>
                        @endif
                        <figcaption><b>{{ __('statistics.sheet_fig', ['n' => $fig]) }}</b> · {{ $block['title'] }}@if ($block['note'] !== '') <span class="ob-sheet-note">{{ $block['note'] }}</span>@endif</figcaption>
                    </figure>
                    @break
                @case('table')
                    <div @class(['ob-sheet-tablebox', 'is-wide' => count($block['head']) > 3]) tabindex="0" role="region" aria-label="{{ $block['title'] }}">
                        <table class="ob-sheet-table">
                            <caption>{{ $block['title'] }}</caption>
                            <thead>
                                <tr>@foreach ($block['head'] as $i => $h)<th @class(['num' => in_array($i, $block['num'] ?? [])]) scope="col">{{ $h }}</th>@endforeach</tr>
                            </thead>
                            <tbody>
                                @forelse ($block['rows'] as $row)
                                    <tr>@foreach ($row as $i => $cell)<td @class(['num' => in_array($i, $block['num'] ?? [])])>{{ $cell }}</td>@endforeach</tr>
                                @empty
                                    <tr><td colspan="{{ count($block['head']) }}" class="ob-sheet-none">{{ __('statistics.sheet_no_data') }}</td></tr>
                                @endforelse
                            </tbody>
                            @if (! empty($block['total']))
                                <tfoot><tr>@foreach ($block['total'] as $i => $cell)<td @class(['num' => in_array($i, $block['num'] ?? [])])>{{ $cell }}</td>@endforeach</tr></tfoot>
                            @endif
                        </table>
                    </div>
                    @break
            @endswitch
        @endforeach
    </div>
</div>

@endsection

@push('scripts')
    @vite(['resources/js/ob-bilan-sheet.js'])
@endpush
