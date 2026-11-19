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

@section('title', __('expense.types.title') . ' | ' . config('app.name'))

@section('content')

<datalist id="tfCategories">
    @foreach ($categories as $c)
        <option value="{{ $c }}">
    @endforeach
</datalist>

<x-ob-ref-crud id="tfTable"
    :title="__('expense.types.title')"
    :parent="[['label' => __('admin.administration')], ['label' => __('admin.references.title'), 'url' => route('admin.references')]]"
    :rows="$items"
    :columns="[
        ['key' => 'code', 'label' => __('expense.types.col_code'), 'type' => 'text', 'value' => fn ($i) => $i->TF_CODE],
        ['key' => 'desc', 'label' => __('expense.types.col_description'), 'type' => 'text', 'value' => fn ($i) => $i->TF_DESCRIPTION],
        ['key' => 'cat', 'label' => __('expense.types.col_category'), 'type' => 'text', 'value' => fn ($i) => $i->TF_CATEGORIE],
        ['key' => 'price', 'label' => __('expense.types.col_price'), 'type' => 'text', 'value' => fn ($i) => $i->TF_PRIX_UNITAIRE],
        ['key' => 'unit', 'label' => __('expense.types.col_unit'), 'type' => 'text', 'value' => fn ($i) => $i->TF_UNITE],
        ['key' => 'usage', 'label' => __('expense.types.col_usage'), 'type' => 'text', 'value' => fn ($i) => $i->nb_used],
    ]"
    :fields="[
        ['name' => 'TF_CODE', 'label' => __('expense.types.col_code'), 'maxlength' => 5, 'required' => true, 'create_only' => true],
        ['name' => 'TF_DESCRIPTION', 'label' => __('expense.types.col_description'), 'maxlength' => 40, 'required' => true],
        ['name' => 'TF_CATEGORIE', 'label' => __('expense.types.col_category'), 'maxlength' => 30, 'required' => true, 'list' => 'tfCategories'],
        ['name' => 'TF_PRIX_UNITAIRE', 'label' => __('expense.types.col_price'), 'type' => 'number', 'step' => '0.001', 'min' => 0, 'max' => 1000],
        ['name' => 'TF_UNITE', 'label' => __('expense.types.col_unit'), 'maxlength' => 6, 'placeholder' => __('expense.types.ph_unit'), 'help' => __('expense.types.hint')],
    ]"
    :store-url="route('admin.references.expense-type.store')"
    :update-url="fn ($i) => route('admin.references.expense-type.update', $i->TF_CODE)"
    :destroy-url="fn ($i) => route('admin.references.expense-type.destroy', $i->TF_CODE)"
    :values="fn ($i) => ['TF_DESCRIPTION' => $i->TF_DESCRIPTION, 'TF_CATEGORIE' => $i->TF_CATEGORIE, 'TF_PRIX_UNITAIRE' => $i->TF_PRIX_UNITAIRE, 'TF_UNITE' => $i->TF_UNITE]"
    :confirm="fn ($i) => __('expense.types.delete_confirm', ['name' => $i->TF_DESCRIPTION])"
    :labels="['new' => __('expense.types.new_title'), 'empty' => __('expense.types.empty')]"/>

@endsection
