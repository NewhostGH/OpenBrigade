@extends('layout.app')

@section('title', 'Personnel | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('personnel.title')],
]">
    <button type="button" class="btn btn-sm btn-light" onclick="window.print()" title="{{ __('common.print') }}" aria-label="{{ __('common.print') }}">
        <i class="fas fa-print" aria-hidden="true"></i>
    </button>
    <a class="btn btn-sm btn-success" href="{{ route('personnel.create') }}" title="{{ __('personnel.add_title') }}">
        <i class="fas fa-user-plus" aria-hidden="true"></i>
        <span class="d-none d-sm-inline ms-1">{{ __('common.add') }}</span>
    </a>
</x-ob-breadcrumb>

<x-ob-list-search :list="$searchList" :action="route('personnel.index')" :keep="['position', 'category', 'perPage']"
    :export-xls-url="route('personnel.export.xls')" :export-csv-url="route('personnel.export.csv')">
{{-- ── Table + commandbar ──────────────────────────────────────────────────── --}}
<x-ob-commandbar table-id="personnelTable" :total="$items->total()" total-label="personne">

    <x-ob-table
        :columns="$columns"
        :items="$items"
        storage-key="personnelColsV3"
        :current-order="request('sort')"
        row-url-pattern="/personnel/{P_ID}"
        :row-actions="[
            ['url' => '/personnel/{P_ID}/edit', 'icon' => 'fas fa-edit', 'title' => __('personnel.row_edit_title')],
        ]"
        :show-select="true"
        select-id-field="P_ID"
        select-email-field="P_EMAIL"
        table-id="personnelTable"
    />

    {{-- Page toggles, then bulk action buttons --}}
    <x-slot:actions>
        <form method="GET" action="{{ route('personnel.index') }}" class="d-inline-flex gap-1">
            @include('components.partials.ob-list-search-hidden', ['except' => ['position', 'category', 'perPage']])
            <select name="position" class="form-select form-select-sm w-auto" onchange="this.form.submit()" aria-label="{{ __('personnel.filter_position') }}">
                @foreach (['all', 'actif', 'archive', 'bloqued'] as $p)
                    <option value="{{ $p }}" @selected($position === $p)>{{ __('personnel.pos_'.$p) }}</option>
                @endforeach
            </select>
            <select name="category" class="form-select form-select-sm w-auto" onchange="this.form.submit()" aria-label="{{ __('personnel.filter_category') }}">
                @foreach (['ALL' => 'all', 'INT' => 'int', 'BEN' => 'ben', 'EXT' => 'ext', 'PRES' => 'pres'] as $code => $label)
                    <option value="{{ $code }}" @selected($category === $code)>{{ __('personnel.cat_'.$label) }}</option>
                @endforeach
            </select>
            <select name="perPage" class="form-select form-select-sm w-auto" onchange="this.form.submit()" aria-label="{{ __('personnel.per_page_label') }}">
                @foreach ([12, 24, 48, 100, 500] as $ps)
                    <option value="{{ $ps }}" @selected($perPage === $ps)>{{ $ps }} {{ __('personnel.per_page_suffix') }}</option>
                @endforeach
            </select>
            <noscript><button type="submit" class="btn btn-sm btn-secondary">{{ __('list_search.search') }}</button></noscript>
        </form>
        <button type="button" class="btn btn-sm btn-light"
                onclick="personnelAction('mail')" title="{{ __('personnel.bulk_send_title') }}">
            <i class="fas fa-envelope me-1"></i> {{ __('personnel.bulk_send_label') }}
        </button>
        <div class="btn-group">
            <button type="button" class="btn btn-sm btn-light dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false"
                    title="{{ __('personnel.bulk_badge_title') }}" data-badges-btn>
                <i class="fas fa-id-badge me-1"></i> {{ __('personnel.bulk_badge_label') }}
            </button>
            <ul class="dropdown-menu">
                <li><button type="button" class="dropdown-item" onclick="personnelBadges('sheet')"><i class="fas fa-th-large me-2"></i>{{ __('personnel.badges_sheet') }}</button></li>
                <li><button type="button" class="dropdown-item" onclick="personnelBadges('cards')"><i class="fas fa-id-card me-2"></i>{{ __('personnel.badges_cards') }}</button></li>
            </ul>
        </div>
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
    }
});
</script>
@vite(['resources/js/ob-personnel-index.js', 'resources/js/ob-pdf-personnel.js'])
@endpush
