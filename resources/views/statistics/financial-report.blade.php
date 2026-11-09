@extends('layout.app')

@section('title', __('statistics.financial_title') . ' | ' . config('app.name'))

@section('content')

    <x-ob-breadcrumb :items="[
        ['label' => __('statistics.title'), 'url' => route('statistics.dashboard')],
        ['label' => __('statistics.financial_breadcrumb')],
    ]">

        <button type="button" class="btn btn-sm btn-light" onclick="window.print()" title="{{ __('common.print') }}" aria-label="{{ __('common.print') }}">
            <i class="fas fa-print" aria-hidden="true"></i>
        </button>
        <a class="btn btn-sm btn-light"
           href="{{ route('statistics.financial-report.export.xls', request()->query()) }}"
           title="{{ __('components.export_xls_title') }}" aria-label="{{ __('components.export_xls_title') }}">
            <i class="far fa-file-excel" style="color:var(--ob-excel);"></i>
        </a>
        <a class="btn btn-sm btn-light"
           href="{{ route('statistics.financial-report.export.csv', request()->query()) }}"
           title="{{ __('components.export_csv_title') }}" aria-label="{{ __('components.export_csv_title') }}">
            <i class="fas fa-file-csv" style="color:var(--ob-muted);"></i>
        </a>
    </x-ob-breadcrumb>

    {{-- Report parameters (not a list filter): section and period of the report. --}}
    <form method="GET" action="{{ route('statistics.financial-report') }}" class="ob-finrep-params mx-3 mt-2 d-flex flex-wrap gap-2 align-items-end">
            @feature('multi_site')
            <div class="ob-finrep-field">
                <label for="finrep-section">{{ __('statistics.financial_col_section') }}</label>
                <x-ob-section-select :selected="$sectionId" id="finrep-section"
                    all-label="{{ __('statistics.financial_all_sections') }}" />
            </div>
            @endfeature

            <div class="ob-finrep-field">
                <label for="finrep-from">{{ __('statistics.financial_from') }}</label>
                <input type="date" id="finrep-from" name="from" value="{{ $from }}"
                       class="form-control form-control-sm">
            </div>

            <div class="ob-finrep-field">
                <label for="finrep-to">{{ __('statistics.financial_to') }}</label>
                <input type="date" id="finrep-to" name="to" value="{{ $to }}"
                       class="form-control form-control-sm">
            </div>

            <div class="d-flex align-items-end">
                <button type="submit" class="btn btn-sm btn-primary">
                    <i class="fas fa-filter me-1" aria-hidden="true"></i>{{ __('statistics.financial_show') }}
                </button>
            </div>
    </form>

    <div class="mx-3 mt-3">
        @if (empty($sections))
            <div class="ob-widget-card">
                <div class="ob-widget-card-body">
                    <p class="ob-widget-empty mb-0">{{ __('statistics.financial_no_data') }}</p>
                </div>
            </div>
        @else
            @php $fmt = fn ($v) => \App\Support\Money::format($v); @endphp
            <div class="ob-ledger" role="table" aria-label="{{ __('statistics.financial_title') }}">
                <div class="ob-ledger-row ob-ledger-head" role="row">
                    <span role="columnheader">{{ __('statistics.financial_col_label') }}</span>
                    <span role="columnheader" class="ob-ledger-num">{{ __('statistics.financial_col_debit') }}</span>
                    <span role="columnheader" class="ob-ledger-num">{{ __('statistics.financial_col_credit') }}</span>
                    <span role="columnheader" class="ob-ledger-num">{{ __('statistics.financial_col_balance') }}</span>
                </div>

                @foreach ($sections as $section)
                    <details class="ob-ledger-fold ob-ledger-section" @if (count($sections) === 1) open @endif>
                        <summary class="ob-ledger-row" role="row">
                            <span class="ob-ledger-label"><i class="fas fa-chevron-right ob-ledger-caret" aria-hidden="true"></i>{{ $section['label'] }}</span>
                            <span class="ob-ledger-num">{{ $fmt($section['debit']) }}</span>
                            <span class="ob-ledger-num">{{ $fmt($section['credit']) }}</span>
                            <span class="ob-ledger-num ob-ledger-balance {{ $section['balance'] < 0 ? 'is-neg' : '' }}">{{ $fmt($section['balance']) }}</span>
                        </summary>

                        @foreach ($section['types'] as $group)
                            <details class="ob-ledger-fold ob-ledger-type">
                                <summary class="ob-ledger-row" role="row">
                                    <span class="ob-ledger-label"><i class="fas fa-chevron-right ob-ledger-caret" aria-hidden="true"></i>{{ __('statistics.financial_type_'.$group['type']) }}</span>
                                    <span class="ob-ledger-num">{{ $fmt($group['debit']) }}</span>
                                    <span class="ob-ledger-num">{{ $fmt($group['credit']) }}</span>
                                    <span class="ob-ledger-num ob-ledger-balance {{ $group['balance'] < 0 ? 'is-neg' : '' }}">{{ $fmt($group['balance']) }}</span>
                                </summary>
                                @foreach ($group['lines'] as $line)
                                    <div class="ob-ledger-row ob-ledger-line" role="row">
                                        <span class="ob-ledger-label">{{ $line['label'] }}</span>
                                        <span class="ob-ledger-num">{{ $line['debit'] > 0 ? $fmt($line['debit']) : '' }}</span>
                                        <span class="ob-ledger-num">{{ $line['credit'] > 0 ? $fmt($line['credit']) : '' }}</span>
                                        <span class="ob-ledger-num ob-ledger-balance {{ $line['balance'] < 0 ? 'is-neg' : '' }}">{{ $fmt($line['balance']) }}</span>
                                    </div>
                                @endforeach
                            </details>
                        @endforeach
                    </details>
                @endforeach

                <div class="ob-ledger-row ob-ledger-total" role="row">
                    <span class="ob-ledger-label">{{ __('statistics.financial_grand_total') }}</span>
                    <span class="ob-ledger-num">{{ $fmt($totals['debit']) }}</span>
                    <span class="ob-ledger-num">{{ $fmt($totals['credit']) }}</span>
                    <span class="ob-ledger-num ob-ledger-balance {{ $totals['balance'] < 0 ? 'is-neg' : '' }}">{{ $fmt($totals['balance']) }}</span>
                </div>
            </div>

            <p class="text-muted mt-2" style="font-size:var(--font-size-sm)">
                <i class="fas fa-circle-info me-1"></i>{{ __('statistics.financial_footnote') }}
            </p>
        @endif
    </div>

@endsection
