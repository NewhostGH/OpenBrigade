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

@section('title', __('admin.references.title') . ' | ' . config('app.name'))

@section('content')

@php
    $tiles = [
        ['group' => 'people', 'route' => 'admin.references.team', 'icon' => 'sitemap', 'label' => __('admin.references.tiles.team.label'), 'count' => $counts['equipe'], 'desc' => __('admin.references.tiles.team.desc')],
        ['group' => 'people', 'route' => 'admin.references.position', 'icon' => 'id-badge', 'label' => __('admin.references.tiles.position.label'), 'count' => $counts['poste'], 'desc' => __('admin.references.tiles.position.desc')],
        ['group' => 'people', 'route' => 'admin.references.competence-hierarchy', 'icon' => 'stream', 'label' => __('admin.references.tiles.competence_hierarchy.label'), 'count' => $counts['poste_hierarchie'], 'desc' => __('admin.references.tiles.competence_hierarchy.desc')],
        ['group' => 'people', 'route' => 'admin.references.grade-category', 'icon' => 'layer-group', 'label' => __('admin.references.tiles.grade_category.label'), 'count' => $counts['categorie_grade'], 'desc' => __('admin.references.tiles.grade_category.desc'), 'feature' => 'grades'],
        ['group' => 'people', 'route' => 'admin.references.grade', 'icon' => 'medal', 'label' => __('admin.references.tiles.grade.label'), 'count' => $counts['grade'], 'desc' => __('admin.references.tiles.grade.desc'), 'feature' => 'grades'],
        ['group' => 'people', 'route' => 'admin.references.contact-type', 'icon' => 'address-card', 'label' => __('admin.references.tiles.contact_type.label'), 'count' => $counts['contact_type'], 'desc' => __('admin.references.tiles.contact_type.desc')],
        ['group' => 'people', 'route' => 'admin.references.custom-field', 'icon' => 'list-alt', 'label' => __('admin.references.custom_field.title'), 'count' => $counts['custom_field'] ?? 0, 'desc' => __('admin.references.custom_field.tile_desc')],
        ['group' => 'activity', 'route' => 'admin.references.event-type', 'icon' => 'calendar-alt', 'label' => __('admin.references.tiles.event_type.label'), 'count' => $counts['type_evenement'], 'desc' => __('admin.references.tiles.event_type.desc')],
        ['group' => 'activity', 'route' => 'admin.references.participation-type', 'icon' => 'users', 'label' => __('admin.references.tiles.participation_type.label'), 'count' => $counts['type_participation'], 'desc' => __('admin.references.tiles.participation_type.desc')],
        ['group' => 'activity', 'route' => 'duty.types.index', 'icon' => 'cogs', 'label' => __('nav.items.duty_types'), 'count' => $counts['type_garde'], 'desc' => __('admin.references.duty_types_tile_desc'), 'permission' => 5],
        ['group' => 'logistics', 'route' => 'admin.references.vehicle-type', 'icon' => 'truck', 'label' => __('admin.references.tiles.vehicle_type.label'), 'count' => $counts['type_vehicule'], 'desc' => __('admin.references.tiles.vehicle_type.desc')],
        ['group' => 'logistics', 'route' => 'admin.references.vehicle-function', 'icon' => 'car', 'label' => __('admin.references.tiles.vehicle_function.label'), 'count' => $counts['type_fonction_vehicule'], 'desc' => __('admin.references.tiles.vehicle_function.desc')],
        ['group' => 'logistics', 'route' => 'admin.references.equipment-category', 'icon' => 'layer-group', 'label' => __('admin.references.tiles.equipment_category.label'), 'count' => $counts['categorie_materiel'], 'desc' => __('admin.references.tiles.equipment_category.desc')],
        ['group' => 'logistics', 'route' => 'admin.references.equipment-type', 'icon' => 'toolbox', 'label' => __('admin.references.tiles.equipment_type.label'), 'count' => $counts['type_materiel'], 'desc' => __('admin.references.tiles.equipment_type.desc')],
        ['group' => 'logistics', 'route' => 'admin.references.consumable-category', 'icon' => 'layer-group', 'label' => __('admin.references.tiles.consumable_category.label'), 'count' => $counts['categorie_consommable'], 'desc' => __('admin.references.tiles.consumable_category.desc')],
        ['group' => 'logistics', 'route' => 'admin.references.consumable-type', 'icon' => 'boxes', 'label' => __('admin.references.tiles.consumable_type.label'), 'count' => $counts['type_consommable'], 'desc' => __('admin.references.tiles.consumable_type.desc')],
        ['group' => 'admin', 'route' => 'admin.references.expense-type', 'icon' => 'receipt', 'label' => __('expense.types.title'), 'count' => $counts['note_de_frais_type_frais'] ?? 0, 'desc' => __('expense.types.tile_desc'), 'feature' => 'notes'],
        ['group' => 'admin', 'route' => 'admin.references.document-type', 'icon' => 'tags', 'label' => __('document.types_page_title'), 'count' => $counts['type_document'] ?? 0, 'desc' => __('document.types_tile_desc'), 'permission' => 47],
    ];
    $visible = collect($tiles)
        ->reject(fn ($t) => (isset($t['feature']) && ! app(\App\Services\FeatureService::class)->isEnabled($t['feature'])) || ! app(\App\Services\FeatureService::class)->routeEnabled($t['route']))
        ->reject(fn ($t) => isset($t['permission']) && ! auth()->user()->hasPermission($t['permission']))
        ->groupBy('group');
@endphp

<x-ob-breadcrumb :items="[
    ['label' => __('admin.administration')],
    ['label' => __('admin.references.title')],
]"/>

@include('admin.document-templates._tabs', ['active' => 'lists'])

<div class="mx-3 mt-3">
    @foreach(['people', 'activity', 'logistics', 'admin'] as $group)
        @continue(! isset($visible[$group]))
        <section class="ob-catalogue ob-catalogue-{{ $group }}" aria-labelledby="cat-{{ $group }}">
            <h2 class="ob-catalogue-title" id="cat-{{ $group }}">{{ __('admin.references.groups.'.$group) }}</h2>
            <div class="ob-catalogue-grid">
                @foreach($visible[$group] as $s)
                    <a href="{{ route($s['route']) }}" class="ob-catdrawer" title="{{ $s['desc'] }}">
                        <span class="ob-catdrawer-label">
                            <span class="ob-catdrawer-top">
                                <i class="fas fa-{{ $s['icon'] }}" aria-hidden="true"></i>
                                <span class="ob-catdrawer-count">{{ $s['count'] }}</span>
                            </span>
                            <span class="ob-catdrawer-name">{{ $s['label'] }}</span>
                        </span>
                        <span class="ob-catdrawer-pull" aria-hidden="true"></span>
                    </a>
                @endforeach
            </div>
        </section>
    @endforeach
</div>

@endsection
