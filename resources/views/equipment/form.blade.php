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

@section('title', ($item ? __('equipment.edit_title', ['name' => $item->MA_MODELE]) : __('equipment.new')) . ' | ' . config('app.name'))

@section('content')
@php
    $isEdit = $item !== null;
    $val = fn (string $field, $default = null) => old($field, $isEdit ? ($item->$field ?? $default) : $default);
    $container = old('container', $isEdit ? ($item->V_ID ? 'V'.$item->V_ID : ($item->MA_PARENT ? 'M'.$item->MA_PARENT : '')) : '');
    $revision = $val('MA_REV_DATE');
    $revision = $revision ? substr((string) $revision, 0, 10) : '';
    $locked = $editable ? '' : 'disabled';
@endphp

<x-ob-breadcrumb :items="[
    ['label' => __('equipment.breadcrumb'), 'url' => route('equipment.index')],
    ['label' => $isEdit ? $item->MA_MODELE : __('equipment.new')],
]"/>

<div class="mx-3 mt-3">
    <div class="row g-3">
        <div class="{{ $contents !== null ? 'col-xl-8' : 'col-12' }}">
            <x-ob-card :title="$isEdit ? __('equipment.edit_title', ['name' => $item->MA_MODELE]) : __('equipment.new')" icon="toolbox">
                <x-slot:actions>
                    <a href="{{ route('equipment.index') }}" class="btn btn-sm btn-light"><i class="fas fa-arrow-left me-1"></i>{{ __('common.back') }}</a>
                </x-slot:actions>
                <x-ob-form-errors class="mb-3"/>
                @if (! $editable)
                    <div class="alert alert-info py-2" style="font-size:var(--font-size-sm);">
                        <i class="fas fa-lock me-1"></i>{{ (int) ($item->MA_EXTERNE ?? 0) === 1 ? __('equipment.external_read_only') : __('equipment.read_only') }}
                    </div>
                @endif

                <form method="POST" action="{{ $isEdit ? route('equipment.update', $item->MA_ID) : route('equipment.store') }}" id="equipmentForm">
                    @csrf
                    @if ($isEdit) @method('PUT') @endif
                    <fieldset {{ $locked }}>
                        <p class="ob-form-label"><i class="fas fa-tag me-1"></i>{{ __('equipment.section_identity') }}</p>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label" for="TM_ID">{{ __('equipment.field_type') }} <span class="text-danger">*</span></label>
                                <select class="form-select form-select-sm" id="TM_ID" name="TM_ID" required data-type-select>
                                    <option value="">—</option>
                                    @foreach ($types as $category => $list)
                                        <optgroup label="{{ $category }}">
                                            @foreach ($list as $t)
                                                <option value="{{ $t->TM_ID }}" data-lot="{{ (int) $t->TM_LOT }}" data-usage="{{ $t->TM_USAGE }}" data-tt="{{ $t->TT_CODE }}"
                                                        @selected((int) $val('TM_ID') === (int) $t->TM_ID)>{{ $t->TM_CODE }} - {{ $t->TM_DESCRIPTION }}{{ (int) $t->TM_LOT === 1 ? ' '.__('equipment.lot_suffix') : '' }}</option>
                                            @endforeach
                                        </optgroup>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="MA_MODELE">{{ __('equipment.field_model') }} <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-sm" id="MA_MODELE" name="MA_MODELE" maxlength="40" required value="{{ $val('MA_MODELE') }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="MA_NB">{{ __('equipment.field_quantity') }}</label>
                                <input type="number" class="form-control form-control-sm" id="MA_NB" name="MA_NB" min="1" value="{{ $val('MA_NB', 1) }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="MA_NUMERO_SERIE">{{ __('equipment.field_serial') }}</label>
                                <input type="text" class="form-control form-control-sm" id="MA_NUMERO_SERIE" name="MA_NUMERO_SERIE" maxlength="40" value="{{ $val('MA_NUMERO_SERIE') }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="MA_INVENTAIRE">{{ __('equipment.field_inventory') }}</label>
                                <input type="text" class="form-control form-control-sm" id="MA_INVENTAIRE" name="MA_INVENTAIRE" maxlength="40" value="{{ $val('MA_INVENTAIRE') }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="MA_ANNEE">{{ __('equipment.field_year') }}</label>
                                <select class="form-select form-select-sm" id="MA_ANNEE" name="MA_ANNEE">
                                    <option value="">{{ __('equipment.field_year_unknown') }}</option>
                                    @for ($y = now()->year + 1; $y >= now()->year - 30; $y--)
                                        <option value="{{ $y }}" @selected((int) $val('MA_ANNEE') === $y)>{{ $y }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="col-md-3" data-size-block>
                                <label class="form-label" for="TV_ID">{{ __('equipment.field_size') }}</label>
                                <select class="form-select form-select-sm" id="TV_ID" name="TV_ID">
                                    <option value="">—</option>
                                    @foreach ($sizes as $sz)
                                        <option value="{{ $sz->TV_ID }}" data-tt="{{ $sz->TT_CODE }}" @selected((int) $val('TV_ID') === (int) $sz->TV_ID)>{{ $sz->TV_NAME }}</option>
                                    @endforeach
                                </select>
                                <div class="form-text">{{ __('equipment.field_size_hint') }}</div>
                            </div>
                        </div>

                        <p class="ob-form-label"><i class="fas fa-map-marker-alt me-1"></i>{{ __('equipment.section_place') }}</p>
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <label class="form-label" for="S_ID">{{ __('equipment.field_section') }} <span class="text-danger">*</span></label>
                                <select class="form-select form-select-sm" id="S_ID" name="S_ID" required>
                                    @foreach ($sections as $s)
                                        <option value="{{ $s->S_ID }}" @selected((int) $val('S_ID', $defaultSection) === (int) $s->S_ID)>{{ $s->S_CODE }} - {{ $s->S_DESCRIPTION }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="VP_ID">{{ __('equipment.field_position') }} <span class="text-danger">*</span></label>
                                <select class="form-select form-select-sm" id="VP_ID" name="VP_ID" required>
                                    @foreach ($positions as $p)
                                        <option value="{{ $p->VP_ID }}" @selected((string) $val('VP_ID', 'OP') === (string) $p->VP_ID)>{{ ucfirst($p->VP_LIBELLE) }}</option>
                                    @endforeach
                                </select>
                                <div class="form-text">{{ __('equipment.non_operational_hint') }}</div>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="MA_LIEU_STOCKAGE">{{ __('equipment.field_storage') }}</label>
                                <input type="text" class="form-control form-control-sm" id="MA_LIEU_STOCKAGE" name="MA_LIEU_STOCKAGE" maxlength="40" value="{{ $val('MA_LIEU_STOCKAGE') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="container">{{ __('equipment.field_container') }}</label>
                                <select class="form-select form-select-sm" id="container" name="container">
                                    <option value="">{{ __('equipment.field_none') }}</option>
                                    <optgroup label="{{ __('vehicle.title') }}">
                                        @foreach ($vehicles as $v)
                                            <option value="V{{ $v->V_ID }}" @selected($container === 'V'.$v->V_ID)>{{ $v->V_INDICATIF ?: $v->TV_CODE }} {{ $v->V_IMMATRICULATION ? '('.$v->V_IMMATRICULATION.')' : '' }}</option>
                                        @endforeach
                                    </optgroup>
                                    <optgroup label="{{ __('equipment.contents') }}" data-lot-options>
                                        @foreach ($lots as $l)
                                            <option value="M{{ $l->MA_ID }}" @selected($container === 'M'.$l->MA_ID)>{{ $l->TM_CODE }} - {{ $l->MA_MODELE }}</option>
                                        @endforeach
                                    </optgroup>
                                </select>
                                <div class="form-text" data-lot-hint hidden>{{ __('equipment.lot_hint') }}</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="AFFECTED_TO">{{ __('equipment.field_assigned') }}</label>
                                <select class="form-select form-select-sm" id="AFFECTED_TO" name="AFFECTED_TO">
                                    <option value="">{{ __('equipment.field_none') }}</option>
                                    @foreach ($people as $p)
                                        <option value="{{ $p->P_ID }}" @selected((int) $val('AFFECTED_TO') === (int) $p->P_ID)>{{ mb_strtoupper($p->P_NOM) }} {{ $p->P_PRENOM }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <p class="ob-form-label"><i class="fas fa-clipboard-check me-1"></i>{{ __('equipment.section_follow') }}</p>
                        <div class="row g-3 mb-4">
                            <div class="col-md-4">
                                <label class="form-label" for="MA_REV_DATE">{{ __('equipment.field_revision') }}</label>
                                <input type="date" class="form-control form-control-sm" id="MA_REV_DATE" name="MA_REV_DATE" value="{{ $revision }}">
                            </div>
                            <div class="col-md-8">
                                <label class="form-label" for="MA_COMMENT">{{ __('equipment.field_comment') }}</label>
                                <input type="text" class="form-control form-control-sm" id="MA_COMMENT" name="MA_COMMENT" maxlength="255" value="{{ $val('MA_COMMENT') }}">
                            </div>
                            @if (auth()->user()->hasPermission(24))
                                <div class="col-12 form-check ms-1">
                                    <input type="hidden" name="MA_EXTERNE" value="0">
                                    <input class="form-check-input" type="checkbox" id="MA_EXTERNE" name="MA_EXTERNE" value="1" @checked((int) $val('MA_EXTERNE') === 1)>
                                    <label class="form-check-label" for="MA_EXTERNE" style="font-size:var(--font-size-sm);">{{ __('equipment.field_external') }}</label>
                                </div>
                            @endif
                        </div>
                    </fieldset>

                    @if ($editable)
                        <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1"></i>{{ __('common.save') }}</button>
                    @endif
                </form>

                @if ($canDelete)
                    <form method="POST" action="{{ route('equipment.destroy', $item->MA_ID) }}" class="mt-3" data-confirm="{{ __('equipment.delete_confirm') }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash me-1"></i>{{ __('equipment.delete') }}</button>
                    </form>
                @endif
            </x-ob-card>
        </div>

        @if ($contents !== null)
            <div class="col-xl-4">
                <x-ob-card :title="__('equipment.contents')" icon="box-open">
                    @if ($contents['items']->isEmpty() && $contents['consumables']->isEmpty())
                        <p class="text-muted mb-0" style="font-size:var(--font-size-sm);">{{ __('equipment.contents_empty') }}</p>
                    @else
                        <ul class="list-unstyled mb-0" style="font-size:var(--font-size-sm);">
                            @foreach ($contents['items'] as $c)
                                <li class="d-flex align-items-center gap-2 py-1 border-bottom">
                                    <a href="{{ route('equipment.edit', $c->MA_ID) }}" class="flex-grow-1 text-decoration-none">{{ $c->TM_CODE }} - {{ $c->MA_MODELE }}</a>
                                    <span class="text-muted">× {{ $c->MA_NB }}</span>
                                    @if ($editable)
                                        <form method="POST" action="{{ route('equipment.lot.remove', [$item->MA_ID, 'item', $c->MA_ID]) }}">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-xs btn-light py-0 px-1" title="{{ __('equipment.contents_remove') }}" aria-label="{{ __('equipment.contents_remove') }}"><i class="fas fa-sign-out-alt"></i></button>
                                        </form>
                                    @endif
                                </li>
                            @endforeach
                            @foreach ($contents['consumables'] as $c)
                                <li class="d-flex align-items-center gap-2 py-1 border-bottom">
                                    <span class="flex-grow-1"><i class="fas fa-boxes text-muted me-1" title="{{ __('equipment.col_consumable') }}"></i>{{ $c->TC_DESCRIPTION }} {{ $c->C_DESCRIPTION }}</span>
                                    <span class="text-muted">× {{ $c->C_NOMBRE }}</span>
                                    @if ($editable)
                                        <form method="POST" action="{{ route('equipment.lot.remove', [$item->MA_ID, 'consumable', $c->C_ID]) }}">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-xs btn-light py-0 px-1" title="{{ __('equipment.contents_remove') }}" aria-label="{{ __('equipment.contents_remove') }}"><i class="fas fa-sign-out-alt"></i></button>
                                        </form>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                </x-ob-card>
            </div>
        @endif
    </div>
    @if (! empty($attachments))
        <div id="documents" class="mt-3">
            @include('attachments._panel', ['attachments' => $attachments])
        </div>
    @endif
</div>
@endsection

@push('scripts')
<script>
    // Sizes only for clothing types (of the type's size table); a lot cannot go into a lot.
    (function () {
        var type = document.querySelector('[data-type-select]');
        if (!type) { return; }
        var sizeBlock = document.querySelector('[data-size-block]');
        var size = document.getElementById('TV_ID');
        var lots = document.querySelector('[data-lot-options]');
        var hint = document.querySelector('[data-lot-hint]');
        var container = document.getElementById('container');
        function sync() {
            var o = type.options[type.selectedIndex];
            var clothing = o && o.dataset.usage === 'Habillement';
            sizeBlock.hidden = !clothing;
            Array.from(size.options).forEach(function (s) { if (s.value) { s.hidden = !clothing || s.dataset.tt !== o.dataset.tt; } });
            var isLot = o && o.dataset.lot === '1';
            lots.hidden = isLot;
            lots.disabled = isLot;
            hint.hidden = !isLot;
            if (isLot && container.value.charAt(0) === 'M') { container.value = ''; }
        }
        type.addEventListener('change', sync);
        sync();
    })();
</script>
@endpush
