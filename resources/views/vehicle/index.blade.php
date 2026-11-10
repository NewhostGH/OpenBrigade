@extends('layout.app')

@section('title', __('vehicle.index_title', ['app' => config('app.name')]))

@section('content')

    <x-ob-breadcrumb :items="[
            ['label' => __('vehicle.title')],
        ]">
        @if(auth()->user()->hasPermission(17))
            <a href="{{ route('vehicle.create') }}" class="btn btn-sm btn-primary">
                <i class="fas fa-plus me-1" aria-hidden="true"></i> {{ __('vehicle.new_vehicle') }}
            </a>
        @endif
    </x-ob-breadcrumb>

    {{-- Key board: the searched vehicles hung by state; the sheet below is the same list. --}}
    @if ($items->total() > 0)
        <x-ob-keyboard class="mx-3 mt-3" :label="__('vehicle.key_board')" :rails="$keyRails" />
    @endif

    <x-ob-list-search :list="$searchList" :action="route('vehicle.index')"
        :export-xls-url="route('vehicle.export.xls')" :export-csv-url="route('vehicle.export.csv')" :export-pdf-url="route('vehicle.export.pdf')">
        <x-ob-commandbar table-id="vehiculeTable" :per-page="$perPage" :total="$items->total()" :total-label="__('vehicle.item_label')">
            <x-ob-table :columns="$columns" :items="$items" storage-key="vehiculeColsV3" :current-order="request('sort')"
                row-url-pattern="/vehicles/{V_ID}" :row-actions="[
                        ['url' => '/vehicles/{V_ID}', 'icon' => 'fas fa-eye', 'title' => __('vehicle.row_action_view')],
                    ]" :show-select="true" select-id-field="V_ID" table-id="vehiculeTable" />
            <x-slot:actions>@include('components.partials.ob-list-bulk', ['list' => $searchList, 'tableId' => 'vehiculeTable'])</x-slot:actions>
            <x-slot:pagination>{{ $items->links() }}</x-slot:pagination>
        </x-ob-commandbar>
    </x-ob-list-search>

@endsection
