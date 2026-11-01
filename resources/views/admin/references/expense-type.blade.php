@extends('layout.app')

@section('title', __('expense.types.title') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('admin.administration')],
    ['label' => __('admin.references.title'), 'url' => route('admin.references')],
    ['label' => __('expense.types.title')],
]"/>

<div class="mx-3 mt-3">
    <datalist id="tfCategories">
        @foreach ($categories as $c)
            <option value="{{ $c }}">
        @endforeach
    </datalist>

    <x-ob-card class="mb-3" :title="__('expense.types.new_title')" icon="plus" body-class="p-3">
        <form method="POST" action="{{ route('admin.references.expense-type.store') }}">
            @csrf
            <x-ob-form-errors class="mb-3"/>
            <div class="row g-2 align-items-end">
                <div class="col-auto">
                    <label class="form-label form-label-sm" for="newCode">{{ __('expense.types.col_code') }} <span class="text-danger">*</span></label>
                    <input type="text" id="newCode" name="TF_CODE" value="{{ old('TF_CODE') }}" class="form-control form-control-sm" maxlength="5" required style="width:90px;">
                </div>
                <div class="col-auto">
                    <label class="form-label form-label-sm" for="newDesc">{{ __('expense.types.col_description') }} <span class="text-danger">*</span></label>
                    <input type="text" id="newDesc" name="TF_DESCRIPTION" value="{{ old('TF_DESCRIPTION') }}" class="form-control form-control-sm" maxlength="40" required style="width:240px;">
                </div>
                <div class="col-auto">
                    <label class="form-label form-label-sm" for="newCat">{{ __('expense.types.col_category') }} <span class="text-danger">*</span></label>
                    <input type="text" id="newCat" name="TF_CATEGORIE" value="{{ old('TF_CATEGORIE') }}" list="tfCategories" class="form-control form-control-sm" maxlength="30" required style="width:160px;">
                </div>
                <div class="col-auto">
                    <label class="form-label form-label-sm" for="newPrice">{{ __('expense.types.col_price') }}</label>
                    <input type="number" id="newPrice" name="TF_PRIX_UNITAIRE" value="{{ old('TF_PRIX_UNITAIRE') }}" class="form-control form-control-sm" step="0.001" min="0" max="1000" style="width:120px;">
                </div>
                <div class="col-auto">
                    <label class="form-label form-label-sm" for="newUnit">{{ __('expense.types.col_unit') }}</label>
                    <input type="text" id="newUnit" name="TF_UNITE" value="{{ old('TF_UNITE') }}" class="form-control form-control-sm" maxlength="6" placeholder="{{ __('expense.types.ph_unit') }}" style="width:80px;">
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-plus me-1"></i>{{ __('common.add') }}</button>
                </div>
            </div>
            <div class="form-text mt-1" style="font-size:var(--font-size-xs);">{{ __('expense.types.hint') }}</div>
        </form>
    </x-ob-card>

    <x-ob-card :title="__('expense.types.list_title', ['count' => $items->count()])" icon="receipt" body-class="table-responsive">
        <table class="table table-sm table-hover align-middle mb-0" style="font-size:var(--font-size-sm);">
            <thead class="table-light">
                <tr>
                    <th style="width:70px;">{{ __('expense.types.col_code') }}</th>
                    <th>{{ __('expense.types.col_description') }}</th>
                    <th>{{ __('expense.types.col_category') }}</th>
                    <th style="width:130px;">{{ __('expense.types.col_price') }}</th>
                    <th style="width:90px;">{{ __('expense.types.col_unit') }}</th>
                    <th style="width:70px;">{{ __('expense.types.col_usage') }}</th>
                    <th style="width:100px;"></th>
                </tr>
            </thead>
            <tbody>
            @forelse ($items as $item)
                <tr>
                    <td class="fw-semibold">{{ $item->TF_CODE }}</td>
                    <td><input form="tf-{{ $item->TF_CODE }}" type="text" name="TF_DESCRIPTION" value="{{ $item->TF_DESCRIPTION }}" class="form-control form-control-sm" maxlength="40" required aria-label="{{ __('expense.types.col_description') }}"></td>
                    <td><input form="tf-{{ $item->TF_CODE }}" type="text" name="TF_CATEGORIE" value="{{ $item->TF_CATEGORIE }}" list="tfCategories" class="form-control form-control-sm" maxlength="30" required aria-label="{{ __('expense.types.col_category') }}"></td>
                    <td><input form="tf-{{ $item->TF_CODE }}" type="number" name="TF_PRIX_UNITAIRE" value="{{ $item->TF_PRIX_UNITAIRE }}" class="form-control form-control-sm" step="0.001" min="0" max="1000" aria-label="{{ __('expense.types.col_price') }}"></td>
                    <td><input form="tf-{{ $item->TF_CODE }}" type="text" name="TF_UNITE" value="{{ $item->TF_UNITE }}" class="form-control form-control-sm" maxlength="6" aria-label="{{ __('expense.types.col_unit') }}"></td>
                    <td class="text-muted">{{ $item->nb_used }}</td>
                    <td class="text-end text-nowrap">
                        <form id="tf-{{ $item->TF_CODE }}" method="POST" action="{{ route('admin.references.expense-type.update', $item->TF_CODE) }}" class="d-inline">
                            @csrf @method('PATCH')
                            <button type="submit" class="btn btn-sm btn-outline-primary" title="{{ __('common.save') }}"><i class="fas fa-save"></i></button>
                        </form>
                        <x-ob-delete-button :action="route('admin.references.expense-type.destroy', $item->TF_CODE)" :confirm="__('expense.types.delete_confirm', ['name' => $item->TF_DESCRIPTION])"/>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">{{ __('expense.types.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </x-ob-card>
</div>

@endsection
