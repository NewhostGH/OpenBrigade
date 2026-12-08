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
{{--
    ob-ref-crud: a reference list as the standard table with a « + » button (breadcrumb) opening a
    modal to add, a row click opening the same modal filled (its footer holds « Supprimer »), and a quick filter.
    The pattern of Paramétrage ▸ Types de documents, without a server-side search list.

    Props
    ─────
    title        string   Page title (breadcrumb leaf) and table id seed
    parent       array    Extra breadcrumb items before the leaf
    rows         iterable The rows
    columns      array    ob-table column definitions (no actions column: added here)
    fields       array    Modal fields: name, label, type (text|number|select|checkbox|textarea), options (value => label),
                          maxlength, min, max, required, default, help, create_only
    storeUrl     string   POST url of the add form
    updateUrl    Closure  fn($row) → PATCH url
    destroyUrl   Closure  fn($row) → DELETE url
    values       Closure  fn($row) → [field name => value] for the edit modal
    reorder      array    x-ob-table `reorder` (drag rows to reorder)
    extraActions Closure  fn($row) → HTML of a last column of buttons for another action (e.g. a button opening another modal)
    editLink     array    [label, icon, target => Closure fn($row) → '#modalId']: a button of the edit modal that swaps it for another modal
    deletable    Closure  fn($row) → bool (default: always)
    confirm      Closure  fn($row) → string (delete confirmation)
    labels       array    new, edit, empty, item (singular), filter
    extra        slot     Extra breadcrumb buttons (next to « + »)
--}}
@props([
    'title', 'parent' => [], 'rows', 'columns' => [], 'fields' => [], 'storeUrl', 'updateUrl', 'destroyUrl',
    'values' => null, 'reorder' => null, 'extraActions' => null, 'editLink' => null, 'deletable' => null, 'confirm' => null, 'labels' => [], 'id' => 'refTable',
])
@php
    $labels = $labels + ['new' => __('admin.references.new'), 'edit' => __('admin.references.edit'), 'empty' => __('admin.references.empty_generic'), 'item' => __('admin.references.item'), 'filter' => __('admin.references.filter')];
    $rows = collect($rows);
    $values ??= fn ($r) => [];
    $deletable ??= fn ($r) => true;
    $confirm ??= fn ($r) => __('common.confirm');
    if ($extraActions) {
        $columns[] = ['key' => 'actions', 'label' => '', 'type' => 'html', 'alwaysVisible' => true, 'exportable' => false, 'value' => $extraActions];
    }
    $rowModal = fn ($r) => [
        'target' => '#'.$id.'Edit', 'data-url' => $updateUrl($r), 'data-values' => $values($r),
        'data-destroy' => $destroyUrl($r), 'data-confirm' => $confirm($r), 'data-deletable' => $deletable($r) ? '1' : '0',
        'data-link' => $editLink ? ($editLink['target'])($r) : '',
    ];
@endphp

<x-ob-breadcrumb :items="[...$parent, ['label' => $title]]">
    {{ $extra ?? '' }}
    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#{{ $id }}Create">
        <i class="fas fa-plus me-1" aria-hidden="true"></i> {{ $labels['new'] }}
    </button>
</x-ob-breadcrumb>

@if ($errors->any())
    <div class="mx-3 mt-3"><x-ob-form-errors/></div>
@endif

<div class="ob-ref" data-ob-ref="{{ $id }}">
    <x-ob-commandbar :table-id="$id" :total="$rows->count()" :total-label="$labels['item']">
        <x-slot:tools>
            <label class="ob-ref-filter">
                <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
                <input type="search" data-ob-ref-filter placeholder="{{ $labels['filter'] }}" aria-label="{{ $labels['filter'] }}" autocomplete="off">
            </label>
        </x-slot:tools>
        <x-ob-table :columns="$columns" :items="$rows" :table-id="$id" :storage-key="$id.'ColsV1'" :reorder="$reorder" :row-modal="$rowModal" empty-text="{{ $labels['empty'] }}"/>
    </x-ob-commandbar>
</div>

@foreach (['Create' => 'create', 'Edit' => 'edit'] as $suffix => $mode)
<div class="modal fade" id="{{ $id.$suffix }}" tabindex="-1" aria-hidden="true" data-ob-url="modal={{ $mode === 'create' ? 'add' : 'edit' }}">
    <div class="modal-dialog">
        <form method="POST" action="{{ $mode === 'create' ? $storeUrl : '' }}" class="modal-content" data-ob-ref-form="{{ $mode }}">
            @csrf
            @if ($mode === 'edit') @method('PATCH') @endif
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-{{ $mode === 'create' ? 'plus' : 'pen' }} me-2" aria-hidden="true"></i>{{ $mode === 'create' ? $labels['new'] : $labels['edit'] }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button>
            </div>
            <div class="modal-body">
                @foreach ($fields as $f)
                    @continue($mode === 'edit' && ! empty($f['create_only']))
                    @php $fid = $id.$suffix.'_'.$f['name']; $type = $f['type'] ?? 'text'; @endphp
                    @if ($type === 'checkbox')
                        <div class="form-check mb-3">
                            <input type="hidden" name="{{ $f['name'] }}" value="0">
                            <input type="checkbox" class="form-check-input" id="{{ $fid }}" name="{{ $f['name'] }}" value="1" @checked($mode === 'create' && ! empty($f['default']))>
                            <label class="form-check-label" for="{{ $fid }}">{{ $f['label'] }}</label>
                        </div>
                    @else
                        <div class="mb-3">
                            <label class="form-label" for="{{ $fid }}">{{ $f['label'] }}</label>
                            @if ($type === 'select')
                                <select class="form-select" id="{{ $fid }}" name="{{ $f['name'] }}" @required(! empty($f['required']))>
                                    @foreach ($f['options'] as $value => $label)
                                        <option value="{{ $value }}" @selected($mode === 'create' && (string) ($f['default'] ?? '') === (string) $value)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            @elseif ($type === 'textarea')
                                <textarea class="form-control" id="{{ $fid }}" name="{{ $f['name'] }}" rows="3" @if(! empty($f['maxlength'])) maxlength="{{ $f['maxlength'] }}" @endif @required(! empty($f['required']))></textarea>
                            @else
                                <input class="form-control" id="{{ $fid }}" type="{{ $type }}" name="{{ $f['name'] }}"
                                       @if($mode === 'create' && isset($f['default'])) value="{{ $f['default'] }}" @endif
                                       @foreach (['maxlength', 'min', 'max', 'step', 'placeholder', 'list'] as $attr) @if(isset($f[$attr])) {{ $attr }}="{{ $f[$attr] }}" @endif @endforeach
                                       @required(! empty($f['required']))>
                            @endif
                            @if (! empty($f['help']))<div class="form-text">{{ $f['help'] }}</div>@endif
                        </div>
                    @endif
                @endforeach
                {{ $modalExtra ?? '' }}
            </div>
            <div class="modal-footer">
                @if ($mode === 'edit')
                    <button type="submit" form="{{ $id }}Delete" class="btn btn-sm btn-outline-danger me-auto" data-ob-ref-delete>
                        <i class="fas fa-trash me-1" aria-hidden="true"></i>{{ __('common.delete') }}
                    </button>
                    @if ($editLink)
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-ob-ref-link>
                            <i class="fas fa-{{ $editLink['icon'] ?? 'link' }} me-1" aria-hidden="true"></i>{{ $editLink['label'] }}
                        </button>
                    @endif
                @endif
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                <button type="submit" class="btn btn-sm btn-primary">{{ $mode === 'create' ? __('common.add') : __('common.save') }}</button>
            </div>
        </form>
    </div>
</div>
@endforeach

<form id="{{ $id }}Delete" method="POST" action="" data-confirm="">
    @csrf
    @method('DELETE')
</form>

@once
@push('scripts')
<script>
document.addEventListener('ob:row-modal', function (e) {
    var tr = e.target.closest('[data-ob-ref] tr[data-row-modal]');
    if (!tr) { return; }
    var modal = e.detail.modal;
    var form = modal.querySelector('form[data-ob-ref-form]');
    form.setAttribute('action', tr.dataset.url);
    var values = JSON.parse(tr.dataset.values || '{}');
    Object.keys(values).forEach(function (name) {
        var el = form.querySelector('[name="' + name + '"]:not([type="hidden"])');
        if (!el) { return; }
        if (el.type === 'checkbox') { el.checked = String(values[name]) === '1'; } else { el.value = values[name]; }
    });
    var del = document.getElementById(tr.closest('[data-ob-ref]').dataset.obRef + 'Delete');
    del.setAttribute('action', tr.dataset.destroy);
    del.setAttribute('data-confirm', tr.dataset.confirm);
    form.querySelector('[data-ob-ref-delete]').disabled = tr.dataset.deletable !== '1';
    var link = form.querySelector('[data-ob-ref-link]');
    if (link) { link.dataset.target = tr.dataset.link; }
});
document.addEventListener('click', function (e) {
    var link = e.target.closest('[data-ob-ref-link]');
    if (!link) { return; }
    var from = link.closest('.modal');
    var to = document.querySelector(link.dataset.target);
    from.addEventListener('hidden.bs.modal', function () { bootstrap.Modal.getOrCreateInstance(to).show(); }, { once: true });
    bootstrap.Modal.getInstance(from).hide();
});
document.addEventListener('input', function (e) {
    var input = e.target.closest('[data-ob-ref-filter]');
    if (!input) { return; }
    var needle = input.value.trim().toLowerCase();
    document.querySelectorAll('.ob-commandbar-wrap table tbody tr').forEach(function (tr) {
        if (tr.closest('.ob-commandbar-wrap').contains(input)) {
            tr.hidden = needle !== '' && tr.textContent.toLowerCase().indexOf(needle) === -1;
        }
    });
});
</script>
@endpush
@endonce
