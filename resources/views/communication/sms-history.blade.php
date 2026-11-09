@extends('layout.app')

@section('title', __('communication.sms_title') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('communication.sms_breadcrumb')],
]" />

<x-ob-list-search :list="$searchList" :action="route('communication.sms-history')" :keep="['perPage', 'section', 'from', 'to']">
<x-ob-commandbar table-id="smsHistoryTable" :per-page="$perPage" :total="$items->total()"
    total-label="{{ __('communication.sms_total_label') }}" :show-sel-count="false">
    <x-ob-table :columns="$columns" :items="$items" storage-key="smsHistoryColsV3" :current-order="request('sort')"
        :show-select="false" table-id="smsHistoryTable"
        empty-text="{{ __('communication.sms_empty') }}" />
    <x-slot:pagination>{{ $items->links() }}</x-slot:pagination>
</x-ob-commandbar>
</x-ob-list-search>

@endsection
