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

@section('title', __('admin.references.equipment_type.title') . ' | ' . config('app.name'))

@section('content')

@php
    $usages = $categories->mapWithKeys(fn ($c) => [$c->TM_USAGE => \App\Support\Typography::join($c->TM_USAGE, $c->CM_DESCRIPTION)])->all() ?: ['DIVERS' => 'DIVERS'];
@endphp

<x-ob-ref-crud id="etTable"
    :title="__('admin.references.equipment_type.title')"
    :parent="[['label' => __('admin.administration')], ['label' => __('admin.references.title'), 'url' => route('admin.references')]]"
    :rows="$items"
    :columns="[
        ['key' => 'code', 'label' => __('admin.references.col_code'), 'type' => 'text', 'value' => fn ($i) => $i->TM_CODE],
        ['key' => 'desc', 'label' => __('admin.references.col_description'), 'type' => 'text', 'value' => fn ($i) => $i->TM_DESCRIPTION],
        ['key' => 'usage', 'label' => __('admin.references.equipment_type.col_usage'), 'type' => 'text', 'value' => fn ($i) => $i->TM_USAGE ?: __('admin.references.equipment_type.no_usage')],
    ]"
    :fields="[
        ['name' => 'TM_CODE', 'label' => __('admin.references.col_code'), 'maxlength' => 20, 'required' => true],
        ['name' => 'TM_DESCRIPTION', 'label' => __('admin.references.col_description'), 'maxlength' => 100, 'required' => true],
        ['name' => 'TM_USAGE', 'label' => __('admin.references.col_category'), 'type' => 'select', 'options' => $usages, 'default' => 'DIVERS'],
    ]"
    :store-url="route('admin.references.equipment-type.store')"
    :update-url="fn ($i) => route('admin.references.equipment-type.update', $i->TM_ID)"
    :destroy-url="fn ($i) => route('admin.references.equipment-type.destroy', $i->TM_ID)"
    :values="fn ($i) => ['TM_CODE' => $i->TM_CODE, 'TM_DESCRIPTION' => $i->TM_DESCRIPTION, 'TM_USAGE' => $i->TM_USAGE]"
    :confirm="fn ($i) => __('admin.references.equipment_type.delete_confirm', ['description' => $i->TM_DESCRIPTION])"
    :labels="['new' => __('admin.references.equipment_type.new_title'), 'empty' => __('admin.references.equipment_type.empty')]"/>

@endsection
