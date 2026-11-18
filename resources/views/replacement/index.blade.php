@extends('layout.app')

@section('title', __('replacement.title') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('replacement.title')],
]">
    @if (auth()->user()->hasPermission(41))
        <a href="{{ route('replacement.index', ['modal' => 'add']) }}" class="btn btn-sm btn-primary">
            <i class="fas fa-plus me-1" aria-hidden="true"></i> {{ __('replacement.new') }}
        </a>
    @endif
</x-ob-breadcrumb>

<x-ob-list-search :list="$searchList" :action="route('replacement.index')"
    :export-xls-url="route('replacement.export.xls')" :export-csv-url="route('replacement.export.csv')" :export-pdf-url="route('replacement.export.pdf')">
<x-ob-commandbar table-id="remplacementTable" :per-page="$perPage" :total="$items->total()" :total-label="__('replacement.item_label')">
    <x-ob-table
        :columns="$columns"
        :items="$items"
        storage-key="remplacementColsV3"
        :current-order="request('sort')"
        :show-select="true"
        select-id-field="R_ID"
        table-id="remplacementTable"
        row-url-pattern="/planning/replacements/{R_ID}"
    />
    <x-slot:actions>@include('components.partials.ob-list-bulk', ['list' => $searchList, 'tableId' => 'remplacementTable'])</x-slot:actions>
    <x-slot:pagination>{{ $items->links() }}</x-slot:pagination>
</x-ob-commandbar>
</x-ob-list-search>

@endsection
