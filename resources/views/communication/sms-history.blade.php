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
