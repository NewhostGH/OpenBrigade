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

@section('title', __('document.types_page_title') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => 'Administration'],
    ['label' => 'Paramétrage', 'url' => route('admin.references')],
    ['label' => __('document.types_page_title')],
]">
    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#typeCreateModal">
        <i class="fas fa-plus me-1" aria-hidden="true"></i> {{ __('document.types_btn_new') }}
    </button>
</x-ob-breadcrumb>

<x-ob-list-search :list="$searchList" :action="route('admin.references.document-type')">
    <x-ob-commandbar table-id="docTypeTable" :total="$types->count()" :total-label="__('document.types_item_label')">
        <x-ob-table :columns="$columns" :items="$types" table-id="docTypeTable" storage-key="docTypeColsV3" :show-select="true" select-id-field="TD_CODE" :current-order="request('sort')"
            :row-modal="fn ($t) => ['target' => '#typeEditModal', 'data-code' => $t->TD_CODE, 'data-libelle' => $t->TD_LIBELLE, 'data-security' => (int) $t->TD_SECURITY, 'data-syndicate' => (int) $t->TD_SYNDICATE]"
            empty-text="{{ __('document.types_empty') }}"/>
        <x-slot:actions>@include('components.partials.ob-list-bulk', ['list' => $searchList, 'tableId' => 'docTypeTable'])</x-slot:actions>
    </x-ob-commandbar>
</x-ob-list-search>

{{-- Create type --}}
<div class="modal fade" id="typeCreateModal" tabindex="-1" aria-hidden="true" data-ob-url="modal=add-type">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('admin.references.document-type.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus me-2"></i>{{ __('document.modal_create_type_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="typeCreateCode">{{ __('document.type_code_label') }}</label>
                    <input type="text" id="typeCreateCode" name="code" class="form-control" maxlength="5" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="typeCreateLibelle">{{ __('document.type_libelle_label') }}</label>
                    <input type="text" id="typeCreateLibelle" name="libelle" class="form-control" maxlength="50" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="typeCreateSecurity">{{ __('document.type_security_label') }}</label>
                    <select id="typeCreateSecurity" name="security" class="form-select">
                        <option value="0">{{ __('document.type_security_public') }}</option>
                        @foreach ($features as $f)
                            <option value="{{ $f->F_ID }}">{{ $f->F_LIBELLE }} (#{{ $f->F_ID }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-check">
                    <input type="checkbox" id="typeCreateSyndicate" name="syndicate" value="1" class="form-check-input">
                    <label class="form-check-label" for="typeCreateSyndicate">{{ __('document.type_syndicate_label') }}</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                <button type="submit" class="btn btn-sm btn-primary">{{ __('common.create') }}</button>
            </div>
        </form>
    </div>
</div>

{{-- Edit type (filled by JS) --}}
<div class="modal fade" id="typeEditModal" tabindex="-1" aria-hidden="true" data-ob-url="modal=edit-type">
    <div class="modal-dialog">
        <form method="POST" id="typeEditForm" class="modal-content">
            @csrf
            @method('PATCH')
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-pen me-2"></i>{{ __('document.modal_edit_type_title') }} <span id="typeEditCode" class="text-muted"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="typeEditLibelle">{{ __('document.type_libelle_label') }}</label>
                    <input type="text" id="typeEditLibelle" name="libelle" class="form-control" maxlength="50" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="typeEditSecurity">{{ __('document.type_security_label') }}</label>
                    <select id="typeEditSecurity" name="security" class="form-select">
                        <option value="0">{{ __('document.type_security_public') }}</option>
                        @foreach ($features as $f)
                            <option value="{{ $f->F_ID }}">{{ $f->F_LIBELLE }} (#{{ $f->F_ID }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="form-check">
                    <input type="checkbox" id="typeEditSyndicate" name="syndicate" value="1" class="form-check-input">
                    <label class="form-check-label" for="typeEditSyndicate">{{ __('document.type_syndicate_label') }}</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" form="typeDeleteForm" class="btn btn-sm btn-outline-danger me-auto">
                    <i class="fas fa-trash me-1" aria-hidden="true"></i>{{ __('common.delete') }}
                </button>
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                <button type="submit" class="btn btn-sm btn-primary">{{ __('common.save') }}</button>
            </div>
        </form>
        <form method="POST" id="typeDeleteForm" data-confirm="{{ __('document.confirm_delete_type') }}">
            @csrf
            @method('DELETE')
        </form>
    </div>
</div>

@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('typeEditForm');
    var base = "{{ url('/admin/references/document-type') }}";

    document.addEventListener('ob:row-modal', function (e) {
        var d = e.target.closest('tr[data-row-modal]').dataset;
        form.setAttribute('action', base + '/' + encodeURIComponent(d.code));
        document.getElementById('typeDeleteForm').setAttribute('action', base + '/' + encodeURIComponent(d.code));
        document.getElementById('typeEditCode').textContent = d.code;
        document.getElementById('typeEditLibelle').value = d.libelle || '';
        document.getElementById('typeEditSecurity').value = d.security || '0';
        document.getElementById('typeEditSyndicate').checked = d.syndicate === '1';
    });
});
</script>
@endpush
