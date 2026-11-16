@extends('layout.app')

@section('title', __('admin.references.custom_field.title') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('admin.administration')],
    ['label' => __('admin.references.title'), 'url' => route('admin.references')],
    ['label' => __('admin.references.custom_field.title')],
]">
    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#cfCreate">
        <i class="fas fa-plus me-1" aria-hidden="true"></i> {{ __('admin.references.custom_field.new_title') }}
    </button>
</x-ob-breadcrumb>

@if ($errors->any())
    <div class="mx-3 mt-3"><x-ob-form-errors/></div>
@endif

<p class="text-muted small mx-3 mt-3 mb-2">{{ __('admin.references.custom_field.intro') }}</p>

@php
    $rowActions = fn ($i) => '<button type="button" class="btn btn-sm btn-outline-secondary py-0 px-1" data-bs-toggle="modal" data-bs-target="#cfEdit'.(int) $i->CF_ID.'" title="'.e(__('admin.references.custom_field.edit')).'" aria-label="'.e(__('admin.references.custom_field.edit')).'"><i class="fas fa-pen fa-xs" aria-hidden="true"></i></button>'
        .view('components.partials.ob-ref-delete', ['url' => route('admin.references.custom-field.destroy', $i->CF_ID), 'confirm' => __('admin.references.custom_field.delete_confirm', ['name' => $i->CF_TITLE, 'count' => $i->nb_used])])->render();
@endphp

<x-ob-commandbar table-id="cfTable" :total="$items->count()" :total-label="__('admin.references.item')">
    <x-ob-table table-id="cfTable" storage-key="cfColsV1" :items="$items" empty-text="{{ __('admin.references.custom_field.empty') }}" :columns="[
        ['key' => 'order', 'label' => __('admin.references.custom_field.col_order'), 'type' => 'text', 'value' => fn ($i) => $i->CF_ORDER],
        ['key' => 'entity', 'label' => __('admin.references.custom_field.col_entity'), 'type' => 'text', 'value' => fn ($i) => $entities[$i->CF_ENTITY] ?? $i->CF_ENTITY],
        ['key' => 'title', 'label' => __('admin.references.custom_field.col_title'), 'type' => 'html', 'value' => fn ($i) => '<span class=\'fw-semibold\'>'.e($i->CF_TITLE).'</span>'.($i->CF_COMMENT ? '<div class=\'text-muted\'>'.e($i->CF_COMMENT).'</div>' : ''), 'exportValue' => fn ($i) => $i->CF_TITLE],
        ['key' => 'type', 'label' => __('admin.references.custom_field.col_type'), 'type' => 'text', 'value' => fn ($i) => __('admin.references.custom_field.type_'.$i->CF_TYPE)],
        ['key' => 'options', 'label' => __('admin.references.custom_field.col_options'), 'type' => 'html', 'value' => fn ($i) => view('admin.references.partials.custom-field-badges', ['item' => $i])->render(), 'exportable' => false],
        ['key' => 'usage', 'label' => __('admin.references.custom_field.col_usage'), 'type' => 'text', 'value' => fn ($i) => __('admin.references.custom_field.usage', ['count' => $i->nb_used])],
        ['key' => 'actions', 'label' => '', 'type' => 'html', 'alwaysVisible' => true, 'exportable' => false, 'value' => $rowActions],
    ]"/>
</x-ob-commandbar>

<div class="modal fade" id="cfCreate" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('admin.references.custom-field.store') }}" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-plus me-2" aria-hidden="true"></i>{{ __('admin.references.custom_field.new_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button>
            </div>
            <div class="modal-body">@include('admin.references.partials.custom-field-form', ['field' => null])</div>
        </form>
    </div>
</div>

@foreach ($items as $item)
<div class="modal fade" id="cfEdit{{ $item->CF_ID }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('admin.references.custom-field.update', $item->CF_ID) }}" class="modal-content">
            @csrf @method('PATCH')
            <div class="modal-header">
                <h5 class="modal-title"><i class="fas fa-pen me-2" aria-hidden="true"></i>{{ $item->CF_TITLE }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button>
            </div>
            <div class="modal-body">@include('admin.references.partials.custom-field-form', ['field' => $item])</div>
        </form>
    </div>
</div>
@endforeach

@endsection
