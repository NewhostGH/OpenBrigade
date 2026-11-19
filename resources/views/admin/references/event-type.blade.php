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

@section('title', __('admin.references.event_type.title') . ' | ' . config('app.name'))

@section('content')

@php
    $flags = [
        'FICHE_PRESENCE' => 'admin.references.event_type.col_presence',
        'ORDRE_MISSION' => 'admin.references.event_type.col_mission',
        'CONVOCATIONS' => 'admin.references.event_type.col_convocations',
        'CONVENTION' => 'admin.references.event_type.col_convention',
        'TE_DPS' => 'dps.type_flag',
        'TE_MAP' => 'sitac.title',
    ];
    $yesNo = ['oui' => [__('list_search.yes'), 'ob-badge-pres'], 'non' => [__('list_search.no'), 'ob-badge-archive']];
    $flagColumns = [];
    foreach ($flags as $field => $label) {
        $flagColumns[] = ['key' => $field, 'label' => __($label), 'type' => 'badge', 'value' => fn ($i) => $i->{$field} ? 'oui' : 'non', 'badgeMap' => $yesNo];
    }
    $fields = [
        ['name' => 'TE_CODE', 'label' => __('admin.references.col_code'), 'maxlength' => 5, 'required' => true, 'create_only' => true, 'placeholder' => __('admin.references.event_type.ph_code')],
        ['name' => 'TE_LIBELLE', 'label' => __('admin.references.col_label'), 'maxlength' => 40, 'required' => true],
        ['name' => 'CEV_CODE', 'label' => __('admin.references.col_category'), 'type' => 'select', 'required' => true,
            'options' => ['' => __('admin.references.choose')] + $categories->pluck('CEV_DESCRIPTION', 'CEV_CODE')->all()],
    ];
    foreach ($flags as $field => $label) {
        $fields[] = ['name' => $field, 'label' => __($label), 'type' => 'checkbox'];
    }
@endphp

<x-ob-ref-crud id="evtTable"
    :title="__('admin.references.event_type.title')"
    :parent="[['label' => __('admin.administration')], ['label' => __('admin.references.title'), 'url' => route('admin.references')]]"
    :rows="$items"
    :columns="[
        ['key' => 'code', 'label' => __('admin.references.col_code'), 'type' => 'text', 'value' => fn ($i) => $i->TE_CODE],
        ['key' => 'label', 'label' => __('admin.references.col_label'), 'type' => 'text', 'value' => fn ($i) => $i->TE_LIBELLE],
        ['key' => 'category', 'label' => __('admin.references.col_category'), 'type' => 'text', 'value' => fn ($i) => $i->CEV_DESCRIPTION],
        ...$flagColumns,
        ['key' => 'stats', 'label' => __('admin.references.event_type.col_stats'), 'type' => 'html',
            'value' => fn ($i) => '<a href=\''.e(route('admin.references.event-type.statistics', $i->TE_CODE)).'\' class=\'btn btn-sm btn-outline-secondary py-0 px-1\' title=\''.e(__('admin.references.event_type.col_stats')).'\'><i class=\'fas fa-chart-bar me-1\' aria-hidden=\'true\'></i>'.(int) $i->stats_count.'</a>',
            'exportValue' => fn ($i) => $i->stats_count],
    ]"
    :fields="$fields"
    :store-url="route('admin.references.event-type.store')"
    :update-url="fn ($i) => route('admin.references.event-type.update', $i->TE_CODE)"
    :destroy-url="fn ($i) => route('admin.references.event-type.destroy', $i->TE_CODE)"
    :values="fn ($i) => ['TE_LIBELLE' => $i->TE_LIBELLE, 'CEV_CODE' => $i->CEV_CODE] + collect($flags)->mapWithKeys(fn ($l, $f) => [$f => (int) $i->{$f}])->all()"
    :confirm="fn ($i) => __('admin.references.event_type.delete_confirm', ['label' => $i->TE_LIBELLE])"
    :labels="['new' => __('admin.references.event_type.new_title'), 'empty' => __('admin.references.event_type.empty')]"/>

@endsection
