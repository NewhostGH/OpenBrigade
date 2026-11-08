@extends('layout.app')

@section('title', 'Qualifications | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => 'Personnel', 'url' => route('personnel.index')],
    ['label' => 'Qualifications'],
]"/>

@include('personnel._qualifications-tabs', ['active' => 'list'])

{{-- Filter tabs --}}
<div class="mx-3 mt-3 d-flex gap-2">
    <a href="{{ request()->fullUrlWithQuery(['filter' => 'all', 'page' => null]) }}"
       class="btn btn-sm {{ $filter === 'all' ? 'btn-primary' : 'btn-outline-secondary' }}">{{ __('personnel.qual_filter_all') }}</a>
    <a href="{{ request()->fullUrlWithQuery(['filter' => 'expiring', 'page' => null]) }}"
       class="btn btn-sm {{ $filter === 'expiring' ? 'btn-warning' : 'btn-outline-secondary' }}">
        <i class="fas fa-clock me-1"></i> {{ __('personnel.qual_filter_expiring') }}
    </a>
    <a href="{{ request()->fullUrlWithQuery(['filter' => 'expired', 'page' => null]) }}"
       class="btn btn-sm {{ $filter === 'expired' ? 'btn-danger' : 'btn-outline-secondary' }}">
        <i class="fas fa-exclamation-circle me-1"></i> {{ __('personnel.qual_filter_expired') }}
    </a>
</div>

<x-ob-list-search :list="$searchList" :action="route('personnel.qualifications')" :keep="['filter']"
    :export-xls-url="route('personnel.qualifications.export.xls')" :export-csv-url="route('personnel.qualifications.export.csv')">
<x-ob-commandbar table-id="qualificationsTable" :total="$items->total()" total-label="qualification" :show-sel-count="false">
    <x-ob-table
        :columns="$columns"
        :items="$items"
        storage-key="qualificationsColsV3"
        :current-order="request('sort')"
        :show-select="false"
        table-id="qualificationsTable"
    />
    <x-slot:pagination>{{ $items->links() }}</x-slot:pagination>
</x-ob-commandbar>
</x-ob-list-search>

@endsection
