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

@section('title', __('admin.references.equipment_category.title') . ' | ' . config('app.name'))

@section('content')

<x-ob-ref-crud id="ecTable"
    :title="__('admin.references.equipment_category.title')"
    :parent="[['label' => __('admin.administration')], ['label' => __('admin.references.title'), 'url' => route('admin.references')]]"
    :rows="$items"
    :columns="[
        ['key' => 'icon', 'label' => __('admin.references.col_icon'), 'type' => 'html', 'exportable' => false, 'value' => fn ($i) => '<i class=\'fas fa-'.e($i->PICTURE ?: 'cog').'\' aria-hidden=\'true\'></i>'],
        ['key' => 'name', 'label' => __('admin.references.equipment_category.col_name'), 'type' => 'text', 'value' => fn ($i) => $i->TM_USAGE],
        ['key' => 'desc', 'label' => __('admin.references.col_description'), 'type' => 'text', 'value' => fn ($i) => $i->CM_DESCRIPTION],
        ['key' => 'types', 'label' => __('admin.references.equipment_category.col_types'), 'type' => 'text', 'value' => fn ($i) => $i->nb_types],
    ]"
    :fields="[
        ['name' => 'TM_USAGE', 'label' => __('admin.references.equipment_category.col_name'), 'maxlength' => 20, 'required' => true, 'placeholder' => __('admin.references.equipment_category.ph_code'), 'help' => __('admin.references.equipment_category.name_title')],
        ['name' => 'CM_DESCRIPTION', 'label' => __('admin.references.col_description'), 'maxlength' => 100, 'required' => true],
        ['name' => 'PICTURE', 'label' => __('admin.references.col_icon_fa'), 'maxlength' => 40, 'default' => 'cog', 'help' => strip_tags(__('admin.references.equipment_category.icon_hint'))],
    ]"
    :store-url="route('admin.references.equipment-category.store')"
    :update-url="fn ($i) => route('admin.references.equipment-category.update', $i->TM_USAGE)"
    :destroy-url="fn ($i) => route('admin.references.equipment-category.destroy', $i->TM_USAGE)"
    :values="fn ($i) => ['TM_USAGE' => $i->TM_USAGE, 'CM_DESCRIPTION' => $i->CM_DESCRIPTION, 'PICTURE' => $i->PICTURE]"
    :confirm="fn ($i) => __('admin.references.equipment_category.delete_confirm', ['description' => $i->CM_DESCRIPTION])"
    :labels="['new' => __('admin.references.equipment_category.new_title'), 'empty' => __('admin.references.equipment_category.empty')]"/>

@endsection
