@extends('layout.app')

@section('title', __('equipment.title') . ' | ' . config('app.name'))

@section('content')

    <x-ob-breadcrumb :items="[
            ['label' => __('equipment.breadcrumb')],
        ]">
        @feature('materiel')
        @if(auth()->user()->hasPermission(70))
            <a href="{{ route('equipment.index', ['modal' => 'add']) }}" class="btn btn-sm btn-primary">
                <i class="fas fa-plus me-1" aria-hidden="true"></i> {{ __('equipment.new_equipment') }}
            </a>
        @endif
        @endfeature
    </x-ob-breadcrumb>

    <x-ob-list-search :list="$searchList" :action="route('equipment.index')"
        :export-xls-url="route('equipment.export.xls')" :export-csv-url="route('equipment.export.csv')" :export-pdf-url="route('equipment.export.pdf')">
        <x-ob-commandbar table-id="materielTable" :per-page="$perPage" :total="$items->total()" :total-label="__('equipment.item_label')">
            <x-ob-table :columns="$columns" :items="$items" storage-key="materielColsV3" :current-order="request('sort')"
                :show-select="true" select-id-field="MA_ID" table-id="materielTable" row-url-pattern="/logistics/equipment/{MA_ID}" />
            <x-slot:actions>@include('components.partials.ob-list-bulk', ['list' => $searchList, 'tableId' => 'materielTable'])</x-slot:actions>
            <x-slot:pagination>{{ $items->links() }}</x-slot:pagination>
        </x-ob-commandbar>
    </x-ob-list-search>

@endsection
