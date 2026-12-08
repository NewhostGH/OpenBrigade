@extends('layout.app')

@section('title', __('expense.title') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[['label' => __('expense.title')]]">
    @if ($reportUrl)
        <a href="{{ $reportUrl }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-table me-1" aria-hidden="true"></i> {{ __('expense.reports_link') }}</a>
    @endif
    @if ($canCreate)
        <a href="{{ route('expense.create') }}" class="btn btn-sm btn-primary"><i class="fas fa-plus me-1" aria-hidden="true"></i> {{ __('expense.new') }}</a>
    @endif
</x-ob-breadcrumb>

<x-ob-list-search :list="$searchList" :action="route('expense.index')"
    :export-xls-url="route('expense.export.xls')" :export-csv-url="route('expense.export.csv')" :export-pdf-url="route('expense.export.pdf')">
<x-ob-commandbar table-id="expenseTable" :per-page="$perPage" :total="$items->total()" :total-label="__('expense.item_label')">
    <x-ob-table
        :columns="$columns"
        :items="$items"
        storage-key="expenseColsV1"
        :current-order="request('sort')"
        :show-select="false"
        table-id="expenseTable"
        row-url-pattern="/expenses/{NF_ID}"
    />
    <x-slot:pagination>{{ $items->links() }}</x-slot:pagination>
</x-ob-commandbar>
</x-ob-list-search>

@endsection
