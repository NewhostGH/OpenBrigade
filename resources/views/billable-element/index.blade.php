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

@section('title', __('billable_element.title') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('billable_element.breadcrumb_parent'), 'url' => route('company.index')],
    ['label' => __('billable_element.title')],
]">
    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#beCreateModal">
        <i class="fas fa-plus me-1" aria-hidden="true"></i> {{ __('billable_element.btn_new') }}
    </button>
</x-ob-breadcrumb>

@if ($errors->any())
    <div class="mx-3 mt-3"><x-ob-form-errors/></div>
@endif

<x-ob-list-search :list="$searchList" :action="route('billable-element.index')">
    <x-ob-commandbar table-id="beTable" :total="$items->count()" :total-label="__('billable_element.item_label')">
        <x-ob-table :columns="$columns" :items="$items" table-id="beTable" storage-key="beColsV2" :show-select="true" select-id-field="EF_ID"
            :current-order="request('sort')" empty-text="{{ __('billable_element.empty') }}"
            :row-modal="fn ($e) => ['target' => '#beEditModal', 'data-row-key' => $e->EF_ID, 'data-url' => route('billable-element.update', $e),
                'data-destroy' => route('billable-element.destroy', $e), 'data-type' => $e->TEF_CODE, 'data-name' => $e->EF_NAME,
                'data-price' => number_format($e->EF_PRICE, 2, ',', ''), 'data-section' => $e->S_ID,
                'data-confirm-text' => __('billable_element.delete_confirm', ['name' => $e->EF_NAME])]"/>
        <x-slot:actions>@include('components.partials.ob-list-bulk', ['list' => $searchList, 'tableId' => 'beTable'])</x-slot:actions>
    </x-ob-commandbar>
</x-ob-list-search>

{{-- Create and edit share one modal shape; the edit one is filled by JS. --}}
@foreach (['create' => 'beCreateModal', 'edit' => 'beEditModal'] as $mode => $modalId)
<div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-hidden="true" data-ob-url="modal={{ $mode === 'create' ? 'add' : 'edit' }}">
    <div class="modal-dialog">
        <form method="POST" action="{{ $mode === 'create' ? route('billable-element.store') : '' }}" class="modal-content" @if($mode === 'edit') id="beEditForm" @endif>
            @csrf
            @if ($mode === 'edit') @method('PATCH') @endif
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-{{ $mode === 'create' ? 'plus' : 'pen' }} me-2" aria-hidden="true"></i>{{ $mode === 'create' ? __('billable_element.new_title') : __('billable_element.edit_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="{{ $modalId }}Section">{{ __('billable_element.col_section') }}</label>
                    <x-ob-section-select name="S_ID" :id="$modalId.'Section'" :selected="old('S_ID', $defaultSectionId)" required class="form-select"/>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="{{ $modalId }}Type">{{ __('billable_element.col_type') }}</label>
                    <select id="{{ $modalId }}Type" name="TEF_CODE" class="form-select" required>
                        @foreach($types as $t)
                            <option value="{{ $t->TEF_CODE }}">{{ $t->TEF_NAME }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="{{ $modalId }}Name">{{ __('billable_element.col_name') }}</label>
                    <input id="{{ $modalId }}Name" type="text" name="EF_NAME" class="form-control" maxlength="60" required placeholder="{{ __('billable_element.ph_name') }}">
                </div>
                <div class="mb-1">
                    <label class="form-label" for="{{ $modalId }}Price">{{ __('billable_element.col_price') }} ({{ $currency }})</label>
                    <input id="{{ $modalId }}Price" type="text" inputmode="decimal" name="EF_PRICE" value="0" class="form-control" required>
                    <div class="form-text">{{ __('billable_element.price_hint', ['currency' => $currency]) }}</div>
                </div>
            </div>
            <div class="modal-footer">
                @if ($mode === 'edit')
                    <button type="submit" form="beDeleteForm" class="btn btn-sm btn-outline-danger me-auto"><i class="fas fa-trash me-1" aria-hidden="true"></i>{{ __('billable_element.action_delete') }}</button>
                @endif
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                <button type="submit" class="btn btn-sm btn-primary">{{ $mode === 'create' ? __('common.add') : __('common.save') }}</button>
            </div>
        </form>
    </div>
</div>
@endforeach
<form method="POST" id="beDeleteForm" action="" data-confirm="" hidden>@csrf @method('DELETE')</form>

@endsection

@push('scripts')
<script>
// A row opens the edit modal (x-ob-table row-modal): fill it from the row.
document.addEventListener('ob:row-modal', function (e) {
    var row = e.target.dataset;
    var modal = e.detail.modal;
    if (modal.id !== 'beEditModal') { return; }
    document.getElementById('beEditForm').setAttribute('action', row.url);
    var del = document.getElementById('beDeleteForm');
    del.setAttribute('action', row.destroy);
    del.dataset.confirm = row.confirmText;
    modal.querySelector('[name="TEF_CODE"]').value = row.type;
    modal.querySelector('[name="EF_NAME"]').value = row.name;
    modal.querySelector('[name="EF_PRICE"]').value = row.price;
    var section = modal.querySelector('[name="S_ID"]');
    if (section) { section.value = row.section; }
});
</script>
@endpush
