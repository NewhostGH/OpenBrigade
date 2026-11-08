@extends('layout.app')

@section('title', __('unavailability.title') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('unavailability.breadcrumb')],
]">
    <a href="{{ route('unavailability.create') }}" class="btn btn-sm btn-primary">
        <i class="fas fa-plus me-1" aria-hidden="true"></i> {{ __('unavailability.declare_absence') }}
    </a>
</x-ob-breadcrumb>

{{-- Tab navigation --}}
<div class="mx-3 mt-3 d-flex gap-2 flex-wrap">
    <a href="{{ request()->fullUrlWithQuery(['tab' => 'section', 'status' => $status, 'page' => null]) }}"
       class="btn btn-sm {{ $tab === 'section' ? 'btn-primary' : 'btn-outline-secondary' }}">
        <i class="fas fa-users me-1" aria-hidden="true"></i> {{ __('unavailability.tab_section') }}
    </a>
    <a href="{{ request()->fullUrlWithQuery(['tab' => 'mine', 'status' => $status, 'page' => null]) }}"
       class="btn btn-sm {{ $tab === 'mine' ? 'btn-primary' : 'btn-outline-secondary' }}">
        <i class="fas fa-user me-1" aria-hidden="true"></i> {{ __('unavailability.tab_mine') }}
    </a>
    <span class="ms-2 d-flex gap-1">
        <a href="{{ request()->fullUrlWithQuery(['tab' => $tab, 'status' => 'pending', 'page' => null]) }}"
           class="btn btn-sm {{ $status === 'pending' ? 'btn-warning' : 'btn-outline-secondary' }}">{{ __('unavailability.status_pending') }}</a>
        <a href="{{ request()->fullUrlWithQuery(['tab' => $tab, 'status' => 'accepted', 'page' => null]) }}"
           class="btn btn-sm {{ $status === 'accepted' ? 'btn-success' : 'btn-outline-secondary' }}">{{ __('unavailability.status_accepted') }}</a>
        <a href="{{ request()->fullUrlWithQuery(['tab' => $tab, 'status' => 'all', 'page' => null]) }}"
           class="btn btn-sm {{ $status === 'all' ? 'btn-secondary' : 'btn-outline-secondary' }}">{{ __('unavailability.status_all') }}</a>
    </span>
</div>

<x-ob-list-search :list="$searchList" :action="route('unavailability.index')" :keep="['tab', 'status']"
    :export-xls-url="route('unavailability.export.xls')" :export-csv-url="route('unavailability.export.csv')">
<x-ob-commandbar table-id="indispoTable" :total="$items->total()" :total-label="__('unavailability.item_label')" :show-sel-count="false">
    <x-ob-table
        :columns="$columns"
        :items="$items"
        storage-key="indispoColsV3"
        :current-order="request('sort')"
        :show-select="false"
        table-id="indispoTable"
    />
    <x-slot:pagination>{{ $items->links() }}</x-slot:pagination>
</x-ob-commandbar>
</x-ob-list-search>

@endsection
