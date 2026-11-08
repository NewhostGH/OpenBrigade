@extends('layout.app')

@section('title', __('replacement.title') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('replacement.title')],
]">
    @if (auth()->user()->hasPermission(41))
        <a href="{{ route('replacement.create') }}" class="btn btn-sm btn-primary">
            <i class="fas fa-plus me-1" aria-hidden="true"></i> {{ __('replacement.new') }}
        </a>
    @endif
</x-ob-breadcrumb>

{{-- Tab navigation --}}
<div class="mx-3 mt-3 d-flex gap-2">
    <a href="{{ request()->fullUrlWithQuery(['tab' => 'mine', 'page' => null]) }}"
       class="btn btn-sm {{ $tab === 'mine' ? 'btn-primary' : 'btn-outline-secondary' }}">
        <i class="fas fa-user me-1" aria-hidden="true"></i> {{ __('replacement.tab_mine') }}
    </a>
    <a href="{{ request()->fullUrlWithQuery(['tab' => 'section', 'page' => null]) }}"
       class="btn btn-sm {{ $tab === 'section' ? 'btn-primary' : 'btn-outline-secondary' }}">
        <i class="fas fa-users me-1" aria-hidden="true"></i> {{ __('replacement.tab_section') }}
    </a>
</div>

<x-ob-list-search :list="$searchList" :action="route('replacement.index')" :keep="['tab']"
    :export-xls-url="route('replacement.export.xls')" :export-csv-url="route('replacement.export.csv')">
<x-ob-commandbar table-id="remplacementTable" :total="$items->total()" :total-label="__('replacement.item_label')" :show-sel-count="false">
    <x-ob-table
        :columns="$columns"
        :items="$items"
        storage-key="remplacementColsV3"
        :current-order="request('sort')"
        :show-select="false"
        table-id="remplacementTable"
        row-url-pattern="/replacements/{R_ID}"
    />
    <x-slot:pagination>{{ $items->links() }}</x-slot:pagination>
</x-ob-commandbar>
</x-ob-list-search>

@endsection
