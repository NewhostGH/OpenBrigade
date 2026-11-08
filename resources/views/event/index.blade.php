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

<x-ob-list-search :list="$searchList" :action="route('event.index')" :keep="['period', 'perPage']"
    :export-xls-url="auth()->user()->hasPermission(41) ? route('event.export.xls') : null"
    :export-csv-url="auth()->user()->hasPermission(41) ? route('event.export.csv') : null">
<x-ob-commandbar table-id="evenementTable" :total="$items->total()" :total-label="__('event.item_label')" :show-sel-count="false">
    <x-ob-table :columns="$columns" :items="$items" storage-key="evenementColsV3" :current-order="request('sort')"
        row-url-pattern="/events/{E_CODE}" :row-actions="[
            ['url' => '/events/{E_CODE}', 'icon' => 'fas fa-eye', 'title' => __('event.row_action_view')],
        ]" :show-select="false" table-id="evenementTable" />
    <x-slot:actions>
        <form method="GET" action="{{ route('event.index') }}" class="d-inline-flex gap-1">
            @include('components.partials.ob-list-search-hidden', ['except' => ['period', 'perPage']])
            <select name="period" class="form-select form-select-sm w-auto" onchange="this.form.submit()" aria-label="{{ __('event.filter_period') }}">
                @foreach (['upcoming', 'past', 'all'] as $p)
                    <option value="{{ $p }}" @selected($period === $p)>{{ __('event.filter_'.$p) }}</option>
                @endforeach
            </select>
            <select name="perPage" class="form-select form-select-sm w-auto" onchange="this.form.submit()" aria-label="{{ __('event.per_page_label') }}">
                @foreach ([25, 50, 100, 200] as $ps)
                    <option value="{{ $ps }}" @selected($perPage === $ps)>{{ $ps }} {{ __('event.per_page_suffix') }}</option>
                @endforeach
            </select>
            <noscript><button type="submit" class="btn btn-sm btn-secondary">{{ __('list_search.search') }}</button></noscript>
        </form>
    </x-slot:actions>
    <x-slot:pagination>{{ $items->links() }}</x-slot:pagination>
</x-ob-commandbar>
</x-ob-list-search>

@endsection
