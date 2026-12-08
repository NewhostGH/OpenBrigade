@extends('layout.app')

@section('title', __('expense.title') . ' | ' . config('app.name'))

@section('content')
@if ($report)
    <x-ob-breadcrumb :items="[['label' => __('statistics.title'), 'url' => route('statistics.dashboard')], ['label' => __('statistics.financial_breadcrumb'), 'url' => route('statistics.financial-report')], ['label' => __('statistics.tab_expenses')]]"/>
    @include('statistics._financial-tabs', ['active' => 'expenses'])
@else
    <x-ob-breadcrumb :items="[['label' => __('expense.title')]]"/>
@endif

@php
    $badge = ['CRE' => 'ob-badge-archive', 'ATTV' => 'ob-badge-int', 'VAL' => 'ob-badge-int', 'VAL1' => 'ob-badge-int', 'VAL2' => 'ob-badge-int', 'REMB' => 'ob-badge-actif', 'REJ' => 'ob-badge-bloqued', 'ANN' => 'ob-badge-archive'];
@endphp

<div class="mx-3 mt-3">
    <x-ob-card :title="__('expense.title')" icon="file-invoice">
        @php
            $query = array_filter(['status' => $filters['status'], 'section' => $filters['section'] ?: null, 'from' => $filters['from'], 'to' => $filters['to'], 'national' => $filters['national'] ? 1 : null, 'person' => $filters['person']]);
        @endphp
        <x-slot:actions>
            <div class="d-flex gap-2">
                @if ($report)
                    <a href="{{ route('expense.export', ['format' => 'xls'] + $query) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-file-excel me-1"></i>XLS</a>
                    <a href="{{ route('expense.export', ['format' => 'csv'] + $query) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-file-csv me-1"></i>CSV</a>
                @elseif ($reportUrl)
                    <a href="{{ $reportUrl }}" class="btn btn-sm btn-outline-secondary text-nowrap"><i class="fas fa-table me-1"></i>{{ __('expense.reports_link') }}</a>
                @endif
                @if (! $report && $canCreate)
                    <a href="{{ route('expense.create') }}" class="btn btn-sm btn-success text-nowrap"><i class="fas fa-plus me-1"></i>{{ __('expense.new') }}</a>
                @endif
            </div>
        </x-slot:actions>

        <form method="GET" action="{{ $report ? route('statistics.financial-report.expenses') : route('expense.index') }}" class="row g-2 align-items-end mb-3">
            <div class="col-md-2">
                <label class="form-label form-label-sm" for="status">{{ __('expense.col_status') }}</label>
                <select name="status" id="status" class="form-select form-select-sm" @if (! $report) onchange="this.form.submit()" @endif>
                    <option value="">{{ __('expense.all_statuses') }}</option>
                    @foreach ($statuses as $code)
                        <option value="{{ $code }}" @selected($filters['status'] === $code)>{{ __('expense.status.'.$code) }}</option>
                    @endforeach
                </select>
            </div>
            @if ($report)
            <div class="col-auto">
                <label class="form-label form-label-sm" for="from">{{ __('expense.filter_from') }}</label>
                <input type="date" class="form-control form-control-sm" id="from" name="from" value="{{ $filters['from'] }}">
            </div>
            <div class="col-auto">
                <label class="form-label form-label-sm" for="to">{{ __('expense.filter_to') }}</label>
                <input type="date" class="form-control form-control-sm" id="to" name="to" value="{{ $filters['to'] }}">
            </div>
            @if (! empty($sectionOptions))
                <div class="col-md-2">
                    <label class="form-label form-label-sm" for="section">{{ __('expense.filter_section') }}</label>
                    <select class="form-select form-select-sm" id="section" name="section">
                        <option value="">{{ __('expense.filter_all_sections') }}</option>
                        @foreach ($sectionOptions as $o)
                            <option value="{{ $o['S_ID'] }}" @selected($filters['section'] === (int) $o['S_ID'])>{{ str_repeat('· ', $o['depth']) }}{{ $o['S_CODE'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto form-check mb-1 ms-2">
                    <input class="form-check-input" type="checkbox" id="national" name="national" value="1" @checked($filters['national'])>
                    <label class="form-check-label" for="national" style="font-size:var(--font-size-sm);">{{ __('expense.filter_national') }}</label>
                </div>
            @endif
            <div class="col-auto"><button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-search me-1"></i>{{ __('expense.filter_show') }}</button></div>
            @endif
            @if ($filters['person'])
                <input type="hidden" name="person" value="{{ $filters['person'] }}">
            @endif
        </form>

        @if ($notes->isEmpty())
            <p class="text-muted mb-0">{{ __('expense.empty') }}</p>
        @else
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle" style="font-size:var(--font-size-sm);">
                    <thead>
                        <tr>
                            <th>{{ __('expense.col_number') }}</th>
                            <th>{{ __('expense.col_date') }}</th>
                            <th>{{ __('expense.col_person') }}</th>
                            <th>{{ __('expense.col_section') }}</th>
                            <th>{{ __('expense.col_status') }}</th>
                            <th class="text-end">{{ __('expense.col_amount') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($notes as $n)
                            <tr>
                                <td><a href="{{ route('expense.show', $n->NF_ID) }}" class="fw-semibold text-decoration-none">{{ sprintf('%04d / %02d / %03d', $n->NF_CODE1, $n->NF_CODE2, $n->NF_CODE3) }}</a></td>
                                <td>{{ \Carbon\Carbon::parse($n->NF_CREATE_DATE)->format('d/m/Y') }}</td>
                                <td>{{ mb_strtoupper($n->P_NOM) }} {{ $n->P_PRENOM }}</td>
                                <td>{{ $n->S_CODE }}</td>
                                <td>
                                    <span class="ob-badge {{ $badge[$n->FS_CODE] ?? 'ob-badge-int' }}">{{ __('expense.status.'.$n->FS_CODE) }}</span>
                                    @if ($n->NF_DON)<span class="text-muted ms-1" style="font-size:var(--font-size-xs);">({{ __('expense.donation') }})</span>@endif
                                </td>
                                <td class="text-end text-nowrap">{{ number_format((float) $n->TOTAL_AMOUNT, 2, ',', ' ') }} €</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr class="fw-semibold">
                            <td colspan="5">{{ trans_choice('expense.count', $notes->count(), ['count' => $notes->count()]) }}</td>
                            <td class="text-end text-nowrap">{{ number_format($total, 2, ',', ' ') }} €</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        @endif
    </x-ob-card>
</div>
@endsection
