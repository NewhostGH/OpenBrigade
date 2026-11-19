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

@section('title', __('admin.references.position.title') . ' | ' . config('app.name'))

@section('content')

@php
    $flags = [
        'PS_FORMATION' => ['cb_formation', 'graduation-cap'],
        'PS_SECOURISME' => ['cb_secourisme', 'first-aid'],
        'PS_RECYCLE' => ['cb_recycle', 'sync'],
        'PS_EXPIRABLE' => ['cb_expirable', 'clock'],
        'PS_DIPLOMA' => ['cb_diploma', 'certificate'],
        'PS_AUDIT' => ['cb_audit', 'search'],
        'PS_USER_MODIFIABLE' => ['cb_user_mod', 'user-edit'],
        'PS_NATIONAL' => ['cb_national', 'flag'],
    ];
    $warnings = [0 => 'day_none', 7 => 'day_7', 30 => 'day_30', 60 => 'day_60', 90 => 'day_90', 180 => 'day_180', 365 => 'day_365'];
    $flagColumns = [];
    foreach ($flags as $field => [$label, $icon]) {
        $flagColumns[] = ['key' => $field, 'label' => __('admin.references.position.'.$label), 'type' => 'html', 'cardShow' => false,
            'value' => fn ($p) => $p->{$field} ? '<i class="fas fa-check text-success" aria-hidden="true"></i>' : '',
            'exportValue' => fn ($p) => $p->{$field} ? __('list_search.yes') : ''];
    }
    $fields = [
        ['name' => 'EQ_ID', 'label' => __('admin.references.position.form_type'), 'type' => 'select', 'required' => true, 'default' => $filterEq,
            'options' => ['' => __('admin.references.choose')] + $teams->pluck('EQ_NOM', 'EQ_ID')->all()],
        ['name' => 'TYPE', 'label' => __('admin.references.position.form_shortcode'), 'maxlength' => 20, 'required' => true],
        ['name' => 'DESCRIPTION', 'label' => __('admin.references.position.form_desc'), 'maxlength' => 60, 'required' => true],
    ];
    foreach ($flags as $field => [$label, $icon]) {
        $fields[] = ['name' => $field, 'label' => __('admin.references.position.'.$label), 'type' => 'checkbox'];
    }
    $fields[] = ['name' => 'DAYS_WARNING', 'label' => __('admin.references.position.warning_days'), 'type' => 'select', 'default' => 60,
        'options' => collect($warnings)->map(fn ($k) => __('admin.references.position.'.$k))->all()];
@endphp

<x-ob-ref-crud id="posTable"
    :title="__('admin.references.position.title')"
    :parent="[['label' => __('admin.administration')], ['label' => __('admin.references.title'), 'url' => route('admin.references')], ['label' => __('admin.references.team.title'), 'url' => route('admin.references.team')]]"
    :rows="$positions"
    :columns="[
        ['key' => 'team', 'label' => __('admin.references.position.col_type'), 'type' => 'text', 'value' => fn ($p) => $p->EQ_NOM],
        ['key' => 'code', 'label' => __('admin.references.position.col_code'), 'type' => 'text', 'value' => fn ($p) => $p->TYPE],
        ['key' => 'desc', 'label' => __('admin.references.col_description'), 'type' => 'text', 'value' => fn ($p) => $p->DESCRIPTION],
        ...$flagColumns,
    ]"
    :fields="$fields"
    :store-url="route('admin.references.position.store')"
    :update-url="fn ($p) => route('admin.references.position.update', $p->PS_ID)"
    :destroy-url="fn ($p) => route('admin.references.position.destroy', $p->PS_ID)"
    :values="fn ($p) => ['EQ_ID' => $p->EQ_ID, 'TYPE' => $p->TYPE, 'DESCRIPTION' => $p->DESCRIPTION, 'DAYS_WARNING' => $p->DAYS_WARNING] + collect($flags)->mapWithKeys(fn ($v, $f) => [$f => (int) $p->{$f}])->all()"
    :confirm="fn ($p) => __('admin.references.position.delete_confirm', ['type' => $p->TYPE, 'description' => $p->DESCRIPTION])"
    :labels="['new' => __('admin.references.position.new_title'), 'empty' => __('admin.references.position.empty')]">
    <x-slot:extra>
        <select class="form-select form-select-sm w-auto" aria-label="{{ __('admin.references.position.filter_label') }}" onchange="window.location = this.value">
            <option value="{{ route('admin.references.position') }}" @selected($filterEq == 0)>{{ __('admin.references.position.filter_all') }}</option>
            @foreach($teams as $t)
                <option value="{{ route('admin.references.position', ['eq' => $t->EQ_ID]) }}" @selected($filterEq == $t->EQ_ID)>{{ $t->EQ_NOM }}</option>
            @endforeach
        </select>
    </x-slot:extra>
</x-ob-ref-crud>

@endsection
