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

@section('title', __('unavailability.title') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('unavailability.breadcrumb')],
]">
    <a href="{{ route('unavailability.index', ['modal' => 'add']) }}" class="btn btn-sm btn-primary">
        <i class="fas fa-plus me-1" aria-hidden="true"></i> {{ __('unavailability.declare_absence') }}
    </a>
</x-ob-breadcrumb>

<x-ob-list-search :list="$searchList" :action="route('unavailability.index')"
    :export-xls-url="route('unavailability.export.xls')" :export-csv-url="route('unavailability.export.csv')" :export-pdf-url="route('unavailability.export.pdf')">
<x-ob-commandbar table-id="indispoTable" :per-page="$perPage" :total="$items->total()" :total-label="__('unavailability.item_label')">
    <x-ob-table
        :columns="$columns"
        :items="$items"
        storage-key="indispoColsV3"
        :current-order="request('sort')"
        :show-select="true"
        select-id-field="I_CODE"
        table-id="indispoTable"
    />
    <x-slot:actions>@include('components.partials.ob-list-bulk', ['list' => $searchList, 'tableId' => 'indispoTable'])</x-slot:actions>
    <x-slot:pagination>{{ $items->links() }}</x-slot:pagination>
</x-ob-commandbar>
</x-ob-list-search>

@endsection
