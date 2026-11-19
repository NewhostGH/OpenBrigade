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

@section('title', __('admin.references.consumable_category.title') . ' | ' . config('app.name'))

@section('content')

<x-ob-ref-crud id="ccTable"
    :title="__('admin.references.consumable_category.title')"
    :parent="[['label' => __('admin.administration')], ['label' => __('admin.references.title'), 'url' => route('admin.references')]]"
    :rows="$items"
    :columns="[
        ['key' => 'icon', 'label' => __('admin.references.consumable_category.col_icon'), 'type' => 'html', 'exportable' => false, 'value' => fn ($i) => '<i class=\'fas fa-'.e($i->CC_IMAGE ?: 'boxes').'\' aria-hidden=\'true\'></i>'],
        ['key' => 'code', 'label' => __('admin.references.consumable_category.col_code'), 'type' => 'text', 'value' => fn ($i) => $i->CC_CODE],
        ['key' => 'name', 'label' => __('admin.references.consumable_category.col_name'), 'type' => 'text', 'value' => fn ($i) => $i->CC_NAME],
        ['key' => 'desc', 'label' => __('admin.references.consumable_category.col_desc'), 'type' => 'text', 'value' => fn ($i) => $i->CC_DESCRIPTION],
        ['key' => 'order', 'label' => __('admin.references.consumable_category.col_order'), 'type' => 'text', 'value' => fn ($i) => $i->CC_ORDER],
    ]"
    :fields="[
        ['name' => 'CC_CODE', 'label' => __('admin.references.consumable_category.col_code'), 'maxlength' => 12, 'required' => true, 'create_only' => true, 'placeholder' => __('admin.references.consumable_category.ph_code'), 'help' => __('admin.references.consumable_category.code_pattern_title')],
        ['name' => 'CC_NAME', 'label' => __('admin.references.consumable_category.col_name'), 'maxlength' => 50, 'required' => true],
        ['name' => 'CC_DESCRIPTION', 'label' => __('admin.references.consumable_category.col_desc'), 'maxlength' => 100],
        ['name' => 'CC_IMAGE', 'label' => __('admin.references.col_icon_fa'), 'maxlength' => 40, 'default' => 'boxes', 'help' => strip_tags(__('admin.references.consumable_category.icon_hint'))],
        ['name' => 'CC_ORDER', 'label' => __('admin.references.consumable_category.col_order'), 'type' => 'number', 'default' => 0],
    ]"
    :store-url="route('admin.references.consumable-category.store')"
    :update-url="fn ($i) => route('admin.references.consumable-category.update', $i->CC_CODE)"
    :destroy-url="fn ($i) => route('admin.references.consumable-category.destroy', $i->CC_CODE)"
    :values="fn ($i) => ['CC_NAME' => $i->CC_NAME, 'CC_DESCRIPTION' => $i->CC_DESCRIPTION, 'CC_IMAGE' => $i->CC_IMAGE, 'CC_ORDER' => $i->CC_ORDER]"
    :deletable="fn ($i) => ($usageCounts[$i->CC_CODE] ?? 0) == 0"
    :confirm="fn ($i) => __('admin.references.consumable_category.delete_confirm', ['name' => $i->CC_NAME])"
    :labels="['new' => __('admin.references.consumable_category.new_title'), 'empty' => __('admin.references.consumable_category.empty')]"/>

@endsection
