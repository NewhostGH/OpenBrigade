@extends('layout.app')

@section('title', __('consumable.title') . ' | ' . config('app.name'))

@section('content')

    <x-ob-breadcrumb :items="[
            ['label' => __('consumable.breadcrumb')],
        ]">
        @if(auth()->user()->hasPermission(71))
            <a href="{{ route('consumable.create') }}" class="btn btn-sm btn-primary">
                <i class="fas fa-plus me-1" aria-hidden="true"></i> {{ __('consumable.new_consumable') }}
            </a>
        @endif
    </x-ob-breadcrumb>

    <x-ob-list-search :list="$searchList" :action="route('consumable.index')" :keep="['alert']"
        :export-xls-url="route('consumable.export.xls')" :export-csv-url="route('consumable.export.csv')">
        <x-ob-commandbar table-id="consommableTable" :total="$items->total()" :total-label="__('consumable.item_label')" :show-sel-count="false">
            <x-ob-table :columns="$columns" :items="$items" storage-key="consommableColsV3" :current-order="request('sort')"
                :show-select="false" table-id="consommableTable" row-url-pattern="/consumables/{C_ID}" />
            <x-slot:actions>
                <a href="{{ request()->fullUrlWithQuery(['alert' => $alert ? null : 1, 'page' => null]) }}"
                    class="btn btn-sm {{ $alert ? 'btn-primary' : 'btn-outline-secondary' }}" aria-pressed="{{ $alert ? 'true' : 'false' }}" role="button">
                    <i class="fas fa-triangle-exclamation me-1" aria-hidden="true"></i>{{ __('consumable.alerts_only') }}
                </a>
            </x-slot:actions>
            <x-slot:pagination>{{ $items->links() }}</x-slot:pagination>
        </x-ob-commandbar>
    </x-ob-list-search>

@endsection
