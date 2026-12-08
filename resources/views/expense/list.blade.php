{{--
    OpenBrigade
    Copyright (C) 2026 Maximilian NEU

    This program is free software; you can redistribute it and/or modify
    it under the terms of the GNU General Public License as published by
    the Free Software Foundation; either version 2 of the License, or
    (at your option) any later version.

    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
    GNU General Public License for more details.

    You should have received a copy of the GNU General Public License
    along with this program; if not, see <https://www.gnu.org/licenses/>.
--}}
@extends('layout.app')

@section('title', __('expense.title') . ' | ' . config('app.name'))

@section('content')

@if ($report)
    <x-ob-breadcrumb :items="[['label' => __('statistics.title'), 'url' => route('statistics.dashboard')], ['label' => __('statistics.financial_breadcrumb'), 'url' => route('statistics.financial-report')], ['label' => __('statistics.tab_expenses')]]"/>
    @include('statistics._financial-tabs', ['active' => 'expenses'])
@else
<x-ob-breadcrumb :items="[['label' => __('expense.title')]]">
    @if ($reportUrl)
        <a href="{{ $reportUrl }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-table me-1" aria-hidden="true"></i> {{ __('expense.reports_link') }}</a>
    @endif
    @if ($canCreate)
        <a href="{{ route('expense.index', ['modal' => 'add']) }}" class="btn btn-sm btn-primary"><i class="fas fa-plus me-1" aria-hidden="true"></i> {{ __('expense.new') }}</a>
    @endif
</x-ob-breadcrumb>
@endif

<x-ob-list-search :list="$searchList" :action="$report ? route('statistics.financial-report', ['tab' => 'expenses']) : route('expense.index')"
    :export-xls-url="route('expense.export.xls')" :export-csv-url="route('expense.export.csv')" :export-pdf-url="route('expense.export.pdf')">
<x-ob-commandbar table-id="expenseTable" :per-page="$perPage" :total="$items->total()" :total-label="__('expense.item_label')">
    <x-ob-table
        :columns="$columns"
        :items="$items"
        storage-key="expenseColsV1"
        :current-order="request('sort')"
        :show-select="false"
        table-id="expenseTable"
        row-url-pattern="/personnel/expenses/{NF_ID}"
    />
    <x-slot:pagination>{{ $items->links() }}</x-slot:pagination>
</x-ob-commandbar>
</x-ob-list-search>

@endsection
