@extends('layout.app')

@section('title', __('admin.references.consumable_category.title') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('admin.administration')],
    ['label' => __('admin.references.title'), 'url' => route('admin.references')],
    ['label' => __('admin.references.consumable_category.title')],
]"/>

<div class="mx-3 mt-3">

    {{-- Add form --}}
    <x-ob-card class="mb-3" :title="__('admin.references.consumable_category.new_title')" icon="plus" body-class="p-3">
        <form method="POST" action="{{ route('admin.references.consumable-category.store') }}">
            @csrf
            <x-ob-form-errors class="mb-3"/>
            <div class="row g-2 align-items-end">
                <div class="col-auto">
                    <label class="form-label form-label-sm">{{ __('admin.references.consumable_category.col_code') }} <span class="text-danger">*</span></label>
                    <input type="text" name="CC_CODE" value="{{ old('CC_CODE') }}"
                           class="form-control form-control-sm text-uppercase" style="width:110px;"
                           maxlength="12" placeholder="{{ __('admin.references.consumable_category.ph_code') }}" required
                           pattern="[A-Za-z0-9_]+" title="{{ __('admin.references.consumable_category.code_pattern_title') }}">
                </div>
                <div class="col-auto">
                    <label class="form-label form-label-sm">{{ __('admin.references.consumable_category.col_name') }} <span class="text-danger">*</span></label>
                    <input type="text" name="CC_NAME" value="{{ old('CC_NAME') }}"
                           class="form-control form-control-sm" style="width:160px;" maxlength="40" required>
                </div>
                <div class="col">
                    <label class="form-label form-label-sm">{{ __('admin.references.consumable_category.col_desc') }}</label>
                    <input type="text" name="CC_DESCRIPTION" value="{{ old('CC_DESCRIPTION') }}"
                           class="form-control form-control-sm" maxlength="60">
                </div>
                <div class="col-auto">
                    <label class="form-label form-label-sm">{{ __('admin.references.col_icon_fa') }}</label>
                    <input type="text" name="CC_IMAGE" value="{{ old('CC_IMAGE', 'boxes') }}"
                           class="form-control form-control-sm" style="width:110px;" maxlength="60"
                           placeholder="boxes">
                </div>
                <div class="col-auto">
                    <label class="form-label form-label-sm">{{ __('admin.references.consumable_category.col_order') }}</label>
                    <input type="number" name="CC_ORDER" value="{{ old('CC_ORDER', 0) }}"
                           class="form-control form-control-sm" style="width:80px;" min="0">
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="fas fa-plus me-1"></i>{{ __('common.add') }}
                    </button>
                </div>
            </div>
            <div class="mt-2" style="font-size:var(--font-size-xs);color:var(--text-muted);">
                {!! __('admin.references.consumable_category.icon_hint') !!}
            </div>
        </form>
    </x-ob-card>

    {{-- List --}}
    <x-ob-card :title="__('admin.references.consumable_category.list_title', ['count' => $items->count()])" icon="layer-group" body-class="table-responsive">
        <table class="table table-sm table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width:110px;">{{ __('admin.references.consumable_category.col_code') }}</th>
                    <th style="width:160px;">{{ __('admin.references.consumable_category.col_name') }}</th>
                    <th>{{ __('admin.references.consumable_category.col_desc') }}</th>
                    <th style="width:110px;">{{ __('admin.references.consumable_category.col_icon') }}</th>
                    <th style="width:70px;">{{ __('admin.references.consumable_category.col_order') }}</th>
                    <th style="width:80px;"></th>
                </tr>
            </thead>
            <tbody>
            @forelse($items as $item)
                <tr>
                    <td class="font-monospace align-middle" style="font-size:var(--font-size-sm);">
                        {{ $item->CC_CODE }}
                        @if(($usageCounts[$item->CC_CODE] ?? 0) > 0)
                            <span class="ob-badge ob-badge-int ms-1">{{ $usageCounts[$item->CC_CODE] }}</span>
                        @endif
                    </td>
                    <td colspan="4" class="align-middle p-0">
                        <form method="POST" action="{{ route('admin.references.consumable-category.update', $item->CC_CODE) }}"
                              class="d-flex gap-2 align-items-center p-1">
                            @csrf @method('PATCH')
                            <input type="text" name="CC_NAME" value="{{ $item->CC_NAME }}"
                                   class="form-control form-control-sm" style="width:150px;" maxlength="40" required>
                            <input type="text" name="CC_DESCRIPTION" value="{{ $item->CC_DESCRIPTION }}"
                                   class="form-control form-control-sm" maxlength="60">
                            <input type="text" name="CC_IMAGE" value="{{ $item->CC_IMAGE }}"
                                   class="form-control form-control-sm" style="width:100px;" maxlength="60"
                                   placeholder="boxes">
                            @if($item->CC_IMAGE)
                                <i class="fas fa-{{ $item->CC_IMAGE }} text-muted flex-shrink-0"></i>
                            @endif
                            <input type="number" name="CC_ORDER" value="{{ $item->CC_ORDER }}"
                                   class="form-control form-control-sm" style="width:70px;" min="0">
                            <button type="submit" class="btn btn-sm btn-outline-primary flex-shrink-0" title="{{ __('common.save') }}" aria-label="{{ __('common.save') }}">
                                <i class="fas fa-save"></i>
                            </button>
                        </form>
                    </td>
                    <td class="align-middle text-end">
                        @php $nb = $usageCounts[$item->CC_CODE] ?? 0; @endphp
                        @if($nb > 0)
                            <button class="btn btn-sm btn-outline-danger" disabled title="Utilisé par {{ $nb }} type(s)">
                                <i class="fas fa-trash"></i>
                            </button>
                        @else
                            <form method="POST" action="{{ route('admin.references.consumable-category.destroy', $item->CC_CODE) }}"
                                  data-confirm="Supprimer la catégorie {{ $item->CC_NAME }} ?">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('common.delete') }}" aria-label="{{ __('common.delete') }}">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted py-4">{{ __('admin.references.consumable_category.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </x-ob-card>
</div>

@endsection
