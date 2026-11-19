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

@section('title', ($stock ? __('consumable.edit_title', ['name' => $stock->TC_DESCRIPTION]) : __('consumable.new')) . ' | ' . config('app.name'))

@section('content')
@php
    $isEdit = $stock !== null;
    $val = fn (string $field, $default = null) => old($field, $isEdit ? ($stock->$field ?? $default) : $default);
    $date = fn (string $field) => ($v = $val($field)) ? substr((string) $v, 0, 10) : '';
    $locked = $editable ? '' : 'disabled';
    $low = $isEdit && (int) $stock->C_MINIMUM > 0 && (int) $stock->C_NOMBRE < (int) $stock->C_MINIMUM;
@endphp

<x-ob-breadcrumb :items="[
    ['label' => __('consumable.breadcrumb'), 'url' => route('consumable.index')],
    ['label' => $isEdit ? $stock->TC_DESCRIPTION : __('consumable.new')],
]"/>

<div class="mx-3 mt-3">
    <x-ob-card :title="$isEdit ? __('consumable.edit_title', ['name' => $stock->TC_DESCRIPTION]) : __('consumable.new')" icon="boxes">
        <x-slot:actions>
            <a href="{{ route('consumable.index') }}" class="btn btn-sm btn-light"><i class="fas fa-arrow-left me-1"></i>{{ __('common.back') }}</a>
        </x-slot:actions>
        <x-ob-form-errors class="mb-3"/>
        @if (! $editable)
            <div class="alert alert-info py-2" style="font-size:var(--font-size-sm);"><i class="fas fa-lock me-1"></i>{{ __('consumable.read_only') }}</div>
        @endif
        @if ($low)
            <div class="alert alert-warning py-2" style="font-size:var(--font-size-sm);"><i class="fas fa-exclamation-triangle me-1"></i>{{ __('consumable.below_minimum') }}</div>
        @endif

        <form method="POST" action="{{ $isEdit ? route('consumable.update', $stock->C_ID) : route('consumable.store') }}">
            @csrf
            @if ($isEdit) @method('PUT') @endif
            <fieldset {{ $locked }}>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label class="form-label" for="TC_ID">{{ __('consumable.field_type') }} <span class="text-danger">*</span></label>
                        <select class="form-select form-select-sm" id="TC_ID" name="TC_ID" required data-type-select>
                            <option value="">—</option>
                            @foreach ($types as $category => $list)
                                <optgroup label="{{ $category }}">
                                    @foreach ($list as $t)
                                        <option value="{{ $t->TC_ID }}" data-expires="{{ (int) $t->TC_PEREMPTION }}" @selected((int) $val('TC_ID') === (int) $t->TC_ID)>
                                            {{ $t->TC_DESCRIPTION }}{{ $t->TC_CONDITIONNEMENT ? ' ('.$t->TC_CONDITIONNEMENT.' '.($t->TC_QUANTITE_PAR_UNITE ?: '').' '.($t->TC_UNITE_MESURE ?: '').')' : '' }}
                                        </option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="C_DESCRIPTION">{{ __('consumable.field_description') }}</label>
                        <input type="text" class="form-control form-control-sm" id="C_DESCRIPTION" name="C_DESCRIPTION" maxlength="25" value="{{ $val('C_DESCRIPTION') }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label {{ $low ? 'text-danger' : '' }}" for="C_NOMBRE">{{ __('consumable.field_quantity') }} <span class="text-danger">*</span></label>
                        <input type="number" class="form-control form-control-sm" id="C_NOMBRE" name="C_NOMBRE" min="0" required value="{{ $val('C_NOMBRE', 0) }}">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="C_MINIMUM">{{ __('consumable.field_minimum') }}</label>
                        <input type="number" class="form-control form-control-sm" id="C_MINIMUM" name="C_MINIMUM" min="0" value="{{ $val('C_MINIMUM', 0) }}">
                        <div class="form-text">{{ __('consumable.field_minimum_hint') }}</div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="C_DATE_ACHAT">{{ __('consumable.field_purchase') }}</label>
                        <input type="date" class="form-control form-control-sm" id="C_DATE_ACHAT" name="C_DATE_ACHAT" value="{{ $date('C_DATE_ACHAT') }}">
                    </div>
                    <div class="col-md-3" data-expiry-block>
                        <label class="form-label" for="C_DATE_PEREMPTION">{{ __('consumable.field_expiry') }}</label>
                        <input type="date" class="form-control form-control-sm" id="C_DATE_PEREMPTION" name="C_DATE_PEREMPTION" value="{{ $date('C_DATE_PEREMPTION') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="S_ID">{{ __('consumable.field_section') }} <span class="text-danger">*</span></label>
                        <select class="form-select form-select-sm" id="S_ID" name="S_ID" required>
                            @foreach ($sections as $s)
                                <option value="{{ $s->S_ID }}" @selected((int) $val('S_ID', $defaultSection) === (int) $s->S_ID)>{{ $s->S_CODE }} - {{ $s->S_DESCRIPTION }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="C_LIEU_STOCKAGE">{{ __('consumable.field_storage') }}</label>
                        <input type="text" class="form-control form-control-sm" id="C_LIEU_STOCKAGE" name="C_LIEU_STOCKAGE" maxlength="25" value="{{ $val('C_LIEU_STOCKAGE') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="MA_PARENT">{{ __('consumable.field_lot') }}</label>
                        <select class="form-select form-select-sm" id="MA_PARENT" name="MA_PARENT">
                            <option value="">{{ __('consumable.field_none') }}</option>
                            @foreach ($lots as $l)
                                <option value="{{ $l->MA_ID }}" @selected((int) $val('MA_PARENT') === (int) $l->MA_ID)>{{ $l->TM_CODE }} - {{ $l->MA_MODELE }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </fieldset>
            @if ($isEdit)
                <p class="text-muted" style="font-size:var(--font-size-xs);"><i class="fas fa-exchange-alt me-1"></i>{{ trans_choice('consumable.movements', $movements, ['count' => $movements]) }}</p>
            @endif
            @if ($editable)
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1"></i>{{ __('common.save') }}</button>
            @endif
        </form>

        @if ($isEdit && $editable)
            <form method="POST" action="{{ route('consumable.destroy', $stock->C_ID) }}" class="mt-3" data-confirm="{{ __('consumable.delete_confirm') }}">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash me-1"></i>{{ __('consumable.delete') }}</button>
            </form>
        @endif
    </x-ob-card>
</div>
@endsection

@push('scripts')
<script>
    // Best-before date only for types that expire (legacy TC_PEREMPTION).
    (function () {
        var type = document.querySelector('[data-type-select]');
        var block = document.querySelector('[data-expiry-block]');
        if (!type || !block) { return; }
        function sync() {
            var o = type.options[type.selectedIndex];
            block.hidden = !(o && o.dataset.expires === '1');
        }
        type.addEventListener('change', sync);
        sync();
    })();
</script>
@endpush
