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
@use('Illuminate\Support\Str')
@extends('layout.app')

@section('title', __('dues.title_dues') . ' | ' . config('app.name'))

@section('content')

@php
    $today       = now()->format('Y-m-d'); // i18n-ignore

    // Payment columns keep the legacy ?order= sort; member columns use the list search sort.
    $sortUrl = fn(string $field) => request()->fullUrlWithQuery(['order' => $field, 'sort' => null, 'dir' => null]);
    $sortIcon = fn(string $field) => '<i class="fas fa-sort' . ($order === $field && ! request('sort') ? '-down active' : '') . ' sort-icon ms-1" aria-hidden="true"></i>';
    $lsSortUrl = fn(string $key) => request()->fullUrlWithQuery(['sort' => $key, 'dir' => request('sort') === $key && request('dir') !== 'desc' ? 'desc' : 'asc']);
    $lsSortIcon = fn(string $key) => '<i class="fas fa-sort' . (request('sort') === $key ? (request('dir') === 'desc' ? '-down' : '-up') . ' active' : '') . ' sort-icon ms-1" aria-hidden="true"></i>';
    $memberCols = [
        'name' => ['label' => __('dues.col_name'), 'class' => ''],
        'statut' => ['label' => __('dues.col_status'), 'class' => ''],
        'section' => ['label' => __('dues.col_section'), 'class' => ''],
        'entree' => ['label' => __('dues.col_entry'), 'class' => ''],
        'fin' => ['label' => __('dues.col_exit'), 'class' => ''],
        'mode' => ['label' => __('dues.mode_label'), 'class' => ''],
    ];
    $shownCols = array_values(array_filter($shown, fn ($k) => isset($memberCols[$k])));
    $toggleKeep = ['year', 'periode'];
@endphp

<x-ob-breadcrumb :items="[
    ['label' => __('dues.title_dues')],
]">
    {{-- The period the sheet records (not a filter): year and period, the search is kept. --}}
    <x-ob-timepicker :year="$year" :years="range($currentYear + 1, $currentYear - 2)" :action="route('dues.index')"
        :periods="$periodes->mapWithKeys(fn ($p) => [$p->P_CODE => ucfirst($p->P_DESCRIPTION)])->all()" :period="$periodeCode" />
    <a class="btn btn-sm btn-light"
       href="{{ route('dues.sepa', request()->only(['year', 'periode', 'section', 'subsections'])) }}"
       title="{{ __('dues.sepa_title') }}">
        <i class="fas fa-university me-1" aria-hidden="true"></i>{{ __('dues.sepa_button') }}
    </a>
</x-ob-breadcrumb>


<x-ob-list-search :list="$searchList" :action="route('dues.index')" :keep="$toggleKeep"
    :export-xls-url="route('dues.export', request()->query())" :export-csv-url="route('dues.export.csv', request()->query())" :export-pdf-url="route('dues.export.pdf', request()->query())">

{{-- ── Table card ──────────────────────────────────────────────────────────── --}}
<x-ob-commandbar
    table-id="cotisationsTable"
    :show-sel-count="true"
    :total="$items->total()"
    :total-label="__('dues.total_label_member')"
    :per-page="$perPage"
    :wrap="false"
>
    <x-slot:actions>
        @include('components.partials.ob-list-bulk', ['list' => $searchList, 'tableId' => 'cotisationsTable'])
        {{-- Everyone ticked has paid: the rows are ticked paid and saved live like any change. --}}
        <button type="button" class="btn btn-sm btn-success mt-2" data-dues-pay-selected>
            <i class="fas fa-check me-1" aria-hidden="true"></i>{{ __('dues.mark_paid') }}
        </button>
        {{-- Direct debits: one payment per debit member without one, on the debit day (#127). --}}
        <details class="ob-bulk-edit ob-bulk mt-2">
            <summary class="btn btn-sm btn-light"><i class="fas fa-university me-1" aria-hidden="true"></i>{{ __('dues.debit_record') }}</summary>
            <form method="POST" action="{{ route('dues.debits') }}">
                @csrf
                <input type="hidden" name="year" value="{{ $year }}">
                <input type="hidden" name="periode" value="{{ $periodeCode }}">
                <input type="hidden" name="section" value="{{ $sectionId }}">
                <input type="hidden" name="subsections" value="{{ $subsections ? 1 : 0 }}">
                <label class="form-label small mb-0 mt-2" for="debit-date">{{ __('dues.debit_date') }}</label>
                <input type="date" id="debit-date" name="date" value="{{ now()->toDateString() }}" class="form-control form-control-sm">
                <button type="submit" class="btn btn-sm btn-primary mt-2">{{ __('dues.debit_save') }}</button>
            </form>
        </details>
    </x-slot:actions>

    @if ($items->isEmpty())
        <div class="ob-table-empty p-4">{{ __('dues.empty_dues') }}</div>
    @else
    <div class="table-responsive" data-ob-table data-ob-table-id="cotisationsTable" data-ob-select
         data-ob-dues data-url="{{ route('dues.rows') }}" data-year="{{ $year }}" data-periode="{{ $periodeCode }}">
        <table class="ob-table" id="cotisationsTable">
            <thead>
                <tr>
                    <th class="ob-select-col noprint"><input type="checkbox" data-check-all aria-label="{{ __('components.select_all_title') }}"></th>
                    @foreach ($shownCols as $key)
                        <th class="{{ $memberCols[$key]['class'] }}">
                            <a href="{{ $lsSortUrl($key) }}" class="text-reset text-decoration-none">
                                {{ $memberCols[$key]['label'] }} {!! $lsSortIcon($key) !!}
                            </a>
                        </th>
                    @endforeach
                    <th style="text-align:center;">
                        <a href="{{ $sortUrl('PC_ID') }}" class="text-reset text-decoration-none">
                            {{ __('dues.col_paid') }} {!! $sortIcon('PC_ID') !!}
                        </a>
                    </th>
                    <th style="text-align:center;width:90px;">{{ __('dues.col_amount') }}</th>
                    <th style="text-align:center;">
                        <a href="{{ $sortUrl('PC_DATE') }}" class="text-reset text-decoration-none">
                            {{ __('dues.col_date_paid') }} {!! $sortIcon('PC_DATE') !!}
                        </a>
                    </th>
                    <th>{{ __('dues.col_comment') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($items as $row)
                    @php
                        $isPaid   = ! is_null($row->PC_DATE);
                        $amtColor = $isPaid ? 'color:var(--ob-ok-ink)' : 'color:var(--bs-secondary)';
                    @endphp
                    <tr id="row-{{ $row->P_ID }}" class="{{ $isPaid ? '' : 'table-light' }}" data-pid="{{ $row->P_ID }}" data-paid="{{ $isPaid ? 1 : 0 }}" data-amount="{{ $isPaid ? (float) $row->MONTANT : 0 }}">

                        <td class="ob-select-col noprint"><input type="checkbox" name="ids[]" form="cotisationsTable_form" value="{{ $row->P_ID }}"
                            class="cotisationsTable-row-check" aria-label="{{ __('components.select_row') }}"></td>
                        @foreach ($shownCols as $key)
                            @switch($key)
                                @case('name')
                                    <td>
                                        <a href="{{ route('personnel.show', $row->P_ID) }}" style="font-size:var(--font-size-sm);">
                                            {{ mb_strtoupper($row->P_NOM) }} {{ Str::ucfirst(mb_strtolower($row->P_PRENOM)) }}
                                        </a>
                                    </td>
                                    @break
                                @case('statut')
                                    <td>
                                        <span class="ob-badge @if($row->P_STATUT === 'BEN') ob-badge-ben @elseif($row->P_STATUT === 'PRES') ob-badge-pres @elseif($row->P_STATUT === 'EXT') ob-badge-ext @else ob-badge-int @endif">
                                            {{ $row->P_STATUT }}
                                        </span>
                                    </td>
                                    @break
                                @case('section')
                                    <td style="font-size:var(--font-size-xs);">{{ $row->S_CODE }}</td>
                                    @break
                                @case('entree')
                                    <td style="font-size:var(--font-size-xs);white-space:nowrap;">
                                        {{ $row->P_DATE_ENGAGEMENT ? \Carbon\Carbon::parse($row->P_DATE_ENGAGEMENT)->format('d/m/Y') : __('common.empty_value') }}
                                    </td>
                                    @break
                                @case('mode')
                                    <td onclick="event.stopPropagation()">
                                        <select class="form-select form-select-sm" style="min-width:9rem;font-size:var(--font-size-xs);"
                                                id="mode-{{ $row->P_ID }}" data-dues-mode aria-label="{{ __('dues.mode_label') }}">
                                            @foreach ($typesPaiement as $tp)
                                                <option value="{{ $tp->TP_ID }}" @selected((int) $row->TP_ID === (int) $tp->TP_ID)>{{ $tp->TP_DESCRIPTION }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    @break
                                @case('fin')
                                    <td style="font-size:var(--font-size-xs);white-space:nowrap;">
                                        {{ $row->P_FIN ? \Carbon\Carbon::parse($row->P_FIN)->format('d/m/Y') : __('common.empty_value') }}
                                    </td>
                                    @break
                            @endswitch
                        @endforeach

                        {{-- Paid checkbox --}}
                        <td style="text-align:center;" onclick="event.stopPropagation()">
                            <div class="form-check d-flex justify-content-center">
                                <input type="checkbox"
                                       class="form-check-input paid-check"
                                       name="payments[{{ $row->P_ID }}]"
                                       id="paid-{{ $row->P_ID }}"
                                       value="1"
                                       data-pid="{{ $row->P_ID }}"
                                       data-today="{{ $today }}"
                                       {{ $isPaid ? 'checked' : '' }}
                                       onchange="onPaidToggle(this)">
                                <span class="ob-dues-state ms-2" data-dues-state role="status" aria-live="polite"></span>
                            </div>
                        </td>

                        {{-- Amount --}}
                        <td style="text-align:center;" onclick="event.stopPropagation()">
                            <input type="number" step="0.01" min="0"
                                   class="form-control form-control-sm text-end"
                                   style="{{ $amtColor }};width:80px;"
                                   name="montant[{{ $row->P_ID }}]"
                                   id="montant-{{ $row->P_ID }}"
                                   value="{{ $row->MONTANT ?? '' }}"
                                   placeholder="0.00"
                                   oninput="onAmountChange(this, {{ $row->P_ID }})">
                        </td>

                        {{-- Date paid --}}
                        <td style="text-align:center;" onclick="event.stopPropagation()">
                            <input type="date"
                                   class="form-control form-control-sm"
                                   style="width:140px;"
                                   name="date_paid[{{ $row->P_ID }}]"
                                   id="date-{{ $row->P_ID }}"
                                   value="{{ $row->PC_DATE ? \Carbon\Carbon::parse($row->PC_DATE)->format('Y-m-d') : '' }}"
                                   onchange="onDateChange(this, {{ $row->P_ID }})">
                        </td>

                        {{-- Comment --}}
                        <td onclick="event.stopPropagation()">
                            <input type="text" maxlength="100"
                                   class="form-control form-control-sm"
                                   name="commentaire[{{ $row->P_ID }}]" id="comment-{{ $row->P_ID }}"
                                   value="{{ $row->COMMENTAIRE ?? '' }}"
                                   placeholder="{{ __('dues.comment_placeholder') }}">
                        </td>

                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    <x-slot:pagination>{{ $items->links() }}</x-slot:pagination>

    {{-- Footer actions --}}
    <x-slot:tools>
        <span id="paidCounter" class="badge bg-success ms-1">{{ __('dues.paid_count', ['count' => $paidCount]) }}</span>
        <span id="pendingCounter" class="badge bg-secondary">{{ __('dues.pending_count', ['count' => $unpaidCount]) }}</span>
        <span class="small">{{ __('dues.total_collected') }} <strong id="paidTotal">{{ \App\Support\Money::format($totalPaid) }}</strong></span>
    </x-slot:tools>

</x-ob-commandbar>
</x-ob-list-search>

@push('scripts')
@php
    $i18n = ['paid' => __('dues.paid_count', ['count' => ':count']), 'pending' => __('dues.pending_count', ['count' => ':count']), 'saving' => __('dues.saving'), 'saved' => __('dues.saved'), 'failed' => __('dues.save_failed')];
@endphp
<script>window.COTIS_I18N = {!! json_encode($i18n) !!};
window.COTIS_STATS = {paid: {{ $paidCount }}, pending: {{ $unpaidCount }}, total: {{ $totalPaid }}};</script>
@vite('resources/js/ob-dues-index.js')
@endpush

@endsection
