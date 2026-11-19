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

@section('title', __('dues.sepa_title') . ' | ' . config('app.name'))

@section('content')

@php
    $filters = ['year' => $year, 'periode' => $periodeCode, 'section' => $sectionId, 'subsections' => $subsections ? 1 : 0];
    $maskIban = fn (string $iban) => substr($iban, 0, 4) . ' •••• ' . substr($iban, -4);
    $defaultDate = now()->addWeekdays(5)->toDateString();
    $kinds = [
        'debit' => ['data' => $debits, 'icon' => 'hand-holding-usd', 'account' => 'sepa_account_credit', 'date' => 'sepa_date_debit'],
        'transfer' => ['data' => $transfers, 'icon' => 'exchange-alt', 'account' => 'sepa_account_debit', 'date' => 'sepa_date_transfer'],
    ];
@endphp

<x-ob-breadcrumb :items="[
    ['label' => __('dues.title_dues'), 'url' => route('dues.index', $filters)],
    ['label' => __('dues.sepa_title')],
]"/>

<div class="mx-3 mt-3">

    {{-- Period picker (same filters as the Cotisations page) --}}
    <form method="GET" action="{{ route('dues.sepa') }}" class="d-flex flex-wrap align-items-end gap-2 mb-3">
        @feature('multi_site')
        <div>
            <x-ob-section-select :selected="$sectionId" all-label="{{ __('dues.all_sections') }}" :auto-submit="true" />
        </div>
        @endfeature
        <div>
            <label class="form-label form-label-sm mb-0" for="sepa-periode">{{ __('dues.sepa_period') }}</label>
            <select id="sepa-periode" name="periode" class="form-select form-select-sm" onchange="this.form.submit()">
                @foreach ($periodes as $p)
                    <option value="{{ $p->P_CODE }}" @selected($periodeCode === $p->P_CODE)>{{ ucfirst($p->P_DESCRIPTION) }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label class="form-label form-label-sm mb-0" for="sepa-year">{{ __('dues.sepa_year') }}</label>
            <select id="sepa-year" name="year" class="form-select form-select-sm" onchange="this.form.submit()">
                @for ($y = now()->year - 2; $y <= now()->year + 1; $y++)
                    <option value="{{ $y }}" @selected($year === $y)>{{ $y }}</option>
                @endfor
            </select>
        </div>
        <input type="hidden" name="subsections" value="{{ $subsections ? 1 : 0 }}">
    </form>

    <p class="text-muted small">{{ __('dues.sepa_intro') }}</p>

    @if ($missingSettings)
        <div class="alert alert-warning small">
            <i class="fas fa-exclamation-triangle me-1"></i>{{ __('dues.sepa_missing_settings') }}
            @if (auth()->user()->hasPermission(14))
                <a href="{{ route('admin.settings') }}" class="alert-link ms-1">{{ __('dues.sepa_open_settings') }}</a>
            @endif
        </div>
    @endif
    @unless (app(\App\Services\FeatureService::class)->isEnabled('bank_accounts'))
        <div class="alert alert-warning small">
            <i class="fas fa-exclamation-triangle me-1"></i>{{ __('dues.sepa_bank_feature_off') }}
        </div>
    @endunless
    @if ($accounts->isEmpty())
        <div class="alert alert-warning small">
            <i class="fas fa-exclamation-triangle me-1"></i>{{ __('dues.sepa_no_account') }}
        </div>
    @endif

    <div class="row g-3">
    @foreach ($kinds as $kind => $k)
        @php
            $included = $k['data']['included'];
            $excluded = $k['data']['excluded'];
            $blocked = $accounts->isEmpty() || $included->isEmpty()
                || in_array('sepa_creditor_name', $missingSettings, true)
                || ($kind === 'debit' && in_array('sepa_creditor_id', $missingSettings, true));
        @endphp
        <div class="col-12 col-xl-6">
            <x-ob-card class="h-100" :title="__('dues.sepa_'.$kind.'_title')" :icon="$k['icon']" body-class="p-0">
                <x-slot:actions>
                    <span class="ob-badge ob-badge-int">{{ __('dues.sepa_count', ['count' => $included->count()]) }}</span>
                    <strong class="small">{{ \App\Support\Money::format($included->sum('amount')) }}</strong>
                </x-slot:actions>

                <div class="p-3 small text-muted">{{ __('dues.sepa_'.$kind.'_help') }}</div>

                @if ($excluded->isNotEmpty())
                    <div class="alert alert-warning small mx-3">
                        <div class="fw-semibold mb-1">{{ __('dues.sepa_excluded', ['count' => $excluded->count()]) }}</div>
                        <ul class="mb-0 ps-3">
                            @foreach ($excluded as $op)
                                <li>
                                    <a href="{{ route('personnel.show', [$op['p_id'], 'tab' => 'dues']) }}">{{ $op['name'] }}</a>
                                    : {{ __('dues.sepa_reason_'.$op['reason']) }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                @if ($included->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-sm mb-0 small align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-3">{{ __('dues.col_name') }}</th>
                                    <th>{{ __('dues.sepa_col_iban') }}</th>
                                    <th class="text-end pe-3">{{ __('dues.sepa_col_amount') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($included as $op)
                                    <tr>
                                        <td class="ps-3">{{ $op['name'] }}</td>
                                        <td class="font-monospace">{{ $maskIban($op['iban']) }}</td>
                                        <td class="text-end pe-3">{{ \App\Support\Money::format($op['amount']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <p class="ob-widget-empty px-3">{{ __('dues.sepa_empty') }}</p>
                @endif

                <form method="POST" action="{{ route('dues.sepa.download', array_merge(['kind' => $kind], $filters)) }}"
                      class="row g-2 align-items-end p-3 border-top" data-ob-no-busy>
                    @csrf
                    <div class="col-12 col-sm-6">
                        <label class="form-label form-label-sm" for="sepa-{{ $kind }}-account">{{ __('dues.'.$k['account']) }}</label>
                        <select id="sepa-{{ $kind }}-account" name="account" class="form-select form-select-sm" @disabled($accounts->isEmpty())>
                            @foreach ($accounts as $a)
                                <option value="{{ $a->S_ID }}" @selected($defaultAccount === $a->S_ID)>{{ $a->S_CODE }} · {{ $maskIban($a->IBAN) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-7 col-sm-3">
                        <label class="form-label form-label-sm" for="sepa-{{ $kind }}-date">{{ __('dues.'.$k['date']) }}</label>
                        <input type="date" id="sepa-{{ $kind }}-date" name="date" value="{{ $defaultDate }}"
                               min="{{ now()->toDateString() }}" class="form-control form-control-sm" required>
                    </div>
                    <div class="col-5 col-sm-3 text-end">
                        <button type="submit" class="btn btn-sm btn-primary w-100" @disabled($blocked)>
                            <i class="fas fa-download me-1"></i>{{ __('dues.sepa_download') }}
                        </button>
                    </div>
                </form>
            </x-ob-card>
        </div>
    @endforeach
    </div>
</div>

@endsection
