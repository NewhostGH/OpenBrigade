@extends('layout.app')

@section('title', 'Qualifications | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => 'Personnel', 'url' => route('personnel.index')],
    ['label' => 'Qualifications'],
]"/>

@include('personnel._qualifications-tabs', ['active' => 'list'])

<div class="ob-binder">
<x-ob-list-search :list="$searchList" :action="route('personnel.qualifications')"
    :export-xls-url="route('personnel.qualifications.export.xls')" :export-csv-url="route('personnel.qualifications.export.csv')" :export-pdf-url="route('personnel.qualifications.export.pdf')">
<x-ob-commandbar table-id="qualificationsTable" :per-page="$perPage" :total="$items->total()" total-label="qualification">
    <x-ob-table
        :columns="$columns"
        :items="$items"
        storage-key="qualificationsColsV3"
        :current-order="request('sort')"
        :show-select="true"
        select-id-field="QKEY"
        table-id="qualificationsTable"
    />
    <x-slot:actions>@include('components.partials.ob-list-bulk', ['list' => $searchList, 'tableId' => 'qualificationsTable'])</x-slot:actions>
    <x-slot:pagination>{{ $items->links() }}</x-slot:pagination>
</x-ob-commandbar>
</x-ob-list-search>
</div>

@endsection
