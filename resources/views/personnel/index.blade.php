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

@section('title', __('layout.titles.personnel') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('personnel.title')],
]">
    <a class="btn btn-sm btn-primary" href="{{ route('personnel.index', ['modal' => 'add']) }}">
        <i class="fas fa-user-plus" aria-hidden="true"></i>
        <span class="ms-1">{{ __('personnel.new') }}</span>
    </a>
</x-ob-breadcrumb>

<x-ob-list-search :list="$searchList" :action="route('personnel.index')"
    :export-xls-url="route('personnel.export.xls')" :export-csv-url="route('personnel.export.csv')" :export-pdf-url="route('personnel.export.pdf')">
{{-- ── Table + commandbar ──────────────────────────────────────────────────── --}}
<x-ob-commandbar table-id="personnelTable" :per-page="$perPage" :total="$items->total()" total-label="personne">

    <x-ob-table
        :columns="$columns"
        :items="$items"
        storage-key="personnelColsV3"
        :current-order="request('sort')"
        row-url-pattern="/personnel/{P_ID}"
        :show-select="true"
        select-id-field="P_ID"
        select-email-field="P_EMAIL"
        table-id="personnelTable"
    />

    {{-- Page toggles, then bulk action buttons --}}
    <x-slot:actions>
        @include('components.partials.ob-list-bulk', ['list' => $searchList, 'tableId' => 'personnelTable'])
        <button type="button" class="btn btn-sm btn-light"
                onclick="personnelAction('mail')" title="{{ __('personnel.bulk_send_title') }}">
            <i class="fas fa-envelope me-1"></i> {{ __('personnel.bulk_send_label') }}
        </button>
        <button type="button" class="btn btn-sm btn-light" onclick="personnelBadges('sheet')" data-badges-btn>
            <i class="fas fa-th-large me-1" aria-hidden="true"></i> {{ __('personnel.bulk_badge_label') }} : {{ __('personnel.badges_sheet') }}
        </button>
        <button type="button" class="btn btn-sm btn-light" onclick="personnelBadges('cards')">
            <i class="fas fa-id-card me-1" aria-hidden="true"></i> {{ __('personnel.bulk_badge_label') }} : {{ __('personnel.badges_cards') }}
        </button>
        <button type="button" class="btn btn-sm btn-light"
                onclick="personnelMailto()" title="{{ __('personnel.bulk_mailto_title') }}">
            <i class="fas fa-at me-1"></i> {{ __('personnel.bulk_mailto_label') }}
        </button>
        <button type="button" class="btn btn-sm btn-light"
                onclick="personnelAction('emails')" title="{{ __('personnel.bulk_emails_title') }}">
            <i class="fas fa-envelope-open-text me-1"></i> {{ __('personnel.bulk_emails_label') }}
        </button>
        <button type="button" class="btn btn-sm btn-light"
                onclick="personnelAction('contacts')" title="{{ __('personnel.bulk_contacts_title') }}">
            <i class="fas fa-address-book me-1"></i> {{ __('personnel.bulk_contacts_label') }}
        </button>
    </x-slot:actions>

    {{-- Pagination --}}
    <x-slot:pagination>
        {{ $items->links() }}
    </x-slot:pagination>

    {{-- Hidden fields used by bulk form submission --}}
    <x-slot:hidden>
        <input type="hidden" name="SelectionMail" id="SelectionMail">
    </x-slot:hidden>

</x-ob-commandbar>
</x-ob-list-search>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('personnelTable_form');
    if (form) {
        form.dataset.exportEmailsUrl   = @json(route('personnel.export.emails'));
        form.dataset.composeUrl        = @json(route('communication.compose'));
        form.dataset.exportContactsUrl = @json(route('personnel.export.contacts'));
        form.dataset.badgesUrl         = @json(route('personnel.badges'));
        form.dataset.selectOne         = @json(__('personnel.select_one'));
        form.dataset.selectOneEmail    = @json(__('personnel.select_one_email'));
    }
});
</script>
@vite(['resources/js/ob-personnel-index.js'])
@endpush
