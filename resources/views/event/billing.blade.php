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

@section('title', __('billing.title') . ' | ' . $event->E_LIBELLE . ' | ' . config('app.name'))

@section('content')
<x-ob-breadcrumb :items="[
    ['label' => __('event.title'), 'url' => route('event.index')],
    ['label' => $event->E_LIBELLE, 'url' => route('event.show', $event->E_CODE)],
    ['label' => __('billing.title')],
]"/>

@php
    $v = fn (string $k) => old($k, $values[$k] ?? null);
    $money = fn ($n) => number_format((float) $n, 2, ',', ' ').' €';
@endphp

<div class="mx-3 mt-3">
    <x-ob-card icon="file-invoice-dollar">
        <x-slot:title>{{ __('billing.title') }} · {{ $event->E_LIBELLE }}
            <span class="ob-badge {{ $stage === 'P' ? 'ob-badge-actif' : ($stage === null ? 'ob-badge-archive' : 'ob-badge-int') }} ms-2">
                {{ $stage ? __('billing.stage.'.$stage) : __('billing.stage_none') }}
            </span>
        </x-slot:title>
        <x-slot:actions>
            <div class="d-flex gap-2">
                @php
                    $pdfDocs = match ($part) {
                        'devis' => ['devis'],
                        'facture' => ['facture'],
                        'relance' => ['relance'],
                        default => ['acquittee'],
                    };
                    $pdfReady = $exists && match ($part) {
                        'devis' => ! empty($lines['devis']),
                        'facture' => ! empty($lines['facture']),
                        'relance' => ! empty($values['relance_date']),
                        default => ! empty($values['paiement_date']) && ! empty($lines['facture']),
                    };
                @endphp
                @foreach ($pdfDocs as $doc)
                    @if ($pdfReady)
                        <a class="btn btn-sm btn-outline-secondary" href="{{ route('event.billing.pdf', [$event->E_CODE, 'doc' => $doc]) }}">
                            <i class="fas fa-file-pdf me-1 text-danger"></i>{{ __('billing.pdf_button.'.$doc) }}
                        </a>
                    @else
                        <button type="button" class="btn btn-sm btn-outline-secondary" disabled title="{{ __('billing.pdf_not_ready') }}">
                            <i class="fas fa-file-pdf me-1 text-danger"></i>{{ __('billing.pdf_button.'.$doc) }}
                        </button>
                    @endif
                @endforeach
                <a href="{{ route('event.show', $event->E_CODE) }}" class="btn btn-sm btn-light"><i class="fas fa-arrow-left me-1"></i>{{ __('billing.back') }}</a>
            </div>
        </x-slot:actions>

        @unless ($exists)
            <p class="text-muted" style="font-size:var(--font-size-sm);"><i class="fas fa-info-circle me-1"></i>{{ __('billing.not_created') }}</p>
        @endunless

        <ul class="nav nav-tabs mb-3">
            @foreach (\App\Services\EventBillingService::PARTS as $p)
                <li class="nav-item">
                    <a class="nav-link {{ $part === $p ? 'active' : '' }}" href="{{ route('event.show', [$event->E_CODE, 'tab' => 'billing', 'part' => $p]) }}">{{ __('billing.part.'.$p) }}</a>
                </li>
            @endforeach
        </ul>

        <x-ob-form-errors />

        @if (in_array($part, ['devis', 'facture'], true))
            <form method="POST" action="{{ route('event.billing.part', [$event->E_CODE, $part]) }}">
                @csrf @method('PATCH')
                <div class="row g-3">
                    <div class="col-lg-6">
                        <h6 class="text-muted">{{ __('billing.client') }}</h6>
                        <div class="row g-2">
                            @foreach (['orga' => 12, 'civilite' => 4, 'contact' => 8, 'adresse' => 12, 'cp' => 4, 'ville' => 8, 'tel1' => 6, 'tel2' => 6, 'email' => 8, 'fax' => 4] as $field => $width)
                                <div class="col-md-{{ $width }}">
                                    <label class="form-label form-label-sm" for="{{ $part }}_{{ $field }}">{{ __('billing.field_'.$field) }}</label>
                                    <input type="{{ $field === 'email' ? 'email' : 'text' }}" class="form-control form-control-sm" id="{{ $part }}_{{ $field }}" name="{{ $part }}_{{ $field }}" value="{{ $v($part.'_'.$field) }}">
                                </div>
                            @endforeach
                            @if ($part === 'devis')
                                <div class="col-12">
                                    <label class="form-label form-label-sm" for="devis_url">{{ __('billing.field_url') }}</label>
                                    <input type="text" class="form-control form-control-sm" id="devis_url" name="devis_url" value="{{ $v('devis_url') }}">
                                </div>
                            @endif
                        </div>
                    </div>
                    <div class="col-lg-6">
                        <h6 class="text-muted">{{ __('billing.part.'.$part) }}</h6>
                        <div class="row g-2">
                            <div class="col-md-6">
                                <label class="form-label form-label-sm" for="{{ $part }}_date">{{ __('billing.field_date_'.$part) }}</label>
                                <input type="date" class="form-control form-control-sm" id="{{ $part }}_date" name="{{ $part }}_date" value="{{ substr((string) $v($part.'_date'), 0, 10) }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label form-label-sm" for="{{ $part }}_numero">{{ __('billing.field_numero') }}</label>
                                <input type="text" class="form-control form-control-sm" id="{{ $part }}_numero" name="{{ $part }}_numero" maxlength="20" value="{{ $v($part.'_numero') }}"
                                       @if ($part === 'facture') placeholder="{{ $suggestedNumber }}" @endif>
                                @if ($part === 'facture')
                                    <div class="form-text">{{ __('billing.field_numero_hint', ['number' => $suggestedNumber]) }}</div>
                                @endif
                            </div>
                            <div class="col-md-8">
                                <label class="form-label form-label-sm" for="{{ $part }}_lieu">{{ __('billing.field_lieu') }}</label>
                                <input type="text" class="form-control form-control-sm" id="{{ $part }}_lieu" name="{{ $part }}_lieu" maxlength="50" value="{{ $v($part.'_lieu') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label form-label-sm" for="{{ $part }}_acompte">{{ __('billing.field_acompte') }}</label>
                                <input type="number" step="0.01" min="0" class="form-control form-control-sm" id="{{ $part }}_acompte" name="{{ $part }}_acompte" value="{{ $v($part.'_acompte') }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label form-label-sm" for="{{ $part }}_date_heure">{{ __('billing.field_date_heure') }}</label>
                                <input type="text" class="form-control form-control-sm" id="{{ $part }}_date_heure" name="{{ $part }}_date_heure" maxlength="500" value="{{ $v($part.'_date_heure') }}">
                            </div>
                            <div class="col-12">
                                <label class="form-label form-label-sm" for="{{ $part }}_comment">{{ __('billing.field_comment') }}</label>
                                <textarea class="form-control form-control-sm" id="{{ $part }}_comment" name="{{ $part }}_comment" rows="2" maxlength="250">{{ $v($part.'_comment') }}</textarea>
                            </div>
                            @if ($part === 'devis')
                                <div class="col-12 form-check form-switch ms-2">
                                    <input class="form-check-input" type="checkbox" role="switch" id="devis_accepte" name="devis_accepte" value="1" @checked((int) $v('devis_accepte') === 1)>
                                    <label class="form-check-label" for="devis_accepte">{{ __('billing.field_accepte') }}</label>
                                </div>
                            @endif
                            <div class="col-12 d-flex justify-content-between align-items-center mt-2">
                                <span style="font-size:var(--font-size-sm);">{{ __('billing.amount_due') }} : <strong>{{ $money($totals[$part]['ttc']) }}</strong></span>
                                <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-save me-1"></i>{{ __('common.save') }}</button>
                            </div>
                        </div>
                    </div>
                </div>
            </form>

            <hr>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h6 class="mb-0">{{ __('billing.lines') }}</h6>
                @if ($part === 'facture' && ! empty($lines['devis']))
                    <form method="POST" action="{{ route('event.billing.copy', $event->E_CODE) }}" data-confirm="{{ __('billing.copy_confirm') }}">
                        @csrf
                        <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="fas fa-copy me-1"></i>{{ __('billing.copy_quote') }}</button>
                    </form>
                @endif
            </div>
            <form method="POST" action="{{ route('event.billing.lines', [$event->E_CODE, $part]) }}" id="billingLines">
                @csrf @method('PUT')
                <datalist id="billingCatalogue">
                    @foreach ($catalogue as $item)
                        <option value="{{ $item->EF_NAME }}" data-price="{{ $item->EF_PRICE }}" data-type="{{ $item->TEF_CODE }}"></option>
                    @endforeach
                </datalist>
                <div class="table-responsive">
                    <table class="table table-sm align-middle" style="font-size:var(--font-size-sm);">
                        <thead>
                            <tr>
                                <th style="width:9rem;">{{ __('billing.col_type') }}</th>
                                <th>{{ __('billing.col_label') }}</th>
                                <th style="width:5rem;">{{ __('billing.col_qty') }}</th>
                                <th style="width:7rem;">{{ __('billing.col_price') }}</th>
                                <th style="width:6rem;">{{ __('billing.col_discount') }}</th>
                                <th style="width:5.5rem;">{{ __('billing.col_vat') }}</th>
                                <th class="text-end" style="width:7rem;">{{ __('billing.col_total') }}</th>
                                <th style="width:2.5rem;"></th>
                            </tr>
                        </thead>
                        <tbody data-lines>
                            @foreach (array_merge($lines[$part], [null]) as $i => $line)
                                <tr data-line @if ($line === null) data-template class="d-none" @endif>
                                    <td>
                                        <select class="form-select form-select-sm" data-name="frais" aria-label="{{ __('billing.col_type') }}" @if ($line !== null) name="lines[{{ $i }}][frais]" @endif>
                                            @foreach ($lineTypes as $code => $label)
                                                <option value="{{ $code }}" @selected(($line->ef_frais ?? 'PRE') === $code)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td><input type="text" class="form-control form-control-sm" data-name="txt" list="billingCatalogue" maxlength="250" aria-label="{{ __('billing.col_label') }}" value="{{ $line->ef_txt ?? '' }}" @if ($line !== null) name="lines[{{ $i }}][txt]" @endif></td>
                                    <td><input type="number" class="form-control form-control-sm" data-name="qte" min="0" aria-label="{{ __('billing.col_qty') }}" value="{{ $line->ef_qte ?? 1 }}" @if ($line !== null) name="lines[{{ $i }}][qte]" @endif></td>
                                    <td><input type="number" class="form-control form-control-sm" data-name="pu" min="0" step="0.01" aria-label="{{ __('billing.col_price') }}" value="{{ $line->ef_pu ?? '' }}" @if ($line !== null) name="lines[{{ $i }}][pu]" @endif></td>
                                    <td><input type="number" class="form-control form-control-sm" data-name="rem" min="0" max="100" step="0.01" aria-label="{{ __('billing.col_discount') }}" value="{{ $line->ef_rem ?? 0 }}" @if ($line !== null) name="lines[{{ $i }}][rem]" @endif></td>
                                    <td><input type="number" class="form-control form-control-sm" data-name="tva" min="0" max="100" step="0.1" aria-label="{{ __('billing.col_vat') }}" value="{{ $line->ef_tva ?? 0 }}" @if ($line !== null) name="lines[{{ $i }}][tva]" @endif></td>
                                    <td class="text-end" data-line-total></td>
                                    <td><button type="button" class="btn btn-sm btn-outline-danger py-0 px-1" data-remove title="{{ __('billing.remove_line') }}" aria-label="{{ __('billing.remove_line') }}"><i class="fas fa-times"></i></button></td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot>
                            <tr><td colspan="6" class="text-end">{{ __('billing.total_ht') }}</td><td class="text-end" data-total="ht"></td><td></td></tr>
                            <tr><td colspan="6" class="text-end">{{ __('billing.total_tva') }}</td><td class="text-end" data-total="tva"></td><td></td></tr>
                            <tr class="fw-semibold"><td colspan="6" class="text-end">{{ __('billing.total_ttc') }}</td><td class="text-end" data-total="ttc"></td><td></td></tr>
                        </tfoot>
                    </table>
                </div>
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-add><i class="fas fa-plus me-1"></i>{{ __('billing.add_line') }}</button>
                        <span class="text-muted ms-2" style="font-size:var(--font-size-xs);">{{ __('billing.catalogue_hint') }}</span>
                    </div>
                    <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-save me-1"></i>{{ __('billing.save_lines') }}</button>
                </div>
            </form>
        @elseif ($part === 'relance')
            <form method="POST" action="{{ route('event.billing.part', [$event->E_CODE, 'relance']) }}" style="max-width:640px;">
                @csrf @method('PATCH')
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label form-label-sm" for="relance_date">{{ __('billing.field_relance_date') }}</label>
                        <input type="date" class="form-control form-control-sm" id="relance_date" name="relance_date" value="{{ substr((string) $v('relance_date'), 0, 10) }}">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label form-label-sm" for="relance_num">{{ __('billing.field_relance_num') }}</label>
                        <input type="number" min="0" max="9" class="form-control form-control-sm" id="relance_num" name="relance_num" value="{{ $v('relance_num') }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label form-label-sm" for="relance_comment">{{ __('billing.field_comment') }}</label>
                        <textarea class="form-control form-control-sm" id="relance_comment" name="relance_comment" rows="3" maxlength="250">{{ $v('relance_comment') }}</textarea>
                    </div>
                    <div class="col-12 text-end"><button type="submit" class="btn btn-sm btn-success"><i class="fas fa-save me-1"></i>{{ __('common.save') }}</button></div>
                </div>
            </form>
        @else
            <form method="POST" action="{{ route('event.billing.part', [$event->E_CODE, 'paiement']) }}" style="max-width:640px;">
                @csrf @method('PATCH')
                <p class="text-muted" style="font-size:var(--font-size-sm);">{{ __('billing.paid_hint') }}</p>
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label form-label-sm" for="paiement_date">{{ __('billing.field_paiement_date') }}</label>
                        <input type="date" class="form-control form-control-sm" id="paiement_date" name="paiement_date" value="{{ substr((string) $v('paiement_date'), 0, 10) }}">
                    </div>
                    <div class="col-12">
                        <label class="form-label form-label-sm" for="paiement_comment">{{ __('billing.field_comment') }}</label>
                        <textarea class="form-control form-control-sm" id="paiement_comment" name="paiement_comment" rows="3" maxlength="250">{{ $v('paiement_comment') }}</textarea>
                    </div>
                    <div class="col-12 text-end"><button type="submit" class="btn btn-sm btn-success"><i class="fas fa-save me-1"></i>{{ __('common.save') }}</button></div>
                </div>
            </form>
        @endif
    </x-ob-card>
</div>
@endsection

@push('scripts')
<script>
    (function () {
        var form = document.getElementById('billingLines');
        if (!form) return;
        var body = form.querySelector('[data-lines]');
        var template = body.querySelector('[data-template]');
        var fmt = function (n) { return n.toLocaleString('fr-FR', { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' €'; };
        var num = function (row, name) { return parseFloat(row.querySelector('[data-name="' + name + '"]').value.replace(',', '.')) || 0; };

        function renumber() {
            body.querySelectorAll('[data-line]:not([data-template])').forEach(function (row, i) {
                row.querySelectorAll('[data-name]').forEach(function (input) { input.name = 'lines[' + i + '][' + input.dataset.name + ']'; });
            });
        }
        function recompute() {
            var ht = 0, tva = 0;
            body.querySelectorAll('[data-line]:not([data-template])').forEach(function (row) {
                var line = Math.round(num(row, 'qte') * num(row, 'pu') * (100 - num(row, 'rem'))) / 100;
                ht += line;
                tva += Math.round(line * num(row, 'tva')) / 100;
                row.querySelector('[data-line-total]').textContent = fmt(line);
            });
            form.querySelector('[data-total="ht"]').textContent = fmt(ht);
            form.querySelector('[data-total="tva"]').textContent = fmt(tva);
            form.querySelector('[data-total="ttc"]').textContent = fmt(ht + tva);
        }
        form.querySelector('[data-add]').addEventListener('click', function () {
            var row = template.cloneNode(true);
            row.removeAttribute('data-template');
            row.classList.remove('d-none');
            body.insertBefore(row, template);
            renumber();
            recompute();
            row.querySelector('[data-name="txt"]').focus();
        });
        body.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-remove]');
            if (!btn) return;
            btn.closest('[data-line]').remove();
            renumber();
            recompute();
        });
        body.addEventListener('input', function (e) {
            if (e.target.dataset.name === 'txt') {
                var option = Array.prototype.find.call(document.querySelectorAll('#billingCatalogue option'), function (o) { return o.value === e.target.value; });
                if (option) {
                    var row = e.target.closest('[data-line]');
                    row.querySelector('[data-name="pu"]').value = option.dataset.price;
                    row.querySelector('[data-name="frais"]').value = option.dataset.type;
                }
            }
            recompute();
        });
        if (body.querySelectorAll('[data-line]:not([data-template])').length === 0) form.querySelector('[data-add]').click();
        recompute();
    })();
</script>
@endpush
