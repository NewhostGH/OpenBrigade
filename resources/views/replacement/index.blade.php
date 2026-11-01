@extends('layout.app')

@section('title', 'Remplacements | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => 'Remplacements de garde'],
]"/>

{{-- Tab navigation --}}
<div class="mx-3 mt-3 d-flex gap-2">
    <a href="{{ route('replacement.index', ['tab' => 'mine']) }}"
       class="btn btn-sm {{ $tab === 'mine' ? 'btn-primary' : 'btn-outline-secondary' }}">
        <i class="fas fa-user me-1"></i> {{ __('replacement.tab_mine') }}
    </a>
    <a href="{{ route('replacement.index', ['tab' => 'section']) }}"
       class="btn btn-sm {{ $tab === 'section' ? 'btn-primary' : 'btn-outline-secondary' }}">
        <i class="fas fa-users me-1"></i> {{ __('replacement.tab_section') }}
    </a>
</div>

<x-ob-toolbar
    :title="__('replacement.title')"
    :total="$items->total()"
    :columns="$columns"
    table-id="remplacementTable"
    :export-xls-url="route('replacement.export.xls', request()->query())"
    :export-csv-url="route('replacement.export.csv', request()->query())">

    @if (auth()->user()->hasPermission(41))
        <a href="{{ route('replacement.create') }}" class="btn btn-sm btn-primary">
            <i class="fas fa-plus me-1"></i> {{ __('replacement.new') }}
        </a>
    @endif
</x-ob-toolbar>

<x-ob-commandbar table-id="remplacementTable" :total="$items->total()" total-label="remplacement">
    <x-ob-table
        :columns="$columns"
        :items="$items"
        storage-key="remplacementColsV2"
        :show-select="false"
        table-id="remplacementTable"
        row-url-pattern="/replacements/{R_ID}"
    />
    <x-slot:pagination>{{ $items->links() }}</x-slot:pagination>
</x-ob-commandbar>

@endsection
