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

@section('title', __('admin.references.consumable_type.title') . ' | ' . config('app.name'))

@section('content')

<x-ob-ref-crud id="ctypeTable"
    :title="__('admin.references.consumable_type.title')"
    :parent="[['label' => __('admin.administration')], ['label' => __('admin.references.title'), 'url' => route('admin.references')]]"
    :rows="$items"
    :columns="[
        ['key' => 'cat', 'label' => __('admin.references.col_category'), 'type' => 'text', 'value' => fn ($i) => $i->CC_CODE],
        ['key' => 'desc', 'label' => __('admin.references.col_description'), 'type' => 'text', 'value' => fn ($i) => $i->TC_DESCRIPTION],
        ['key' => 'cond', 'label' => __('admin.references.consumable_type.col_cond'), 'type' => 'text', 'value' => fn ($i) => $packagings[$i->TC_CONDITIONNEMENT] ?? $i->TC_CONDITIONNEMENT],
        ['key' => 'unit', 'label' => __('admin.references.consumable_type.col_unit'), 'type' => 'text', 'value' => fn ($i) => $units[$i->TC_UNITE_MESURE] ?? $i->TC_UNITE_MESURE],
        ['key' => 'qty', 'label' => __('admin.references.consumable_type.col_qty'), 'type' => 'text', 'value' => fn ($i) => $i->TC_QUANTITE_PAR_UNITE],
        ['key' => 'expiry', 'label' => __('admin.references.consumable_type.col_expiry'), 'type' => 'badge', 'value' => fn ($i) => $i->TC_PEREMPTION ? 'oui' : 'non',
            'badgeMap' => ['oui' => [__('list_search.yes'), 'ob-badge-pres'], 'non' => [__('list_search.no'), 'ob-badge-archive']]],
    ]"
    :fields="[
        ['name' => 'TC_DESCRIPTION', 'label' => __('admin.references.col_description'), 'maxlength' => 100, 'required' => true],
        ['name' => 'CC_CODE', 'label' => __('admin.references.col_category'), 'maxlength' => 12, 'required' => true],
        ['name' => 'TC_CONDITIONNEMENT', 'label' => __('admin.references.consumable_type.label_cond'), 'type' => 'select', 'required' => true, 'options' => $packagings],
        ['name' => 'TC_UNITE_MESURE', 'label' => __('admin.references.consumable_type.label_unit'), 'type' => 'select', 'required' => true, 'options' => $units],
        ['name' => 'TC_QUANTITE_PAR_UNITE', 'label' => __('admin.references.consumable_type.label_qty'), 'type' => 'number', 'min' => 0, 'step' => '0.01', 'required' => true, 'default' => 1],
        ['name' => 'TC_PEREMPTION', 'label' => __('admin.references.consumable_type.label_expiry'), 'type' => 'checkbox'],
    ]"
    :store-url="route('admin.references.consumable-type.store')"
    :update-url="fn ($i) => route('admin.references.consumable-type.update', $i->TC_ID)"
    :destroy-url="fn ($i) => route('admin.references.consumable-type.destroy', $i->TC_ID)"
    :values="fn ($i) => ['TC_DESCRIPTION' => $i->TC_DESCRIPTION, 'CC_CODE' => $i->CC_CODE, 'TC_CONDITIONNEMENT' => $i->TC_CONDITIONNEMENT, 'TC_UNITE_MESURE' => $i->TC_UNITE_MESURE, 'TC_QUANTITE_PAR_UNITE' => $i->TC_QUANTITE_PAR_UNITE, 'TC_PEREMPTION' => (int) $i->TC_PEREMPTION]"
    :confirm="fn ($i) => __('admin.references.consumable_type.delete_confirm', ['description' => $i->TC_DESCRIPTION])"
    :labels="['new' => __('admin.references.consumable_type.new_title'), 'empty' => __('admin.references.consumable_type.empty')]"/>

@endsection
