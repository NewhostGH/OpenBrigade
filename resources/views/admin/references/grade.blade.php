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

@section('title', __('admin.references.grade.title') . ' | ' . config('app.name'))

@section('content')

@php
    $categoryOptions = $categories->mapWithKeys(fn ($c) => [$c->CG_CODE => $c->CG_DESCRIPTION.(! $c->CG_ACTIVE ? ' ('.__('admin.references.grade_category.col_active').')' : '')])->all();
@endphp

<x-ob-ref-crud id="gradeTable"
    :title="__('admin.references.grade.title')"
    :parent="[['label' => __('admin.administration')], ['label' => __('admin.references.title'), 'url' => route('admin.references')]]"
    :rows="$grades"
    :reorder="['url' => route('admin.references.grade.reorder'), 'id' => fn ($g) => $g->G_GRADE, 'group' => fn ($g) => $g->G_CATEGORY, 'field' => 'category']"
    :columns="[
        ['key' => 'handle', 'label' => '', 'type' => 'html', 'exportable' => false, 'alwaysVisible' => true, 'value' => fn ($g) => '<i class=\'fas fa-grip-vertical text-muted\' style=\'cursor:grab\' title=\''.e(__('admin.references.grade.reorder_hint')).'\' aria-hidden=\'true\'></i>'],
        ['key' => 'icon', 'label' => __('admin.references.grade.col_icon'), 'type' => 'html', 'exportable' => false, 'value' => fn ($g) => view('admin.references.partials.grade-icon', ['g' => $g])->render()],
        ['key' => 'code', 'label' => __('admin.references.grade.col_code'), 'type' => 'text', 'value' => fn ($g) => $g->G_GRADE],
        ['key' => 'desc', 'label' => __('admin.references.grade.col_desc'), 'type' => 'text', 'value' => fn ($g) => $g->G_DESCRIPTION],
        ['key' => 'category', 'label' => __('admin.references.grade.field_category'), 'type' => 'text', 'value' => fn ($g) => $g->cat_label ?: $g->G_CATEGORY],
        ['key' => 'level', 'label' => __('admin.references.grade.col_level'), 'type' => 'text', 'value' => fn ($g) => $g->G_LEVEL],
        ['key' => 'members', 'label' => __('admin.references.grade.col_members'), 'type' => 'text', 'value' => fn ($g) => (int) ($counts[$g->G_GRADE] ?? 0)],
        ['key' => 'active', 'label' => __('admin.references.grade.col_active'), 'type' => 'badge', 'value' => fn ($g) => $g->G_FLAG ? 'oui' : 'non',
            'badgeMap' => ['oui' => [__('list_search.yes'), 'ob-badge-pres'], 'non' => [__('list_search.no'), 'ob-badge-archive']]],
        ['key' => 'change', 'label' => __('admin.references.grade.col_change'), 'type' => 'html', 'exportable' => false, 'value' => fn ($g) => view('admin.references.partials.grade-icon-form', ['g' => $g])->render()],
    ]"
    :fields="[
        ['name' => 'G_GRADE', 'label' => __('admin.references.grade.field_code'), 'maxlength' => 6, 'create_only' => true, 'help' => __('admin.references.grade.field_code_hint')],
        ['name' => 'G_DESCRIPTION', 'label' => __('admin.references.grade.field_desc'), 'maxlength' => 100, 'required' => true],
        ['name' => 'G_CATEGORY', 'label' => __('admin.references.grade.field_category'), 'type' => 'select', 'required' => true, 'options' => $categoryOptions],
        ['name' => 'G_LEVEL', 'label' => __('admin.references.grade.field_level'), 'type' => 'number', 'min' => 0, 'default' => 0],
        ['name' => 'G_FLAG', 'label' => __('admin.references.grade.field_active'), 'type' => 'checkbox', 'default' => true],
    ]"
    :store-url="route('admin.references.grade.store')"
    :update-url="fn ($g) => route('admin.references.grade.update', $g->G_GRADE)"
    :destroy-url="fn ($g) => route('admin.references.grade.destroy', $g->G_GRADE)"
    :values="fn ($g) => ['G_DESCRIPTION' => $g->G_DESCRIPTION, 'G_CATEGORY' => $g->G_CATEGORY, 'G_LEVEL' => $g->G_LEVEL ?? 0, 'G_FLAG' => (int) $g->G_FLAG]"
    :confirm="fn ($g) => __('admin.references.grade.delete_grade_confirm')"
    :labels="['new' => __('admin.references.grade.add'), 'edit' => __('admin.references.grade.edit'), 'empty' => __('admin.references.grade.none')]">
    <x-slot:extra>
        <form method="GET" class="d-inline-flex gap-1">
            <select name="category" class="form-select form-select-sm w-auto" onchange="this.form.submit()" aria-label="{{ __('admin.references.grade.field_category') }}">
                <option value="">{{ __('admin.references.grade.filter_all_categories') }}</option>
                @foreach($categoryOptions as $code => $label)
                    <option value="{{ $code }}" @selected($catFilter === $code)>{{ $label }}</option>
                @endforeach
            </select>
            <select name="active" class="form-select form-select-sm w-auto" onchange="this.form.submit()" aria-label="{{ __('admin.references.grade.col_active') }}">
                <option value="all" @selected($activeFilter === 'all')>{{ __('admin.references.grade.filter_active_all') }}</option>
                <option value="1" @selected($activeFilter === '1')>{{ __('admin.references.grade.filter_active_yes') }}</option>
                <option value="0" @selected($activeFilter === '0')>{{ __('admin.references.grade.filter_active_no') }}</option>
            </select>
        </form>
    </x-slot:extra>
</x-ob-ref-crud>

@endsection
