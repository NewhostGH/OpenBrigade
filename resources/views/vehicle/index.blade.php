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

@section('title', __('vehicle.index_title', ['app' => config('app.name')]))

@section('content')

    <x-ob-breadcrumb :items="[
            ['label' => __('vehicle.title')],
        ]">
        @if(auth()->user()->hasPermission(17))
            <a href="{{ route('vehicle.index', ['modal' => 'add']) }}" class="btn btn-sm btn-primary">
                <i class="fas fa-plus me-1" aria-hidden="true"></i> {{ __('vehicle.new_vehicle') }}
            </a>
        @endif
    </x-ob-breadcrumb>

    {{-- Key board: is the key on its hook? Out = on a running activity or taken here (drag, or the key's button). --}}
    @if ($items->total() > 0)
        <x-ob-keyboard class="mx-3 mt-3" :label="__('vehicle.key_board')" :rails="$keyRails"
            :move-url="str_replace('__id__', '{id}', route('vehicle.key', '__id__'))"
            :failed="__('vehicle.key_failed')" :show-rail="__('vehicle.key_rail_show')" :hide-rail="__('vehicle.key_rail_hide')" />
    @endif

    <x-ob-list-search :list="$searchList" :action="route('vehicle.index')"
        :export-xls-url="route('vehicle.export.xls')" :export-csv-url="route('vehicle.export.csv')" :export-pdf-url="route('vehicle.export.pdf')">
        <x-ob-commandbar table-id="vehiculeTable" :per-page="$perPage" :total="$items->total()" :total-label="__('vehicle.item_label')">
            <x-ob-table :columns="$columns" :items="$items" storage-key="vehiculeColsV3" :current-order="request('sort')"
                row-url-pattern="/logistics/vehicles/{V_ID}" :show-select="true" select-id-field="V_ID" table-id="vehiculeTable" />
            <x-slot:actions>@include('components.partials.ob-list-bulk', ['list' => $searchList, 'tableId' => 'vehiculeTable'])</x-slot:actions>
            <x-slot:pagination>{{ $items->links() }}</x-slot:pagination>
        </x-ob-commandbar>
    </x-ob-list-search>

@endsection
