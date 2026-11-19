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

@section('title', __('admin.references.participation_type.title') . ' | ' . config('app.name'))

@section('content')

@php
    $skills = ['' => __('admin.references.none_option')] + $postes->mapWithKeys(fn ($p) => [$p->PS_ID => \App\Support\Typography::join($p->TYPE, $p->DESCRIPTION)])->all();
    $events = ['' => __('admin.references.choose')] + $eventTypes->pluck('TE_LIBELLE', 'TE_CODE')->all();
@endphp

<x-ob-ref-crud id="ptTable"
    :title="__('admin.references.participation_type.title')"
    :parent="[['label' => __('admin.administration')], ['label' => __('admin.references.title'), 'url' => route('admin.references')]]"
    :rows="$items"
    :columns="[
        ['key' => 'num', 'label' => __('admin.references.participation_type.col_num'), 'type' => 'text', 'value' => fn ($i) => $i->TP_NUM],
        ['key' => 'label', 'label' => __('admin.references.participation_type.col_label'), 'type' => 'text', 'value' => fn ($i) => $i->TP_LIBELLE],
        ['key' => 'event', 'label' => __('admin.references.participation_type.col_event_type'), 'type' => 'text', 'value' => fn ($i) => $i->te_label],
        ['key' => 'skill', 'label' => __('admin.references.participation_type.col_skill'), 'type' => 'text', 'value' => fn ($i) => $i->PS_ID ? $i->ps1_type.' '.$i->ps1_desc : ''],
        ['key' => 'skill2', 'label' => __('admin.references.participation_type.col_skill_alt'), 'type' => 'text', 'value' => fn ($i) => $i->PS_ID2 ? $i->ps2_type.' '.$i->ps2_desc : ''],
        ['key' => 'instructor', 'label' => __('admin.references.participation_type.col_instructor'), 'type' => 'badge', 'value' => fn ($i) => $i->INSTRUCTOR ? 'oui' : 'non',
            'badgeMap' => ['oui' => [__('list_search.yes'), 'ob-badge-pres'], 'non' => [__('list_search.no'), 'ob-badge-archive']]],
    ]"
    :fields="[
        ['name' => 'TE_CODE', 'label' => __('admin.references.participation_type.event_type_label'), 'type' => 'select', 'options' => $events, 'required' => true],
        ['name' => 'TP_NUM', 'label' => __('admin.references.participation_type.num_label'), 'type' => 'number', 'min' => 0, 'required' => true, 'default' => 1],
        ['name' => 'TP_LIBELLE', 'label' => __('admin.references.participation_type.label_label'), 'maxlength' => 40, 'required' => true],
        ['name' => 'INSTRUCTOR', 'label' => __('admin.references.participation_type.instructor_label'), 'type' => 'checkbox'],
        ['name' => 'PS_ID', 'label' => __('admin.references.participation_type.skill_label'), 'type' => 'select', 'options' => $skills],
        ['name' => 'PS_ID2', 'label' => __('admin.references.participation_type.skill_alt_label'), 'type' => 'select', 'options' => $skills],
    ]"
    :store-url="route('admin.references.participation-type.store')"
    :update-url="fn ($i) => route('admin.references.participation-type.update', $i->TP_ID)"
    :destroy-url="fn ($i) => route('admin.references.participation-type.destroy', $i->TP_ID)"
    :values="fn ($i) => ['TE_CODE' => $i->TE_CODE, 'TP_NUM' => $i->TP_NUM, 'TP_LIBELLE' => $i->TP_LIBELLE, 'INSTRUCTOR' => (int) $i->INSTRUCTOR, 'PS_ID' => $i->PS_ID, 'PS_ID2' => $i->PS_ID2]"
    :confirm="fn ($i) => __('admin.references.participation_type.delete_confirm', ['label' => $i->TP_LIBELLE])"
    :labels="['new' => __('admin.references.participation_type.new_title'), 'empty' => __('admin.references.participation_type.empty')]"/>

@endsection
