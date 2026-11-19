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

@section('title', __('billing.report.title') . ' | ' . config('app.name'))

@section('content')
<x-ob-breadcrumb :items="[['label' => __('statistics.title'), 'url' => route('statistics.dashboard')], ['label' => __('statistics.financial_breadcrumb'), 'url' => route('statistics.financial-report')], ['label' => __('statistics.tab_billing')]]"/>
@include('statistics._financial-tabs', ['active' => 'billing'])

@php
    $query = ['report' => $report, 'from' => $from, 'to' => $to, 'section' => $section ?: null, 'type' => $type, 'no_reinforcements' => $reinforcements ? null : 1];
    $money = fn ($n) => $n === null ? '' : number_format((float) $n, 2, ',', ' ').' €';
    $date = fn ($d) => $d ? \Carbon\Carbon::parse($d)->format('d/m/Y') : '';
@endphp

<div class="mx-3 mt-3">
    <x-ob-card :title="__('billing.report.title')" icon="chart-line">
        <x-slot:actions>
            <div class="d-flex gap-2">
                <a href="{{ route('statistics.financial-report.billing.export', ['format' => 'xls'] + array_filter($query)) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-file-excel me-1"></i>XLS</a>
                <a href="{{ route('statistics.financial-report.billing.export', ['format' => 'csv'] + array_filter($query)) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-file-csv me-1"></i>CSV</a>
            </div>
        </x-slot:actions>

        <form method="GET" action="{{ route('statistics.financial-report', ['tab' => 'billing']) }}" class="row g-2 align-items-end mb-3">
            <div class="col-md-4">
                <label class="form-label form-label-sm" for="report">{{ __('billing.report.report') }}</label>
                <select class="form-select form-select-sm" id="report" name="report" onchange="this.form.submit()">
                    @foreach (\App\Services\BillingReportService::REPORTS as $key)
                        <option value="{{ $key }}" @selected($report === $key)>{{ __('billing.report.names.'.$key) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-auto">
                <label class="form-label form-label-sm" for="from">{{ __('billing.report.from') }}</label>
                <input type="date" class="form-control form-control-sm" id="from" name="from" value="{{ $from }}">
            </div>
            <div class="col-auto">
                <label class="form-label form-label-sm" for="to">{{ __('billing.report.to') }}</label>
                <input type="date" class="form-control form-control-sm" id="to" name="to" value="{{ $to }}">
            </div>
            @if (! empty($sectionOptions))
                <div class="col-md-2">
                    <label class="form-label form-label-sm" for="section">{{ __('billing.report.section') }}</label>
                    <select class="form-select form-select-sm" id="section" name="section">
                        <option value="">{{ __('billing.report.all_sections') }}</option>
                        @foreach ($sectionOptions as $o)
                            <option value="{{ $o['S_ID'] }}" @selected((int) $section === (int) $o['S_ID'])>{{ str_repeat('· ', $o['depth']) }}{{ $o['S_CODE'] }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="col-md-2">
                <label class="form-label form-label-sm" for="type">{{ __('billing.report.type') }}</label>
                <select class="form-select form-select-sm" id="type" name="type">
                    <option value="">{{ __('billing.report.all_types') }}</option>
                    @foreach ($types as $code => $label)
                        <option value="{{ $code }}" @selected($type === $code)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            @if ($report === 'chiffre_affaires')
                <div class="col-auto form-check mb-1 ms-2">
                    <input class="form-check-input" type="checkbox" id="noReinf" name="no_reinforcements" value="1" @checked(! $reinforcements)>
                    <label class="form-check-label" for="noReinf" style="font-size:var(--font-size-sm);">{{ __('billing.report.no_reinforcements') }}</label>
                </div>
            @endif
            <div class="col-auto"><button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-search me-1"></i>{{ __('billing.report.show') }}</button></div>
        </form>

        <p class="text-muted" style="font-size:var(--font-size-sm);">
            <i class="fas fa-info-circle me-1"></i>{{ __('billing.report.hints.'.$report) }}
            · {{ trans_choice('billing.report.count', count($result['rows']), ['count' => count($result['rows'])]) }}
        </p>

        @if (empty($result['rows']))
            <p class="text-muted mb-0">{{ __('billing.report.empty') }}</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle" style="font-size:var(--font-size-sm);">
                    <thead>
                        <tr>
                            @foreach ($result['columns'] as $key => $kind)
                                <th class="{{ $kind === 'money' ? 'text-end' : '' }} text-nowrap">{{ __('billing.report.col.'.$key) }}</th>
                            @endforeach
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($result['rows'] as $row)
                            <tr>
                                @foreach ($result['columns'] as $key => $kind)
                                    <td class="{{ $kind === 'money' ? 'text-end text-nowrap' : '' }}">
                                        @switch($kind)
                                            @case('stage')
                                                @if ($row['stage'])
                                                    <span class="ob-badge {{ $row['stage'] === 'P' ? 'ob-badge-actif' : (in_array($row['stage'], ['F', 'R'], true) ? 'ob-badge-bloqued' : 'ob-badge-int') }}">{{ __('billing.stage.'.$row['stage']) }}</span>
                                                    <span class="text-muted" style="font-size:var(--font-size-xs);">{{ $date($row['stage_date']) }}</span>
                                                @endif
                                                @break
                                            @case('date')
                                                <span class="text-nowrap">{{ $date($row[$key]) }}</span>
                                                @break
                                            @case('money')
                                                {{ $money($row[$key]) }}
                                                @break
                                            @default
                                                {{ $row[$key] }}
                                        @endswitch
                                    </td>
                                @endforeach
                                <td class="text-end">
                                    <a href="{{ route('event.show', [$row['code'], 'tab' => 'billing']) }}" class="btn btn-xs btn-light py-0 px-1" title="{{ __('billing.report.open') }}"><i class="fas fa-file-invoice-dollar"></i></a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                    @if (! empty($result['sums']))
                        <tfoot>
                            <tr class="fw-semibold">
                                @foreach ($result['columns'] as $key => $kind)
                                    <td class="{{ $kind === 'money' ? 'text-end text-nowrap' : '' }}">{{ $loop->first ? __('billing.report.total') : ($kind === 'money' ? $money($result['sums'][$key]) : '') }}</td>
                                @endforeach
                                <td></td>
                            </tr>
                        </tfoot>
                    @endif
                </table>
            </div>
        @endif
    </x-ob-card>
</div>
@endsection
