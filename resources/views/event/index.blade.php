@extends('layout.app')

@section('title', __('event.title') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
        ['label' => __('event.title')],
    ]">
    @if(auth()->user()->hasPermission(15))
        <a href="{{ route('event.create') }}" class="btn btn-sm btn-primary">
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
        row-url-pattern="/events/{E_CODE}" :row-actions="[
            ['url' => '/events/{E_CODE}', 'icon' => 'fas fa-eye', 'title' => __('event.row_action_view')],
        ]" :show-select="true" select-id-field="E_CODE" table-id="evenementTable" />
    <x-slot:actions>@include('components.partials.ob-list-bulk', ['list' => $searchList, 'tableId' => 'evenementTable'])</x-slot:actions>
    <x-slot:pagination>{{ $items->links() }}</x-slot:pagination>
</x-ob-commandbar>
</x-ob-list-search>

@endsection
