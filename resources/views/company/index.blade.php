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

@section('title', __('company.title') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('company.breadcrumb')],
]">
    @if(auth()->user()->hasPermission(29))
        <a href="{{ route('company.index', ['modal' => 'add']) }}" class="btn btn-sm btn-primary">
            <i class="fas fa-plus me-1" aria-hidden="true"></i> {{ __('company.new_client') }}
        </a>
    @endif
</x-ob-breadcrumb>

<x-ob-list-search :list="$searchList" :action="route('company.index')"
    :export-xls-url="route('company.export.xls')" :export-csv-url="route('company.export.csv')" :export-pdf-url="route('company.export.pdf')">
<x-ob-commandbar table-id="companyTable" :per-page="$perPage" :total="$items->total()" :total-label="__('company.client_label')">
    <x-ob-table
        :columns="$columns"
        :items="$items"
        storage-key="companyColsV3"
        :current-order="request('sort')"
        row-url-pattern="/clients/companies/{C_ID}"
        :row-actions="[
            ['url' => '/clients/companies/{C_ID}', 'icon' => 'fas fa-edit', 'title' => __('company.action_edit')],
        ]"
        :show-select="true"
        select-id-field="C_ID"
        table-id="companyTable"
    />
    <x-slot:actions>@include('components.partials.ob-list-bulk', ['list' => $searchList, 'tableId' => 'companyTable'])</x-slot:actions>
    <x-slot:pagination>{{ $items->links() }}</x-slot:pagination>
</x-ob-commandbar>
</x-ob-list-search>

@endsection
