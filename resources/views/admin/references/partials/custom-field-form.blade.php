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
{{-- Fields of one custom_field row, shared by the add form and each edit form.
     $field is null when adding; $types lists the allowed CF_TYPE values and
     $entities the object types (CustomFieldService::ENTITIES) as key => label. --}}
@php
    $f = $field ?? null;
    $uid = $f ? 'cf'.$f->CF_ID : 'cfnew';
    $val = fn ($col, $default = null) => $f ? old($col, $f->$col) : old($col, $default);
@endphp
<div class="row g-2 align-items-end">
    <div class="col-6 col-md-3">
        <label class="form-label form-label-sm" for="{{ $uid }}-entity">{{ __('admin.references.custom_field.col_entity') }} <span class="text-danger">*</span></label>
        <select id="{{ $uid }}-entity" name="CF_ENTITY" class="form-select form-select-sm" required>
            @foreach ($entities as $key => $label)
                <option value="{{ $key }}" @selected($val('CF_ENTITY', array_key_first($entities)) === $key)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-6 col-md-3">
        <label class="form-label form-label-sm" for="{{ $uid }}-title">{{ __('admin.references.custom_field.col_title') }} <span class="text-danger">*</span></label>
        <input type="text" id="{{ $uid }}-title" name="CF_TITLE" value="{{ $val('CF_TITLE') }}"
               class="form-control form-control-sm" maxlength="30" required
               placeholder="{{ __('admin.references.custom_field.ph_title') }}">
    </div>
    <div class="col-12 col-md-4">
        <label class="form-label form-label-sm" for="{{ $uid }}-comment">{{ __('admin.references.custom_field.col_comment') }}</label>
        <input type="text" id="{{ $uid }}-comment" name="CF_COMMENT" value="{{ $val('CF_COMMENT') }}"
               class="form-control form-control-sm" maxlength="60"
               placeholder="{{ __('admin.references.custom_field.ph_comment') }}">
    </div>
    <div class="col-12 col-md-2">
        <label class="form-label form-label-sm" for="{{ $uid }}-type">{{ __('admin.references.custom_field.col_type') }} <span class="text-danger">*</span></label>
        <select id="{{ $uid }}-type" name="CF_TYPE" class="form-select form-select-sm" required>
            @foreach ($types as $t)
                <option value="{{ $t }}" @selected($val('CF_TYPE', 'text') === $t)>{{ __('admin.references.custom_field.type_'.$t) }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-6 col-md-2">
        <label class="form-label form-label-sm" for="{{ $uid }}-max">{{ __('admin.references.custom_field.label_maxlength') }}</label>
        <input type="number" id="{{ $uid }}-max" name="CF_MAXLENGTH" value="{{ $val('CF_MAXLENGTH', 0) }}"
               class="form-control form-control-sm" min="0" max="1000"
               title="{{ __('admin.references.custom_field.hint_maxlength') }}">
    </div>
    <div class="col-6 col-md-2">
        <label class="form-label form-label-sm" for="{{ $uid }}-order">{{ __('admin.references.custom_field.col_order') }}</label>
        <input type="number" id="{{ $uid }}-order" name="CF_ORDER" value="{{ $val('CF_ORDER', $nextOrder ?? null) }}"
               class="form-control form-control-sm" min="0" max="32000">
    </div>
    <div class="col-12 col-md-8 d-flex flex-wrap gap-3 pb-1">
        <div class="form-check">
            <input type="hidden" name="CF_NUMERIC" value="0">
            <input class="form-check-input" type="checkbox" id="{{ $uid }}-num" name="CF_NUMERIC" value="1" @checked($val('CF_NUMERIC', 0))>
            <label class="form-check-label small" for="{{ $uid }}-num">{{ __('admin.references.custom_field.label_numeric') }}</label>
        </div>
        <div class="form-check">
            <input type="hidden" name="CF_USER_VISIBLE" value="0">
            <input class="form-check-input" type="checkbox" id="{{ $uid }}-vis" name="CF_USER_VISIBLE" value="1" @checked($val('CF_USER_VISIBLE', 1))>
            <label class="form-check-label small" for="{{ $uid }}-vis">{{ __('admin.references.custom_field.label_visible') }}</label>
        </div>
        <div class="form-check">
            <input type="hidden" name="CF_USER_MODIFIABLE" value="0">
            <input class="form-check-input" type="checkbox" id="{{ $uid }}-mod" name="CF_USER_MODIFIABLE" value="1" @checked($val('CF_USER_MODIFIABLE', 1))>
            <label class="form-check-label small" for="{{ $uid }}-mod">{{ __('admin.references.custom_field.label_modifiable') }}</label>
        </div>
    </div>
    <div class="col-12 col-md-2 text-md-end d-flex flex-md-column gap-2">
        @if ($f)
            <button type="submit" form="cfDelete{{ $f->CF_ID }}" class="btn btn-sm btn-outline-danger">
                <i class="fas fa-trash me-1" aria-hidden="true"></i>{{ __('common.delete') }}
            </button>
        @endif
        <button type="submit" class="btn btn-sm btn-primary">
            @if ($f)
                <i class="fas fa-save me-1"></i>{{ __('common.save') }}
            @else
                <i class="fas fa-plus me-1"></i>{{ __('common.add') }}
            @endif
        </button>
    </div>
</div>
