@extends('layout.app')

@section('title', __('dues.title_dues') . ' | ' . config('app.name'))

@section('content')

@php
    $today       = now()->format('Y-m-d'); // i18n-ignore
    $paidCount   = $items->whereNotNull('PC_DATE')->count();
    $unpaidCount = $items->whereNull('PC_DATE')->count();
    $totalPaid   = $items->whereNotNull('PC_DATE')->sum('MONTANT');

    // Payment columns keep the legacy ?order= sort; member columns use the list search sort.
    $sortUrl = fn(string $field) => request()->fullUrlWithQuery(['order' => $field, 'sort' => null, 'dir' => null]);
    $sortIcon = fn(string $field) => '<i class="fas fa-sort' . ($order === $field && ! request('sort') ? '-down active' : '') . ' sort-icon ms-1" aria-hidden="true"></i>';
    $lsSortUrl = fn(string $key) => request()->fullUrlWithQuery(['sort' => $key, 'dir' => request('sort') === $key && request('dir') !== 'desc' ? 'desc' : 'asc']);
    $lsSortIcon = fn(string $key) => '<i class="fas fa-sort' . (request('sort') === $key ? (request('dir') === 'desc' ? '-down' : '-up') . ' active' : '') . ' sort-icon ms-1" aria-hidden="true"></i>';
    $memberCols = [
        'name' => ['label' => __('dues.col_name'), 'class' => ''],
        'statut' => ['label' => __('dues.col_status'), 'class' => 'd-none d-md-table-cell'],
        'section' => ['label' => __('dues.col_section'), 'class' => 'd-none d-lg-table-cell'],
        'entree' => ['label' => __('dues.col_entry'), 'class' => 'd-none d-lg-table-cell'],
        'fin' => ['label' => __('dues.col_exit'), 'class' => 'd-none d-lg-table-cell'],
    ];
    $shownCols = array_values(array_filter($shown, fn ($k) => isset($memberCols[$k])));
    $toggleKeep = ['year', 'periode', 'type_paiement', 'paid', 'include_old'];
@endphp

<x-ob-breadcrumb :items="[
    ['label' => __('dues.title_dues')],
]">
    <button type="button" class="btn btn-sm btn-light" onclick="window.print()" title="{{ __('common.print') }}" aria-label="{{ __('common.print') }}">
        <i class="fas fa-print" aria-hidden="true"></i>
    </button>
    <a class="btn btn-sm btn-light"
       href="{{ route('dues.sepa', request()->only(['year', 'periode', 'section', 'subsections'])) }}"
       title="{{ __('dues.sepa_title') }}">
        <i class="fas fa-university me-1" aria-hidden="true"></i>{{ __('dues.sepa_button') }}
    </a>
</x-ob-breadcrumb>

{{-- Toggle form: its fields sit in the sheet footer (form="duesToggles"), outside the save form. --}}
<form method="GET" action="{{ route('dues.index') }}" id="duesToggles" hidden>
    @include('components.partials.ob-list-search-hidden', ['except' => $toggleKeep])
</form>

<x-ob-list-search :list="$searchList" :action="route('dues.index')" :keep="$toggleKeep"
    :export-xls-url="route('dues.export')">

{{-- ── Table card ──────────────────────────────────────────────────────────── --}}
<x-ob-commandbar
    table-id="cotisationsTable"
    :total="$items->count()"
    :total-label="__('dues.total_label_member')"
    action="{{ route('dues.save') }}"
    :wrap="true"
    :show-sel-count="false">

    {{-- Hidden filter params so the save redirect goes back to the same view --}}
    <input type="hidden" name="year"          value="{{ $year }}">
    <input type="hidden" name="periode"       value="{{ $periodeCode }}">
    <input type="hidden" name="section"       value="{{ $sectionId }}">
    <input type="hidden" name="subsections"   value="{{ $subsections ? 1 : 0 }}">
    <input type="hidden" name="type_paiement" value="{{ $tpId }}">
    <input type="hidden" name="paid"          value="{{ $paid }}">
    <input type="hidden" name="include_old"   value="{{ $includeOld ? 1 : 0 }}">
    @include('components.partials.ob-list-search-hidden', ['except' => ['year', 'periode', 'section', 'subsections', 'type_paiement', 'paid', 'include_old', 'order']])

    @foreach ($items as $row)
        <input type="hidden" name="people[]" value="{{ $row->P_ID }}">
    @endforeach

    @if ($items->isEmpty())
        <div class="ob-table-empty p-4">{{ __('dues.empty_dues') }}</div>
    @else
    <div class="table-responsive">
        <table class="ob-table" id="cotisationsTable">
            <thead>
                <tr>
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
                    <th class="d-none d-xl-table-cell">{{ __('dues.col_comment') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($items as $row)
                    @php
                        $isPaid   = ! is_null($row->PC_DATE);
                        $amtColor = $isPaid ? 'color:var(--bs-success)' : 'color:var(--bs-secondary)';
                    @endphp
                    <tr id="row-{{ $row->P_ID }}" class="{{ $isPaid ? '' : 'table-light' }}">

                        @foreach ($shownCols as $key)
                            @switch($key)
                                @case('name')
                                    <td>
                                        <a href="{{ route('personnel.show', $row->P_ID) }}" style="font-size:var(--font-size-sm);">
                                            {{ strtoupper($row->P_NOM) }} {{ ucfirst(strtolower($row->P_PRENOM)) }}
                                        </a>
                                    </td>
                                    @break
                                @case('statut')
                                    <td class="d-none d-md-table-cell">
                                        <span class="ob-badge @if($row->P_STATUT === 'BEN') ob-badge-ben @elseif($row->P_STATUT === 'PRES') ob-badge-pres @elseif($row->P_STATUT === 'EXT') ob-badge-ext @else ob-badge-int @endif">
                                            {{ $row->P_STATUT }}
                                        </span>
                                    </td>
                                    @break
                                @case('section')
                                    <td class="d-none d-lg-table-cell" style="font-size:var(--font-size-xs);">{{ $row->S_CODE }}</td>
                                    @break
                                @case('entree')
                                    <td class="d-none d-lg-table-cell" style="font-size:var(--font-size-xs);white-space:nowrap;">
                                        {{ $row->P_DATE_ENGAGEMENT ? \Carbon\Carbon::parse($row->P_DATE_ENGAGEMENT)->format('d/m/Y') : __('common.empty_value') }}
                                    </td>
                                    @break
                                @case('fin')
                                    <td class="d-none d-lg-table-cell" style="font-size:var(--font-size-xs);white-space:nowrap;">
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
                                   onchange="onAmountChange(this, {{ $row->P_ID }})">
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
                        <td class="d-none d-xl-table-cell" onclick="event.stopPropagation()">
                            <input type="text" maxlength="100"
                                   class="form-control form-control-sm"
                                   name="commentaire[{{ $row->P_ID }}]"
                                   value="{{ $row->COMMENTAIRE ?? '' }}"
                                   placeholder="{{ __('dues.comment_placeholder') }}">
                        </td>

                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
    @endif

    {{-- Footer actions --}}
    <x-slot:actions>
        <div class="d-inline-flex flex-wrap gap-1 align-items-center noprint">
            <select name="periode" form="duesToggles" class="form-select form-select-sm w-auto" onchange="this.form.submit()" aria-label="{{ __('dues.period_label') }}">
                @foreach ($periodes as $p)
                    <option value="{{ $p->P_CODE }}" @selected($periodeCode === $p->P_CODE)>{{ ucfirst($p->P_DESCRIPTION) }}</option>
                @endforeach
            </select>
            <select name="year" form="duesToggles" class="form-select form-select-sm w-auto" onchange="this.form.submit()" aria-label="{{ __('dues.year_label') }}">
                @for ($y = $currentYear - 2; $y <= $currentYear + 1; $y++)
                    <option value="{{ $y }}" @selected($year === $y)>{{ $y }}</option>
                @endfor
            </select>
            <select name="type_paiement" form="duesToggles" class="form-select form-select-sm w-auto" onchange="this.form.submit()" aria-label="{{ __('dues.mode_label') }}">
                <option value="ALL" @selected($tpId === 'ALL')>{{ __('dues.all_modes') }}</option>
                @foreach ($typesPaiement as $tp)
                    <option value="{{ $tp->TP_ID }}" @selected((string) $tpId === (string) $tp->TP_ID)>{{ $tp->TP_DESCRIPTION }}</option>
                @endforeach
            </select>
            <select name="paid" form="duesToggles" class="form-select form-select-sm w-auto" onchange="this.form.submit()" aria-label="{{ __('dues.col_paid') }}">
                <option value="2" @selected($paid === '2')>{{ __('dues.show_all') }}</option>
                <option value="0" @selected($paid === '0')>{{ __('dues.not_paid') }}</option>
                <option value="1" @selected($paid === '1')>{{ __('dues.paid_recorded') }}</option>
            </select>
            <select name="include_old" form="duesToggles" class="form-select form-select-sm w-auto" onchange="this.form.submit()" aria-label="{{ __('dues.archived') }}">
                <option value="0" @selected(! $includeOld)>{{ __('dues.active_only') }}</option>
                <option value="1" @selected($includeOld)>{{ __('dues.with_archived') }}</option>
            </select>
            <noscript><button type="submit" form="duesToggles" class="btn btn-sm btn-secondary">{{ __('dues.filter') }}</button></noscript>
        </div>
        <div class="form-check d-flex align-items-center gap-2 noprint">
            <input type="checkbox" id="checkAllBox" class="form-check-input"
                   onchange="toggleCheckAll(this)">
            <label for="checkAllBox" class="form-check-label" style="font-size:var(--font-size-sm);">
                {{ __('dues.check_all') }}
            </label>
        </div>
        <span id="paidCounter" class="badge bg-success ms-1">{{ __('dues.paid_count', ['count' => $paidCount]) }}</span>
        <span class="badge bg-secondary">{{ __('dues.pending_count', ['count' => $unpaidCount]) }}</span>
        @if ($totalPaid > 0)
            <span class="small">{{ __('dues.total_collected') }} <strong>{{ \App\Support\Money::format($totalPaid) }}</strong></span>
        @endif
        @if (!$items->isEmpty())
        <button type="submit" class="btn btn-sm btn-success">
            <i class="fas fa-save me-1" aria-hidden="true"></i> {{ __('dues.save') }}
        </button>
        @endif
    </x-slot:actions>

</x-ob-commandbar>
</x-ob-list-search>

@push('scripts')
<script>window.COTIS_PAID_COUNT = {{ $paidCount }};</script>
@vite('resources/js/ob-dues-index.js')
@endpush

@endsection
