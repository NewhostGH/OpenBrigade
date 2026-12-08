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

@section('title', __('duty.title_types') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('admin.administration')],
    ['label' => __('admin.references.title'), 'url' => route('admin.references')],
    ['label' => __('duty.title_types')],
]">
    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#createModal">
        <i class="fas fa-plus me-1" aria-hidden="true"></i> {{ __('duty.new_type') }}
    </button>
</x-ob-breadcrumb>

@php
    $yesIcon = fn ($on, $icon, $tone) => $on ? '<i class=\'fas fa-'.$icon.' text-'.$tone.'\' aria-hidden=\'true\'></i>' : '<i class=\'fas fa-minus text-muted\' aria-hidden=\'true\'></i>';
@endphp

<x-ob-commandbar table-id="dutyTypes" :total="$items->count()" :total-label="__('duty.type_label')">
    <x-ob-table table-id="dutyTypes" storage-key="dutyTypesColsV1" :items="$items" empty-text="{{ __('duty.empty_types') }}" :columns="[
        ['key' => 'order', 'label' => '#', 'type' => 'text', 'value' => fn ($i) => $i->EQ_ORDER],
        ['key' => 'name', 'label' => __('duty.col_name'), 'type' => 'html', 'value' => fn ($i) => '<span class=\'fw-semibold\'>'.e($i->EQ_NOM).'</span>'.($i->EQ_LIEU ? '<div class=\'text-muted\'><i class=\'fas fa-map-marker-alt me-1\' aria-hidden=\'true\'></i>'.e($i->EQ_LIEU).'</div>' : ''), 'exportValue' => fn ($i) => $i->EQ_NOM],
        ['key' => 'day', 'label' => __('duty.col_day'), 'type' => 'html', 'value' => fn ($i) => $yesIcon($i->EQ_JOUR, 'sun', 'warning').($i->EQ_JOUR ? ' '.substr($i->EQ_DEBUT1 ?? '', 0, 5).'-'.substr($i->EQ_FIN1 ?? '', 0, 5) : ''), 'exportValue' => fn ($i) => $i->EQ_JOUR ? substr($i->EQ_DEBUT1 ?? '', 0, 5).'-'.substr($i->EQ_FIN1 ?? '', 0, 5) : ''],
        ['key' => 'night', 'label' => __('duty.col_night'), 'type' => 'html', 'value' => fn ($i) => $yesIcon($i->EQ_NUIT, 'moon', 'primary').($i->EQ_NUIT ? ' '.substr($i->EQ_DEBUT2 ?? '', 0, 5).'-'.substr($i->EQ_FIN2 ?? '', 0, 5) : ''), 'exportValue' => fn ($i) => $i->EQ_NUIT ? substr($i->EQ_DEBUT2 ?? '', 0, 5).'-'.substr($i->EQ_FIN2 ?? '', 0, 5) : ''],
        ['key' => 'persons', 'label' => __('duty.col_persons_jn'), 'type' => 'text', 'value' => fn ($i) => ($i->EQ_PERSONNEL1 ?? 0).' / '.($i->EQ_PERSONNEL2 ?? 0)],
        ['key' => 'vehicles', 'label' => __('duty.col_vehicles'), 'type' => 'html', 'value' => fn ($i) => $yesIcon($i->EQ_VEHICULES, 'check', 'success'), 'exportValue' => fn ($i) => $i->EQ_VEHICULES ? 1 : 0],
        ['key' => 'default', 'label' => __('duty.col_default'), 'type' => 'html', 'value' => fn ($i) => $i->EQ_DEFAULT ? '<i class=\'fas fa-star text-warning\' title=\''.e(__('duty.default_type')).'\' aria-hidden=\'true\'></i>' : '', 'exportValue' => fn ($i) => $i->EQ_DEFAULT ? 1 : 0],
    ]" :row-modal="fn ($i) => ['target' => '#editModal'.(int) $i->EQ_ID]"/>
</x-ob-commandbar>

{{-- ── Create modal ──────────────────────────────────────────────────────────── --}}
<div class="modal fade" id="createModal" tabindex="-1" aria-labelledby="createModalLabel" aria-hidden="true" data-ob-url="modal=add">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('duty.types.store') }}">
                @csrf
                <div class="modal-header py-2">
                    <h6 class="modal-title" id="createModalLabel">
                        <i class="fas fa-plus me-1"></i> {{ __('duty.modal_create_title') }}
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    @include('duty.partials.type-form', ['item' => null, 'nextOrder' => $nextOrder])
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="fas fa-plus me-1"></i> {{ __('common.create') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ── Edit modals ───────────────────────────────────────────────────────────── --}}
@foreach($items as $item)
<div class="modal fade" id="editModal{{ $item->EQ_ID }}" tabindex="-1" aria-hidden="true" data-ob-url="modal=edit&item={{ $item->EQ_ID }}">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('duty.types.update', $item->EQ_ID) }}">
                @csrf @method('PATCH')
                <div class="modal-header py-2">
                    <h6 class="modal-title">
                        <i class="fas fa-edit me-1"></i> {{ __('duty.modal_edit_title', ['name' => $item->EQ_NOM]) }}
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    @include('duty.partials.type-form', ['item' => $item, 'nextOrder' => $nextOrder])
                </div>
                <div class="modal-footer py-2">
                    <button type="submit" form="deleteType{{ $item->EQ_ID }}" class="btn btn-sm btn-outline-danger me-auto">
                        <i class="fas fa-trash me-1" aria-hidden="true"></i> {{ __('common.delete') }}
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="fas fa-save me-1"></i> {{ __('common.save') }}
                    </button>
                </div>
            </form>
            <form id="deleteType{{ $item->EQ_ID }}" method="POST" action="{{ route('duty.types.destroy', $item->EQ_ID) }}" data-confirm="{{ __('duty.confirm_delete_type', ['name' => $item->EQ_NOM]) }}">
                @csrf
                @method('DELETE')
            </form>
        </div>
    </div>
</div>
@endforeach

@endsection
