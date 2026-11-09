@extends('layout.app')

@section('title', __('statistics.financial_title') . ' | ' . config('app.name'))

@section('content')

    <x-ob-breadcrumb :items="[
        ['label' => __('statistics.title'), 'url' => route('statistics.dashboard')],
        ['label' => __('statistics.financial_breadcrumb')],
    ]">
        <x-ob-timepicker :from="$from" :to="$to" :action="route('statistics.financial-report')" />
    </x-ob-breadcrumb>

    {{-- Out tray: the export tabs of the lists, on the ledger's top edge. --}}
    <div class="ob-ls-tabs mt-3" role="group" aria-label="{{ __('list_search.export') }}">
        <span class="ob-ls-out">
            @foreach ([['xls', 'fa-file-excel', 'statistics.financial-report.export.xls'], ['csv', 'fa-file-csv', 'statistics.financial-report.export.csv']] as [$format, $icon, $route])
                <a class="ob-ls-tab ob-ls-out-tab" href="{{ route($route, request()->query()) }}"
                   title="{{ __('list_search.export_'.$format) }}" aria-label="{{ __('list_search.export_'.$format) }}">
                    <i class="fas {{ $icon }}" aria-hidden="true"></i>
                    <span aria-hidden="true">{{ strtoupper($format) }}</span>
                </a>
            @endforeach
        </span>
    </div>

    <div class="mx-3">
        @if (empty($sections))
            <div class="ob-widget-card">
                <div class="ob-widget-card-body">
                    <p class="ob-widget-empty mb-0">{{ __('statistics.financial_no_data') }}</p>
                </div>
            </div>
        @else
            @php
                // Euros and cents in their own ruled columns, like a bookkeeping page; zero stays blank.
                $amt = function (float $v, bool $blank = false): \Illuminate\Support\HtmlString {
                    if ($blank && abs($v) < 0.005) {
                        return new \Illuminate\Support\HtmlString('<span class="ob-ledger-eur"></span><span class="ob-ledger-cts"></span>');
                    }
                    [$eur, $cts] = explode(',', number_format(abs($v), 2, ',', "\u{202F}"));

                    return new \Illuminate\Support\HtmlString('<span class="ob-ledger-eur">'.($v < 0 ? '−' : '').e($eur).'</span><span class="ob-ledger-cts">'.e($cts).'</span>');
                };
                $row = fn (array $r, bool $blank = false) => [
                    $amt($r['debit'], $blank), $amt($r['credit'], $blank), $amt($r['balance'], $blank),
                ];
            @endphp
            <div class="ob-ledger">
              <div class="ob-ledger-page">
                <div class="ob-ledger-row ob-ledger-head">
                    <span>{{ __('statistics.financial_col_label') }}</span>
                    <span class="ob-ledger-num">{{ __('statistics.financial_col_debit') }}</span>
                    <span class="ob-ledger-num">{{ __('statistics.financial_col_credit') }}</span>
                    <span class="ob-ledger-num">{{ __('statistics.financial_col_balance') }}</span>
                </div>

                @foreach ($sections as $section)
                    <details class="ob-ledger-fold ob-ledger-section" @if (count($sections) === 1) open @endif>
                        @php [$d, $c, $b] = $row($section); @endphp
                        <summary class="ob-ledger-row">
                            <span class="ob-ledger-label"><i class="fas fa-caret-right ob-ledger-caret" aria-hidden="true"></i>{{ $section['label'] }}</span>
                            <span class="ob-ledger-num">{{ $d }}</span>
                            <span class="ob-ledger-num">{{ $c }}</span>
                            <span class="ob-ledger-num {{ $section['balance'] < 0 ? 'is-neg' : '' }}">{{ $b }}</span>
                        </summary>

                        @foreach ($section['types'] as $group)
                            <details class="ob-ledger-fold ob-ledger-type">
                                @php [$d, $c, $b] = $row($group); @endphp
                                <summary class="ob-ledger-row">
                                    <span class="ob-ledger-label"><i class="fas fa-caret-right ob-ledger-caret" aria-hidden="true"></i>{{ __('statistics.financial_type_'.$group['type']) }}</span>
                                    <span class="ob-ledger-num">{{ $d }}</span>
                                    <span class="ob-ledger-num">{{ $c }}</span>
                                    <span class="ob-ledger-num {{ $group['balance'] < 0 ? 'is-neg' : '' }}">{{ $b }}</span>
                                </summary>
                                @foreach ($group['lines'] as $line)
                                    @php [$d, $c, $b] = $row($line, true); @endphp
                                    <div class="ob-ledger-row ob-ledger-line">
                                        <span class="ob-ledger-label">{{ $line['label'] }}</span>
                                        <span class="ob-ledger-num">{{ $d }}</span>
                                        <span class="ob-ledger-num">{{ $c }}</span>
                                        <span class="ob-ledger-num {{ $line['balance'] < 0 ? 'is-neg' : '' }}">{{ $b }}</span>
                                    </div>
                                @endforeach
                            </details>
                        @endforeach
                    </details>
                @endforeach

                @php [$d, $c, $b] = $row($totals); @endphp
                <div class="ob-ledger-row ob-ledger-total">
                    <span class="ob-ledger-label">{{ __('statistics.financial_grand_total') }}</span>
                    <span class="ob-ledger-num">{{ $d }}</span>
                    <span class="ob-ledger-num">{{ $c }}</span>
                    <span class="ob-ledger-num {{ $totals['balance'] < 0 ? 'is-neg' : '' }}">{{ $b }}</span>
                </div>
                {{-- Unused ruled lines at the foot of the page. --}}
                @for ($i = 0; $i < 3; $i++)
                    <div class="ob-ledger-row ob-ledger-blank" aria-hidden="true"><span></span><span class="ob-ledger-num"></span><span class="ob-ledger-num"></span><span class="ob-ledger-num"></span></div>
                @endfor
              </div>
            </div>
        @endif
    </div>

@endsection
