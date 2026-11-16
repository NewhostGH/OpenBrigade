{{--
    ob-ref-crud: a reference list as the standard table with a « + » button (breadcrumb) opening a
    modal to add, an edit button opening the same modal filled, a delete button, and a quick filter.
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
    extraActions Closure  fn($row) → HTML added before the edit button (e.g. a button opening another modal)
    deletable    Closure  fn($row) → bool (default: always)
    confirm      Closure  fn($row) → string (delete confirmation)
    labels       array    new, edit, empty, item (singular), filter
    extra        slot     Extra breadcrumb buttons (next to « + »)
--}}
@props([
    'title', 'parent' => [], 'rows', 'columns' => [], 'fields' => [], 'storeUrl', 'updateUrl', 'destroyUrl',
    'values' => null, 'reorder' => null, 'extraActions' => null, 'deletable' => null, 'confirm' => null, 'labels' => [], 'id' => 'refTable',
])
@php
    $labels = $labels + ['new' => __('admin.references.new'), 'edit' => __('admin.references.edit'), 'empty' => __('admin.references.empty_generic'), 'item' => __('admin.references.item'), 'filter' => __('admin.references.filter')];
    $rows = collect($rows);
    $values ??= fn ($r) => [];
    $extraActions ??= fn ($r) => '';
    $deletable ??= fn ($r) => true;
    $confirm ??= fn ($r) => __('common.confirm');
    $columns[] = ['key' => 'actions', 'label' => '', 'type' => 'html', 'alwaysVisible' => true, 'exportable' => false,
        'value' => fn ($r) => view('components.partials.ob-ref-actions', [
            'edit' => $updateUrl($r), 'values' => $values($r), 'destroy' => $destroyUrl($r),
            'deletable' => $deletable($r), 'confirm' => $confirm($r), 'label' => $labels['edit'], 'extra' => $extraActions($r),
        ])->render()];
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
        <x-ob-table :columns="$columns" :items="$rows" :table-id="$id" :storage-key="$id.'ColsV1'" :reorder="$reorder" empty-text="{{ $labels['empty'] }}"/>
    </x-ob-commandbar>
</div>

@foreach (['Create' => 'create', 'Edit' => 'edit'] as $suffix => $mode)
<div class="modal fade" id="{{ $id.$suffix }}" tabindex="-1" aria-hidden="true">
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
                <button type="button" class="btn btn-sm btn-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                <button type="submit" class="btn btn-sm btn-primary">{{ $mode === 'create' ? __('common.add') : __('common.save') }}</button>
            </div>
        </form>
    </div>
</div>
@endforeach

@once
@push('scripts')
<script>
document.addEventListener('click', function (e) {
    var btn = e.target.closest('[data-ob-ref-edit]');
    if (!btn) { return; }
    var root = btn.closest('[data-ob-ref]');
    var modal = document.getElementById(root.dataset.obRef + 'Edit');
    var form = modal.querySelector('form');
    form.setAttribute('action', btn.dataset.url);
    var values = JSON.parse(btn.dataset.values || '{}');
    Object.keys(values).forEach(function (name) {
        var el = form.querySelector('[name="' + name + '"]:not([type="hidden"])');
        if (!el) { return; }
        if (el.type === 'checkbox') { el.checked = String(values[name]) === '1'; } else { el.value = values[name]; }
    });
    bootstrap.Modal.getOrCreateInstance(modal).show();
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
