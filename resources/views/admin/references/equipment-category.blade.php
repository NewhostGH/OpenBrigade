@extends('layout.app')

@section('title', __('admin.references.equipment_category.title') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('admin.administration')],
    ['label' => __('admin.references.title'), 'url' => route('admin.references')],
    ['label' => __('admin.references.equipment_category.title')],
]"/>

<div class="mx-3 mt-3">

    {{-- Add form --}}
    <x-ob-card class="mb-3" :title="__('admin.references.equipment_category.new_title')" icon="plus" body-class="p-3">
        <form method="POST" action="{{ route('admin.references.equipment-category.store') }}">
            @csrf
            <x-ob-form-errors class="mb-3"/>
            <div class="row g-2 align-items-end">
                <div class="col-6 col-md-auto">
                    <label class="form-label form-label-sm" for="cat-new-name">{{ __('admin.references.equipment_category.col_name') }} <span class="text-danger">*</span></label>
                    <input type="text" id="cat-new-name" name="TM_USAGE" value="{{ old('TM_USAGE') }}"
                           class="form-control form-control-sm" maxlength="15" required
                           placeholder="{{ __('admin.references.equipment_category.ph_code') }}"
                           title="{{ __('admin.references.equipment_category.name_title') }}">
                </div>
                <div class="col-12 col-md">
                    <label class="form-label form-label-sm" for="cat-new-desc">{{ __('admin.references.col_description') }} <span class="text-danger">*</span></label>
                    <input type="text" id="cat-new-desc" name="CM_DESCRIPTION" value="{{ old('CM_DESCRIPTION') }}"
                           class="form-control form-control-sm" maxlength="50" required>
                </div>
                <div class="col-6 col-md-auto">
                    <label class="form-label form-label-sm" for="cat-new-icon">{{ __('admin.references.col_icon_fa') }}</label>
                    <input type="text" id="cat-new-icon" name="PICTURE" value="{{ old('PICTURE', 'cog') }}"
                           class="form-control form-control-sm" maxlength="30" placeholder="cog">
                </div>
                <div class="col-12 col-md-auto">
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="fas fa-plus me-1"></i>{{ __('common.add') }}
                    </button>
                </div>
            </div>
            <div class="mt-2 small text-muted">
                {!! __('admin.references.equipment_category.icon_hint') !!}
            </div>
        </form>
    </x-ob-card>

    {{-- List: each row edits name, description and icon in place --}}
    <x-ob-card :title="__('admin.references.equipment_category.list_title', ['count' => $items->count()])" icon="layer-group" body-class="table-responsive">
        <p class="small text-muted px-3 pt-2 mb-1">{{ __('admin.references.equipment_category.rename_hint') }}</p>
        <table class="table table-sm table-hover mb-0 align-middle">
            <thead class="table-light">
                <tr>
                    <th class="text-center" style="width:48px;">{{ __('admin.references.col_icon') }}</th>
                    <th class="w-100">{{ __('admin.references.equipment_category.col_name') }} · {{ __('admin.references.col_description') }} · {{ __('admin.references.col_icon_fa') }}</th>
                    <th class="text-nowrap">{{ __('admin.references.equipment_category.col_types') }}</th>
                    <th style="width:60px;"></th>
                </tr>
            </thead>
            <tbody>
            @forelse ($items as $item)
                <tr>
                    <td class="text-center"><i class="fas fa-{{ $item->PICTURE ?: 'cog' }}" aria-hidden="true"></i></td>
                    <td>
                        <form method="POST" action="{{ route('admin.references.equipment-category.update', $item->TM_USAGE) }}"
                              class="d-flex flex-wrap gap-2 align-items-center">
                            @csrf @method('PATCH')
                            <input type="text" name="TM_USAGE" value="{{ $item->TM_USAGE }}" aria-label="{{ __('admin.references.equipment_category.col_name') }}"
                                   class="form-control form-control-sm" style="width:140px;" maxlength="15" required
                                   title="{{ __('admin.references.equipment_category.name_title') }}">
                            <input type="text" name="CM_DESCRIPTION" value="{{ $item->CM_DESCRIPTION }}" aria-label="{{ __('admin.references.col_description') }}"
                                   class="form-control form-control-sm" style="flex:1 1 160px;width:auto;" maxlength="50" required>
                            <input type="text" name="PICTURE" value="{{ $item->PICTURE }}" aria-label="{{ __('admin.references.col_icon_fa') }}"
                                   class="form-control form-control-sm" style="width:120px;" maxlength="30">
                            <button type="submit" class="btn btn-sm btn-outline-primary flex-shrink-0" title="{{ __('common.save') }}">
                                <i class="fas fa-save"></i>
                            </button>
                        </form>
                    </td>
                    <td class="small text-muted text-nowrap">{{ __('admin.references.equipment_category.types_count', ['count' => $item->nb_types]) }}</td>
                    <td class="text-end">
                        <x-ob-delete-button :action="route('admin.references.equipment-category.destroy', $item->TM_USAGE)"
                            :disabled="$item->nb_types > 0"
                            :confirm="__('admin.references.equipment_category.delete_confirm', ['description' => $item->CM_DESCRIPTION])"/>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-4">{{ __('admin.references.equipment_category.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </x-ob-card>
</div>

@endsection
