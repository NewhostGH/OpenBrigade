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

@section('title', $vehicule ? __('vehicle.form_edit_title', ['app' => config('app.name')]) : __('vehicle.form_new_title', ['app' => config('app.name')]))

@section('content')

@php
    $isEdit     = $vehicule !== null;
    $formAction = $isEdit ? route('vehicle.update', $vehicule->V_ID) : route('vehicle.store');

    $val = fn(string $field, $default = null) => old($field, $isEdit ? ($vehicule->$field ?? $default) : $default);

    // Breadcrumb built in PHP: @if cannot live inside a PHP expression
    $breadcrumb = [['label' => __('vehicle.title'), 'url' => route('vehicle.index')]];
    if ($isEdit) {
        $breadcrumb[] = ['label' => $vehicule->V_IMMATRICULATION ?: $vehicule->V_INDICATIF,
                         'url'   => route('vehicle.show', $vehicule->V_ID)];
        $breadcrumb[] = ['label' => __('vehicle.breadcrumb_edit')];
    } else {
        $breadcrumb[] = ['label' => __('vehicle.breadcrumb_new')];
    }

    // Date urgency left-border color (edit mode only)
    $dateBorder = function (string $field) use ($vehicule, $isEdit): string {
        if (! $isEdit) return 'var(--ob-surface-border)';
        $date = $vehicule->$field ?? null;
        if (! $date) return 'var(--ob-surface-border)';
        if ($date->isPast())                    return 'var(--ob-red-ink)';
        if ($date->lte(now()->addDays(30)))     return 'var(--ob-warn-ink)';
        return 'var(--ob-ok-ink)';
    };
    $dateHint = function (string $field) use ($vehicule, $isEdit): string {
        if (! $isEdit) return '';
        $date = $vehicule->$field ?? null;
        if (! $date) return '';
        $diff = (int) now()->diffInDays($date, false);
        if ($diff < 0) return __('vehicle.hint_expired', ['days' => abs($diff)]);
        return __('vehicle.hint_in', ['days' => $diff]);
    };
@endphp

<x-ob-breadcrumb :items="$breadcrumb">
    @if($isEdit)
        <a href="{{ route('vehicle.show', $vehicule->V_ID) }}" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-book me-1" aria-hidden="true"></i><span>{{ __('vehicle.btn_view_sheet') }}</span>
        </a>
    @endif
</x-ob-breadcrumb>

<div class="mx-3 mt-3">
    <article class="ob-cg ob-cg-edit">
    <form method="POST" action="{{ $formAction }}">
    @csrf
    @if ($isEdit) @method('PUT') @endif
        <header class="ob-cg-head">
            <div>
                <div class="ob-cg-kicker"><i class="fas fa-{{ $isEdit ? 'edit' : 'plus-circle' }} me-1"></i>{{ __('vehicle.card_kicker') }}</div>
                <h1 class="ob-cg-title">{{ $isEdit
                    ? __('vehicle.edit_title', ['name' => $vehicule->V_IMMATRICULATION ?: $vehicule->V_INDICATIF])
                    : __('vehicle.new_vehicle') }}</h1>
            </div>
        </header>

        <x-ob-form-errors class="m-3"/>

        <div class="ob-cg-grid">
            <label class="ob-cg-cell ob-cg-plate-cell" for="V_IMMATRICULATION">
                <span class="ob-cg-cap">{{ __('vehicle.label_immatriculation') }} <span class="text-danger">*</span></span>
                <input type="text" id="V_IMMATRICULATION" name="V_IMMATRICULATION" class="@error('V_IMMATRICULATION') is-invalid @enderror"
                       value="{{ $val('V_IMMATRICULATION', '') }}" maxlength="20" required autofocus
                       oninput="this.value=this.value.toUpperCase()">
                @error('V_IMMATRICULATION')<small class="ob-cg-error">{{ $message }}</small>@enderror
            </label>
            <label class="ob-cg-cell" for="V_INDICATIF">
                <span class="ob-cg-cap">{{ __('vehicle.label_indicatif') }}</span>
                <input type="text" id="V_INDICATIF" name="V_INDICATIF" value="{{ $val('V_INDICATIF', '') }}" maxlength="50">
            </label>
            <label class="ob-cg-cell" for="V_INVENTAIRE">
                <span class="ob-cg-cap">{{ __('vehicle.label_inventaire') }}</span>
                <input type="text" id="V_INVENTAIRE" name="V_INVENTAIRE" value="{{ $val('V_INVENTAIRE', '') }}" maxlength="50">
            </label>

            <label class="ob-cg-cell" for="TV_CODE">
                <span class="ob-cg-cap">{{ __('vehicle.label_type') }} <span class="text-danger">*</span></span>
                <select id="TV_CODE" name="TV_CODE" required class="@error('TV_CODE') is-invalid @enderror">
                    <option value="">{{ __('vehicle.choose') }}</option>
                    @php $currentUsage = null; @endphp
                    @foreach ($types as $t)
                        @if($t->TV_USAGE !== $currentUsage)
                            @if($currentUsage !== null) </optgroup> @endif
                            @if($t->TV_USAGE) <optgroup label="{{ $t->TV_USAGE }}"> @endif
                            @php $currentUsage = $t->TV_USAGE; @endphp
                        @endif
                        <option value="{{ $t->TV_CODE }}" {{ $val('TV_CODE') === $t->TV_CODE ? 'selected' : '' }}>
                            {{ $t->TV_CODE }}{{ $t->TV_LIBELLE ? \App\Support\Typography::dash() . $t->TV_LIBELLE : '' }}
                        </option>
                    @endforeach
                    @if($currentUsage !== null) </optgroup> @endif
                </select>
            </label>
            <label class="ob-cg-cell" for="V_MODELE">
                <span class="ob-cg-cap">{{ __('vehicle.label_modele') }}</span>
                <input type="text" id="V_MODELE" name="V_MODELE" value="{{ $val('V_MODELE', '') }}" maxlength="50">
            </label>
            <label class="ob-cg-cell" for="V_ANNEE">
                <span class="ob-cg-cap">{{ __('vehicle.label_annee') }}</span>
                <input type="number" id="V_ANNEE" name="V_ANNEE" class="@error('V_ANNEE') is-invalid @enderror"
                       value="{{ $val('V_ANNEE', '') }}" min="1900" max="2100" placeholder="{{ date('Y') }}">
            </label>

            @feature('multi_site')
            <div class="ob-cg-cell">
                <label class="ob-cg-cap" for="S_ID">{{ __('vehicle.label_section') }} <span class="text-danger">*</span></label>
                {{-- @error n'est pas compilé dans les attributs de composant: expression liée obligatoire. --}}
                <x-ob-section-select id="S_ID" name="S_ID" required
                                     :selected="$val('S_ID', $userSection)"
                                     :class="$errors->has('S_ID') ? 'is-invalid' : ''" />
            </div>
            @else
                {{-- Multi sites désactivé : la donnée est conservée telle quelle. --}}
                <input type="hidden" name="S_ID" value="{{ $val('S_ID', $userSection) }}">
            @endfeature
            <label class="ob-cg-cell" for="VP_ID">
                <span class="ob-cg-cap">{{ __('vehicle.label_position') }} <span class="text-danger">*</span></span>
                <select id="VP_ID" name="VP_ID" class="@error('VP_ID') is-invalid @enderror" required>
                    <option value="">{{ __('vehicle.choose') }}</option>
                    @foreach ($positions as $p)
                        @php $selected = $val('VP_ID') === $p->VP_ID || (!$isEdit && $p->VP_OPERATIONNEL && $loop->first); @endphp
                        <option value="{{ $p->VP_ID }}" {{ $selected ? 'selected' : '' }}>{{ $p->VP_LIBELLE }}</option>
                    @endforeach
                </select>
                @error('VP_ID')<small class="ob-cg-error">{{ $message }}</small>@enderror
            </label>
            <label class="ob-cg-cell" for="V_KM">
                <span class="ob-cg-cap">{{ __('vehicle.label_km') }} ({{ __('vehicle.unit_km') }})</span>
                <input type="number" id="V_KM" name="V_KM" value="{{ $val('V_KM', '') }}" min="0" placeholder="0">
            </label>
            <label class="ob-cg-cell" for="V_KM_REVISION">
                <span class="ob-cg-cap">{{ __('vehicle.label_km_revision') }} ({{ __('vehicle.unit_km') }})</span>
                <input type="number" id="V_KM_REVISION" name="V_KM_REVISION" value="{{ $val('V_KM_REVISION', '') }}" min="0" placeholder="0">
            </label>

            @foreach([
                ['V_ASS_DATE', __('vehicle.exp_insurance'), 'fas fa-shield-alt'],
                ['V_CT_DATE', __('vehicle.exp_ct'), 'fas fa-clipboard-check'],
                ['V_REV_DATE', __('vehicle.exp_revision'), 'fas fa-wrench'],
                ['V_TITRE_DATE', __('vehicle.exp_titre'), 'fas fa-id-card'],
            ] as [$field, $label, $icon])
                @php
                    $raw = $val($field);
                    $fmted = $raw ? \Carbon\Carbon::parse($raw)->format('Y-m-d') : '';
                    $state = $isEdit && $vehicule->$field ? ($vehicule->$field->isPast() ? 'late' : ($vehicule->$field->lte(now()->addDays(30)) ? 'soon' : 'ok')) : 'none';
                @endphp
                <label class="ob-cg-cell ob-cg-due ob-cg-due-{{ $state }}" for="{{ $field }}">
                    <span class="ob-cg-cap"><i class="{{ $icon }} me-1"></i>{{ $label }}</span>
                    <input type="date" id="{{ $field }}" name="{{ $field }}" value="{{ $fmted }}">
                    @if($dateHint($field))<small class="ob-cg-hint">{{ $dateHint($field) }}</small>@endif
                </label>
            @endforeach

            <div class="ob-cg-cell ob-cg-wide">
                <span class="ob-cg-cap">{{ __('vehicle.section_equipment') }}</span>
                <div class="ob-veh-flags">
                    @foreach([
                        ['V_FLAG1', 'fas fa-snowflake', __('vehicle.flag_snow')],
                        ['V_FLAG2', 'fas fa-wind', __('vehicle.flag_clim')],
                        ['V_FLAG3', 'fas fa-bullhorn', __('vehicle.flag_pa')],
                        ['V_FLAG4', 'fas fa-link', __('vehicle.flag_attelage')],
                        ['V_EXTERNE', 'fas fa-external-link-alt', __('vehicle.flag_externe')],
                    ] as [$flagKey, $flagIcon, $flagLabel])
                        <label class="ob-veh-flag ob-veh-flag-pick" for="{{ $flagKey }}">
                            <input type="checkbox" id="{{ $flagKey }}" name="{{ $flagKey }}" value="1" {{ $val($flagKey) ? 'checked' : '' }}>
                            <i class="{{ $flagIcon }}"></i><span>{{ $flagLabel }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <label class="ob-cg-cell ob-cg-wide" for="V_COMMENT">
                <span class="ob-cg-cap">{{ __('vehicle.section_comment') }}</span>
                <textarea id="V_COMMENT" name="V_COMMENT" rows="3" maxlength="2000"
                          placeholder="{{ __('vehicle.comment_placeholder') }}">{{ $val('V_COMMENT', '') }}</textarea>
            </label>
        </div>

        <div class="ob-cg-foot">
            <button type="submit" class="btn btn-primary btn-sm px-4">
                <i class="fas fa-save me-1"></i> {{ $isEdit ? __('vehicle.btn_save_edit') : __('vehicle.btn_create') }}
            </button>
            <a href="{{ $isEdit ? route('vehicle.show', $vehicule->V_ID) : route('vehicle.index') }}" class="btn btn-outline-secondary btn-sm">
                {{ __('common.cancel') }}
            </a>
        </div>
    </form>

    {{-- ── Danger zone: a ruled section of the card ───────────────────────────── --}}
    @if ($isEdit && auth()->user()->hasPermission(19))
        <section class="ob-cg-sect ob-cg-danger">
            <div class="ob-cg-cell ob-cg-wide">
                <span class="ob-cg-cap"><i class="fas fa-trash me-1"></i>{{ __('vehicle.danger_zone_title') }}</span>
                <div class="ob-cg-danger-row">
                    <p class="mb-0">{{ __('vehicle.danger_zone_desc') }}</p>
                    <form method="POST" action="{{ route('vehicle.destroy', $vehicule->V_ID) }}"
                          data-confirm="{{ __('vehicle.confirm_delete') }}">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger flex-shrink-0">
                            <i class="fas fa-trash me-1"></i> {{ __('common.delete') }}
                        </button>
                    </form>
                </div>
            </div>
        </section>
    @endif
    </article>

</div>

@endsection
