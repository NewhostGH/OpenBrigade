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

@section('title', __('admin.references.grade_category.title') . ' | ' . config('app.name'))

@section('content')

<x-ob-ref-crud id="gcTable"
    :title="__('admin.references.grade_category.title')"
    :parent="[['label' => __('admin.administration')], ['label' => __('admin.references.title'), 'url' => route('admin.references')]]"
    :rows="$categories"
    :columns="[
        ['key' => 'code', 'label' => __('admin.references.col_code'), 'type' => 'text', 'value' => fn ($c) => $c->CG_CODE],
        ['key' => 'desc', 'label' => __('admin.references.col_description'), 'type' => 'text', 'value' => fn ($c) => $c->CG_DESCRIPTION],
        ['key' => 'grades', 'label' => __('admin.references.grade_category.col_grades'), 'type' => 'text', 'value' => fn ($c) => $gradeCounts[$c->CG_CODE] ?? 0],
        ['key' => 'active', 'label' => __('admin.references.grade_category.col_active'), 'type' => 'badge', 'value' => fn ($c) => $c->CG_ACTIVE ? 'oui' : 'non',
            'badgeMap' => ['oui' => [__('list_search.yes'), 'ob-badge-pres'], 'non' => [__('list_search.no'), 'ob-badge-archive']]],
    ]"
    :fields="[
        ['name' => 'CG_CODE', 'label' => __('admin.references.col_code'), 'maxlength' => 10, 'required' => true, 'create_only' => true],
        ['name' => 'CG_DESCRIPTION', 'label' => __('admin.references.col_description'), 'maxlength' => 100, 'required' => true, 'placeholder' => __('admin.references.grade_category.ph_desc')],
        ['name' => 'CG_ACTIVE', 'label' => __('admin.references.grade_category.col_active'), 'type' => 'checkbox', 'default' => true],
    ]"
    :store-url="route('admin.references.grade-category.store')"
    :update-url="fn ($c) => route('admin.references.grade-category.update', $c->CG_CODE)"
    :destroy-url="fn ($c) => route('admin.references.grade-category.destroy', $c->CG_CODE)"
    :values="fn ($c) => ['CG_DESCRIPTION' => $c->CG_DESCRIPTION, 'CG_ACTIVE' => (int) $c->CG_ACTIVE]"
    :confirm="fn ($c) => __('admin.references.grade_category.delete_confirm', ['code' => $c->CG_CODE])"
    :labels="['new' => __('admin.references.grade_category.new_title'), 'empty' => __('admin.references.grade_category.empty')]">
</x-ob-ref-crud>

@endsection
