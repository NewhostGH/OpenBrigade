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
@extends($obLayout ?? 'layout.app')

@section('title', ($number ?? __('expense.new')) . ' | ' . __('expense.title') . ' | ' . config('app.name'))

@section('content')
<x-ob-breadcrumb :items="[
    ['label' => __('expense.title'), 'url' => route('expense.index')],
    ['label' => $number ?? __('expense.new')],
]">
        <div class="d-flex gap-2 flex-wrap noprint">
            @foreach ($actions as $action)
                @if ($action === 'reject')
                    <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal">
                        <i class="fas fa-times me-1"></i>{{ __('expense.action.reject') }}
                    </button>
                @elseif ($action !== 'submit' || ! $editable)
                    @php
                        $label = in_array($action, ['validate', 'validate1'], true) && in_array($note->FS_CODE, ['VAL', 'VAL1'], true) ? 'validate_second' : $action;
                    @endphp
                    <form method="POST" action="{{ route('expense.action', [$note->NF_ID, $action]) }}" data-confirm="{{ __('expense.action_confirm.'.$label) }}">
                        @csrf
                        <button type="submit" class="btn btn-sm {{ in_array($action, ['validate', 'validate1', 'reimburse'], true) ? 'btn-success' : 'btn-outline-secondary' }}">
                            {{ __('expense.action.'.$label) }}
                        </button>
                    </form>
                @endif
            @endforeach
            @if ($note !== null)
                <button type="button" class="btn btn-sm btn-outline-secondary" data-expense-pdf="{{ route('expense.pdf', $note->NF_ID) }}" data-error="{{ __('expense.pdf.error') }}">
                    <i class="fas fa-file-pdf me-1"></i>{{ __('expense.pdf.download') }}
                </button>
            @endif
            @if ($canDelete ?? false)
                <form method="POST" action="{{ route('expense.destroy', $note->NF_ID) }}" data-confirm="{{ __('expense.delete_confirm') }}">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash me-1"></i>{{ __('expense.delete') }}</button>
                </form>
            @endif
            <a href="{{ route('expense.index') }}" class="btn btn-sm btn-light"><i class="fas fa-arrow-left me-1"></i>{{ __('common.back') }}</a>
        </div>
</x-ob-breadcrumb>

@php
    $v = fn (string $k, $default = null) => old($k, $note->{$k} ?? $default);
    $prices = $types->mapWithKeys(fn ($t) => [$t->TF_CODE => (float) $t->TF_PRIX_UNITAIRE])->all();
    $rows = old('lines', array_map(fn ($l) => ['date' => $l->NFD_DATE_FRAIS, 'type' => $l->TF_CODE, 'qty' => $l->QUANTITE,
        'amount' => $l->AMOUNT, 'place' => $l->LIEU, 'description' => $l->NFD_DESCRIPTION], $lines));
@endphp

<div class="mt-3 px-3 ob-ticket-wrap">

    <div class="ob-ticket">
        <header class="ob-ticket-head">
            <div class="ob-ticket-who">
                <span class="ob-ticket-kicker">{{ __('expense.col_person') }}</span>
                <strong>{{ $person->P_PRENOM }} {{ mb_strtoupper($person->P_NOM) }}</strong>
                @if ($note)<span class="ob-ticket-date">{{ \Carbon\Carbon::parse($note->NF_CREATE_DATE)->format('d/m/Y') }}</span>@endif
            </div>
            @if ($note)
                <x-ob-stamp :tone="['REMB' => 'ok', 'REJ' => 'red', 'ANN' => 'red'][$note->FS_CODE] ?? 'ink'">{{ __('expense.status.'.$note->FS_CODE) }}</x-ob-stamp>
            @endif
        </header>

        <x-ob-form-errors />

        <form method="POST" action="{{ $note ? route('expense.update', $note->NF_ID) : route('expense.store') }}" id="expenseForm">
            @csrf
            @if ($note) @method('PUT') @else <input type="hidden" name="person" value="{{ $person->P_ID }}"> @endif
            <fieldset @disabled(! $editable)>
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label form-label-sm" for="TM_CODE">{{ __('expense.field_motif') }}</label>
                        <select class="form-select form-select-sm" id="TM_CODE" name="TM_CODE">
                            <option value=""></option>
                            @foreach ($motifs as $code => $label)
                                <option value="{{ $code }}" @selected($v('TM_CODE') === $code)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label form-label-sm" for="E_CODE">{{ __('expense.field_event') }}</label>
                        <select class="form-select form-select-sm" id="E_CODE" name="E_CODE">
                            <option value="">{{ __('expense.field_event_none') }}</option>
                            @foreach ($events as $e)
                                <option value="{{ $e->E_CODE }}" @selected((int) old('E_CODE', $eventCode) === (int) $e->E_CODE)>{{ \Carbon\Carbon::parse($e->EH_DATE_DEBUT)->format('d/m/Y') }} · {{ $e->E_LIBELLE }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label form-label-sm" for="COMMENT">{{ __('expense.field_comment') }}</label>
                        <textarea class="form-control form-control-sm" id="COMMENT" name="COMMENT" rows="2" maxlength="255">{{ $v('COMMENT') }}</textarea>
                    </div>
                    <div class="col-12 d-flex flex-wrap gap-4">
                        <div class="form-check" title="{{ __('expense.field_don_hint') }}">
                            <input class="form-check-input" type="checkbox" id="NF_DON" name="NF_DON" value="1" @checked((int) $v('NF_DON', 0) === 1)>
                            <label class="form-check-label" for="NF_DON" style="font-size:var(--font-size-sm);">{{ __('expense.field_don') }}</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="NF_FRAIS_DEP" name="NF_FRAIS_DEP" value="1" @checked((int) $v('NF_FRAIS_DEP', 0) === 1)>
                            <label class="form-check-label" for="NF_FRAIS_DEP" style="font-size:var(--font-size-sm);">{{ __('expense.field_frais_dep') }}</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" id="NF_JUSTIF_RECUS" name="NF_JUSTIF_RECUS" value="1" @checked((int) $v('NF_JUSTIF_RECUS', 0) === 1)>
                            <label class="form-check-label" for="NF_JUSTIF_RECUS" style="font-size:var(--font-size-sm);">{{ __('expense.field_justif') }}</label>
                        </div>
                    </div>
                </div>
            </fieldset>

                <h6 class="ob-ticket-kicker">{{ __('expense.lines') }}</h6>
                {{-- The scroller sits outside any disabled fieldset, or it is not keyboard-focusable. --}}
                <div class="table-responsive" tabindex="0" role="region" aria-label="{{ __('expense.lines') }}">
                <fieldset @disabled(! $editable)>
                    <table class="table table-sm align-middle ob-ticket-table" style="font-size:var(--font-size-sm);" data-prices='@json($prices)'>
                        <thead>
                            <tr>
                                <th style="width:9rem;">{{ __('expense.col_line_date') }}</th>
                                <th style="width:12rem;">{{ __('expense.col_line_type') }}</th>
                                <th style="width:6rem;">{{ __('expense.col_line_qty') }}</th>
                                <th style="width:7rem;">{{ __('expense.col_line_amount') }}</th>
                                <th>{{ __('expense.col_line_place') }}</th>
                                <th>{{ __('expense.col_line_description') }}</th>
                                <th style="width:2.5rem;"></th>
                            </tr>
                        </thead>
                        <tbody data-lines>
                            @foreach (array_merge(array_values($rows), [null]) as $i => $r)
                                <tr data-line @if ($r === null) data-template class="d-none" @endif>
                                    <td data-label="{{ __('expense.col_line_date') }}"><input type="date" class="form-control form-control-sm" data-name="date" value="{{ $r['date'] ?? '' }}" aria-label="{{ __('expense.col_line_date') }}" @if ($r !== null) name="lines[{{ $i }}][date]" @endif></td>
                                    <td data-label="{{ __('expense.col_line_type') }}">
                                        <select class="form-select form-select-sm" data-name="type" aria-label="{{ __('expense.col_line_type') }}" @if ($r !== null) name="lines[{{ $i }}][type]" @endif>
                                            @foreach ($types as $t)
                                                <option value="{{ $t->TF_CODE }}" @selected(($r['type'] ?? '') === $t->TF_CODE)>{{ $t->TF_DESCRIPTION }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td data-label="{{ __('expense.col_line_qty') }}"><input type="number" min="0" class="form-control form-control-sm" data-name="qty" value="{{ $r['qty'] ?? '' }}" aria-label="{{ __('expense.col_line_qty') }}" @if ($r !== null) name="lines[{{ $i }}][qty]" @endif></td>
                                    <td data-label="{{ __('expense.col_line_amount') }}"><input type="number" min="0" step="0.01" class="form-control form-control-sm" data-name="amount" value="{{ $r['amount'] ?? '' }}" aria-label="{{ __('expense.col_line_amount') }}" @if ($r !== null) name="lines[{{ $i }}][amount]" @endif></td>
                                    <td class="ob-ticket-wide" data-label="{{ __('expense.col_line_place') }}"><input type="text" maxlength="100" class="form-control form-control-sm" data-name="place" value="{{ $r['place'] ?? '' }}" aria-label="{{ __('expense.col_line_place') }}" @if ($r !== null) name="lines[{{ $i }}][place]" @endif></td>
                                    <td class="ob-ticket-wide" data-label="{{ __('expense.col_line_description') }}"><input type="text" maxlength="200" class="form-control form-control-sm" data-name="description" value="{{ $r['description'] ?? '' }}" aria-label="{{ __('expense.col_line_description') }}" @if ($r !== null) name="lines[{{ $i }}][description]" @endif></td>
                                    <td class="ob-ticket-x">@if ($editable)<button type="button" class="btn btn-sm btn-outline-danger py-0 px-1" data-remove title="{{ __('expense.remove_line') }}" aria-label="{{ __('expense.remove_line') }}"><i class="fas fa-times"></i></button>@endif</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot><tr class="fw-semibold"><td colspan="3" class="text-end">{{ __('expense.total') }}</td><td data-total class="text-nowrap"></td><td colspan="3" class="ob-ticket-pad"></td></tr></tfoot>
                    </table>
                </fieldset>
                </div>

            @if ($editable)
                <div class="ob-ticket-actions">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-add><i class="fas fa-plus me-1"></i>{{ __('expense.add_line') }}</button>
                    <div class="ob-ticket-actions-main">
                        <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-save me-1"></i>{{ __('expense.save') }}</button>
                        <button type="submit" name="then" value="submit" class="btn btn-sm btn-primary" data-confirm-click="{{ __('expense.action_confirm.submit') }}"><i class="fas fa-paper-plane me-1"></i>{{ __('expense.save_submit') }}</button>
                    </div>
                </div>
            @endif
        </form>

        @if ($note)
        <div class="row g-4 ob-ticket-foot">
            <div class="col-md-6">
                <h6 class="ob-ticket-kicker"><i class="fas fa-paperclip me-1"></i>{{ __('expense.receipts') }}</h6>
                <div>
                    @forelse ($receipts as $r)
                        <div class="d-flex justify-content-between align-items-center mb-1" style="font-size:var(--font-size-sm);">
                            <a href="{{ route('expense.receipt', [$note->NF_ID, $r['name']]) }}"><i class="fas fa-file me-1 text-muted"></i>{{ $r['name'] }}</a>
                            @if ($editable)
                                <x-ob-delete-button class="py-0 px-1" :action="route('expense.receipt.destroy', [$note->NF_ID, $r['name']])" :confirm="__('expense.receipt_delete_confirm')" />
                            @endif
                        </div>
                    @empty
                        <p class="text-muted mb-2" style="font-size:var(--font-size-sm);">{{ __('expense.receipts_empty') }}</p>
                    @endforelse
                    @if ($editable || $actions !== [])
                        <form method="POST" action="{{ route('expense.receipt.store', $note->NF_ID) }}" enctype="multipart/form-data" class="d-flex gap-2 mt-2">
                            @csrf
                            <input type="file" name="receipt" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png,.heic,.webp" required aria-label="{{ __('expense.receipt_add') }}">
                            <button type="submit" class="btn btn-sm btn-outline-primary text-nowrap"><i class="fas fa-upload me-1"></i>{{ __('expense.receipt_add') }}</button>
                        </form>
                        <div class="form-text">{{ __('expense.receipt_hint') }}</div>
                    @endif
                </div>
            </div>
            <div class="col-md-6">
                <h6 class="ob-ticket-kicker"><i class="fas fa-history me-1"></i>{{ __('expense.history') }}</h6>
                <div>
                    <ul class="list-unstyled mb-2" style="font-size:var(--font-size-sm);">
                        <li>{{ __('expense.history_created', ['date' => \Carbon\Carbon::parse($note->NF_CREATE_DATE)->format('d/m/Y')]) }}</li>
                        @if ($note->NF_VALIDATED_DATE)<li>{{ __('expense.history_validated', ['date' => \Carbon\Carbon::parse($note->NF_VALIDATED_DATE)->format('d/m/Y')]) }}</li>@endif
                        @if ($note->NF_VALIDATED2_DATE)<li>{{ __('expense.history_validated2', ['date' => \Carbon\Carbon::parse($note->NF_VALIDATED2_DATE)->format('d/m/Y')]) }}</li>@endif
                        @if ($note->NF_REMBOURSE_DATE)<li>{{ __('expense.history_reimbursed', ['date' => \Carbon\Carbon::parse($note->NF_REMBOURSE_DATE)->format('d/m/Y')]) }}</li>@endif
                    </ul>
                    @if ($canVerify)
                        <form method="POST" action="{{ route('expense.verify', $note->NF_ID) }}">
                            @csrf
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="verified" name="verified" value="1" @checked((int) $note->NF_VERIFIED === 1) onchange="this.form.submit()">
                                <label class="form-check-label" for="verified" style="font-size:var(--font-size-sm);">{{ __('expense.field_verified') }}</label>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
        @endif
    </div>

    @if ($note)
        @if (in_array('reject', $actions, true))
            <div class="modal fade" id="rejectModal" tabindex="-1" aria-hidden="true" data-ob-url="modal=reject-expense">
                <div class="modal-dialog">
                    <form method="POST" action="{{ route('expense.action', [$note->NF_ID, 'reject']) }}" class="modal-content">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title">{{ __('expense.action.reject') }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button>
                        </div>
                        <div class="modal-body">
                            <label class="form-label" for="reason">{{ __('expense.reject_reason') }}</label>
                            <textarea class="form-control" id="reason" name="reason" rows="3" maxlength="200" required></textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                            <button type="submit" class="btn btn-danger">{{ __('expense.action.reject') }}</button>
                        </div>
                    </form>
                </div>
            </div>
        @endif
    @endif
</div>
@endsection

@push('scripts')
<script type="module" src="{{ Vite::asset('resources/js/ob-pdf-expense.js') }}"></script>
<script>
    (function () {
        var form = document.getElementById('expenseForm');
        var body = form.querySelector('[data-lines]');
        var template = body.querySelector('[data-template]');
        var prices = JSON.parse(form.querySelector('[data-prices]').dataset.prices || '{}');
        var fmt = function (n) { return n.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' €'; };
        function renumber() {
            body.querySelectorAll('[data-line]:not([data-template])').forEach(function (row, i) {
                row.querySelectorAll('[data-name]').forEach(function (input) { input.name = 'lines[' + i + '][' + input.dataset.name + ']'; });
            });
        }
        function recompute() {
            var total = 0;
            body.querySelectorAll('[data-line]:not([data-template])').forEach(function (row) {
                var type = row.querySelector('[data-name="type"]').value;
                var amount = row.querySelector('[data-name="amount"]');
                if (prices[type] > 0) {
                    var qty = parseFloat(row.querySelector('[data-name="qty"]').value) || 0;
                    amount.value = (Math.round(prices[type] * qty * 100) / 100).toFixed(2);
                    amount.readOnly = true;
                } else {
                    amount.readOnly = false;
                }
                total += parseFloat(amount.value) || 0;
            });
            form.querySelector('[data-total]').textContent = fmt(total);
        }
        var add = form.querySelector('[data-add]');
        if (add) {
            add.addEventListener('click', function () {
                var row = template.cloneNode(true);
                row.removeAttribute('data-template');
                row.classList.remove('d-none');
                body.insertBefore(row, template);
                renumber();
                recompute();
            });
            if (body.querySelectorAll('[data-line]:not([data-template])').length === 0) add.click();
        }
        body.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-remove]');
            if (btn) { btn.closest('[data-line]').remove(); renumber(); recompute(); }
        });
        body.addEventListener('input', recompute);
        body.addEventListener('change', recompute);
        form.querySelectorAll('[data-confirm-click]').forEach(function (btn) {
            var ok = false;
            btn.addEventListener('click', function (e) {
                if (ok) { ok = false; return; }
                e.preventDefault();
                window.obDialog.confirm(btn.dataset.confirmClick).then(function (yes) { if (yes) { ok = true; btn.click(); } });
            });
        });
        recompute();
    })();
</script>
@endpush
