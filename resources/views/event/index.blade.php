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

@section('title', __('event.title') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
        ['label' => __('event.title')],
    ]">
    @if(auth()->user()->hasPermission(15))
        <a href="{{ route('event.index', ['modal' => 'add']) }}" class="btn btn-sm btn-primary">
            <i class="fas fa-plus me-1" aria-hidden="true"></i> {{ __('event.btn_new') }}
        </a>
    @endif
</x-ob-breadcrumb>

<x-ob-list-search :list="$searchList" :action="route('event.index')"
    :export-xls-url="auth()->user()->hasPermission(41) ? route('event.export.xls') : null"
    :export-csv-url="auth()->user()->hasPermission(41) ? route('event.export.csv') : null"
    :export-pdf-url="auth()->user()->hasPermission(41) ? route('event.export.pdf') : null">
<x-ob-commandbar table-id="evenementTable" :per-page="$perPage" :total="$items->total()" :total-label="__('event.item_label')">
    <x-ob-table :columns="$columns" :items="$items" storage-key="evenementColsV3" :current-order="request('sort')"
        row-url-pattern="/operations/events/{E_CODE}" :show-select="true" select-id-field="E_CODE" table-id="evenementTable" />
    <x-slot:actions>@include('components.partials.ob-list-bulk', ['list' => $searchList, 'tableId' => 'evenementTable'])</x-slot:actions>
    <x-slot:pagination>{{ $items->links() }}</x-slot:pagination>
</x-ob-commandbar>
</x-ob-list-search>

@endsection
