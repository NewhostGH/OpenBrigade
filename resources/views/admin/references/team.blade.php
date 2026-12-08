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

@section('title', __('admin.references.team.title') . ' | ' . config('app.name'))

@section('content')

<x-ob-ref-crud id="teamTable"
    :title="__('admin.references.team.title')"
    :parent="[['label' => __('admin.administration')], ['label' => __('admin.references.title'), 'url' => route('admin.references')]]"
    :rows="$teams"
    :columns="[
        ['key' => 'id', 'label' => '#', 'type' => 'text', 'value' => fn ($t) => $t->EQ_ID],
        ['key' => 'name', 'label' => __('admin.references.col_name'), 'type' => 'text', 'value' => fn ($t) => $t->EQ_NOM],
        ['key' => 'skills', 'label' => __('admin.references.team.col_skills'), 'type' => 'html',
            'value' => fn ($t) => '<a href=\''.e(route('admin.references.position', ['eq' => $t->EQ_ID])).'\' class=\'ob-badge ob-badge-int text-decoration-none\'>'.(int) $t->NB_POSTES.'</a>',
            'exportValue' => fn ($t) => $t->NB_POSTES],
        ['key' => 'order', 'label' => __('admin.references.col_order'), 'type' => 'text', 'value' => fn ($t) => $t->EQ_ORDER],
    ]"
    :fields="[
        ['name' => 'EQ_NOM', 'label' => __('admin.references.col_name'), 'maxlength' => 50, 'required' => true, 'placeholder' => __('admin.references.team.ph_name')],
        ['name' => 'EQ_ORDER', 'label' => __('admin.references.col_order'), 'type' => 'number', 'min' => 0, 'max' => 9999, 'required' => true, 'default' => 10],
    ]"
    :store-url="route('admin.references.team.store')"
    :update-url="fn ($t) => route('admin.references.team.update', $t->EQ_ID)"
    :destroy-url="fn ($t) => route('admin.references.team.destroy', $t->EQ_ID)"
    :values="fn ($t) => ['EQ_NOM' => $t->EQ_NOM, 'EQ_ORDER' => $t->EQ_ORDER]"
    :deletable="fn ($t) => $t->NB_POSTES == 0"
    :confirm="fn ($t) => __('admin.references.team.delete_confirm', ['name' => $t->EQ_NOM])"
    :labels="['new' => __('admin.references.team.new_title'), 'empty' => __('admin.references.team.empty')]">
</x-ob-ref-crud>

@endsection
