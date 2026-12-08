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

@section('title', __('statistics.financial_title') . ' | ' . config('app.name'))

@section('content')

    <x-ob-breadcrumb :items="[
        ['label' => __('statistics.title'), 'url' => route('statistics.dashboard')],
        ['label' => __('statistics.financial_breadcrumb')],
    ]">
        <x-ob-timepicker :from="$from" :to="$to" :action="route('statistics.financial-report')" />
    </x-ob-breadcrumb>
    @include('statistics._financial-tabs', ['active' => 'ledger'])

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

                    return new \Illuminate\Support\HtmlString('<span class="ob-ledger-eur">'.($v < 0 ? '−' : '').e($eur).'</span><span class="ob-ledger-cts">,'.e($cts).'</span>');
                };
                $toggle = fn (string $key) => request()->fullUrlWithQuery(['hide' => ($hidden && in_array($key, $hidden, true))
                    ? (array_values(array_diff($hidden, [$key])) ?: null)
                    : array_merge($hidden, [$key])]);
                // Date of the entry; the time only when the data holds one (expense notes).
                $stamp = function (string $d): string {
                    $c = \Illuminate\Support\Carbon::parse($d);

                    return $c->format('d/m/Y').($c->format('H:i') !== '00:00' ? $c->format(' H\\hi') : '');
                };
                // Opens the member, the activity or the expense note behind an entry; none when its
                // feature is switched off.
                $features = app(\App\Services\FeatureService::class);
                $open = function (string $ref) use ($features): ?string {
                    $name = match ($ref[0]) {
                        'e' => 'event.show',
                        'n' => 'expense.show',
                        default => 'personnel.show',
                    };

                    return $features->routeEnabled($name) ? route($name, substr($ref, 1)) : null;
                };
                $row = fn (array $r, bool $blank = false) => [
                    $amt($r['debit'], $blank), $amt($r['credit'], $blank), $amt($r['balance'], $blank),
                ];
            @endphp
            <div class="ob-ledger" data-ob-ledger>
              <div class="ob-ledger-page">
                <div class="ob-ledger-row ob-ledger-head">
                    <span>{{ __('statistics.financial_col_label') }}</span>
                    <span class="ob-ledger-date">{{ __('statistics.financial_col_date') }}</span>
                    <span class="ob-ledger-num">{{ __('statistics.financial_col_debit') }}</span>
                    <span class="ob-ledger-num">{{ __('statistics.financial_col_credit') }}</span>
                    <span class="ob-ledger-num">{{ __('statistics.financial_col_balance') }}</span>
                </div>

                @foreach ($sections as $section)
                    <details @class(['ob-ledger-fold', 'ob-ledger-section', 'is-hidden' => $section['hidden']]) data-fold="s{{ $section['S_ID'] }}" @if (count($sections) === 1) open @endif>
                        @php [$d, $c, $b] = $row($section); @endphp
                        <summary class="ob-ledger-row" aria-keyshortcuts="H">
                            <span class="ob-ledger-eye" role="presentation" data-ob-hide="{{ $toggle($section['key']) }}"
                               title="{{ __($section['hidden'] ? 'statistics.financial_show_line' : 'statistics.financial_hide_line') }}">
                                <i class="fas {{ $section['hidden'] ? 'fa-eye-slash' : 'fa-eye' }}" aria-hidden="true"></i>
                            </span>
                            <span class="ob-ledger-label"><i class="fas fa-caret-right ob-ledger-caret" aria-hidden="true"></i>{{ $section['label'] }}</span>
                            <span class="ob-ledger-date"></span>
                            <span class="ob-ledger-num">{{ $d }}</span>
                            <span class="ob-ledger-num">{{ $c }}</span>
                            <span class="ob-ledger-num {{ $section['balance'] < 0 ? 'is-neg' : '' }}">{{ $b }}</span>
                        </summary>

                        @foreach ($section['types'] as $group)
                            <details @class(['ob-ledger-fold', 'ob-ledger-type', 'is-hidden' => $group['hidden']]) data-fold="s{{ $section['S_ID'] }}.{{ $group['type'] }}">
                                @php [$d, $c, $b] = $row($group); @endphp
                                <summary class="ob-ledger-row" aria-keyshortcuts="H">
                                    <span class="ob-ledger-eye" role="presentation" data-ob-hide="{{ $toggle($group['key']) }}"
                               title="{{ __($group['hidden'] ? 'statistics.financial_show_line' : 'statistics.financial_hide_line') }}">
                                <i class="fas {{ $group['hidden'] ? 'fa-eye-slash' : 'fa-eye' }}" aria-hidden="true"></i>
                            </span>
                                    <span class="ob-ledger-label"><i class="fas fa-caret-right ob-ledger-caret" aria-hidden="true"></i>{{ __('statistics.financial_type_'.$group['type']) }}</span>
                            <span class="ob-ledger-date"></span>
                                    <span class="ob-ledger-num">{{ $d }}</span>
                                    <span class="ob-ledger-num">{{ $c }}</span>
                                    <span class="ob-ledger-num {{ $group['balance'] < 0 ? 'is-neg' : '' }}">{{ $b }}</span>
                                </summary>
                                @foreach ($group['lines'] as $line)
                                    @php [$d, $c, $b] = $row($line, true); @endphp
                                    <div @class(['ob-ledger-row', 'ob-ledger-line', 'is-hidden' => $line['hidden']])>
                                        <a class="ob-ledger-eye" href="{{ $toggle($line['key']) }}"
                                           title="{{ __($line['hidden'] ? 'statistics.financial_show_line' : 'statistics.financial_hide_line') }}"
                                           aria-label="{{ __($line['hidden'] ? 'statistics.financial_show_line' : 'statistics.financial_hide_line') }}: {{ $line['label'] }}">
                                            <i class="fas {{ $line['hidden'] ? 'fa-eye-slash' : 'fa-eye' }}" aria-hidden="true"></i>
                                        </a>
                                        <span class="ob-ledger-label">@if ($url = $open($line['ref']))<a class="ob-ledger-open" href="{{ $url }}">{{ $line['label'] }}</a>@else{{ $line['label'] }}@endif</span>
                                        <span class="ob-ledger-date">@if ($line['date']){{ $stamp($line['date']) }}@endif</span>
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
                            <span class="ob-ledger-date"></span>
                    <span class="ob-ledger-num">{{ $d }}</span>
                    <span class="ob-ledger-num">{{ $c }}</span>
                    <span class="ob-ledger-num {{ $totals['balance'] < 0 ? 'is-neg' : '' }}">{{ $b }}</span>
                </div>
                {{-- Unused ruled lines at the foot of the page. --}}
                @for ($i = 0; $i < 3; $i++)
                    <div class="ob-ledger-row ob-ledger-blank" aria-hidden="true"><span></span><span class="ob-ledger-date"></span><span class="ob-ledger-num"></span><span class="ob-ledger-num"></span><span class="ob-ledger-num"></span></div>
                @endfor
              </div>
            </div>
        @endif
    </div>

@endsection
