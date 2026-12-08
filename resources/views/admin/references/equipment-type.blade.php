@extends('layout.app')

@section('title', __('admin.references.equipment_type.title') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('admin.administration')],
    ['label' => __('admin.references.title'), 'url' => route('admin.references')],
    ['label' => __('admin.references.equipment_type.title')],
]"/>

<div class="mx-3 mt-3">

    {{-- Add form --}}
    <x-ob-card class="mb-3" :title="__('admin.references.equipment_type.new_title')" icon="plus" body-class="p-3">
        <form method="POST" action="{{ route('admin.references.equipment-type.store') }}">
            @csrf
            <x-ob-form-errors class="mb-3"/>
            <div class="row g-2 align-items-end">
                <div class="col-auto">
                    <label class="form-label form-label-sm">{{ __('admin.references.col_code') }} <span class="text-danger">*</span></label>
                    <input type="text" name="TM_CODE" value="{{ old('TM_CODE') }}"
                           class="form-control form-control-sm" style="width:130px;" maxlength="25" required>
                </div>
                <div class="col">
                    <label class="form-label form-label-sm">{{ __('admin.references.col_description') }} <span class="text-danger">*</span></label>
                    <input type="text" name="TM_DESCRIPTION" value="{{ old('TM_DESCRIPTION') }}"
                           class="form-control form-control-sm" maxlength="60" required>
                </div>
                <div class="col-auto">
                    <label class="form-label form-label-sm">{{ __('admin.references.col_category') }}</label>
                    <select name="TM_USAGE" class="form-select form-select-sm" style="width:160px;">
                        @forelse($categories as $cat)
                            <option value="{{ $cat->TM_USAGE }}" {{ old('TM_USAGE', 'DIVERS') === $cat->TM_USAGE ? 'selected' : '' }}>
                                {{ $cat->TM_USAGE }} - {{ $cat->CM_DESCRIPTION }}
                            </option>
                        @empty
                            <option value="DIVERS">DIVERS</option>
                        @endforelse
                    </select>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="fas fa-plus me-1"></i>{{ __('common.add') }}
                    </button>
                </div>
            </div>
        </form>
    </x-ob-card>

    {{-- List --}}
    <x-ob-card :title="__('admin.references.equipment_type.list_title', ['count' => $items->count()])" icon="toolbox" body-class="table-responsive">
        <table class="table table-sm table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width:130px;">{{ __('admin.references.col_code') }}</th>
                    <th>{{ __('admin.references.col_description') }}</th>
                    <th style="width:120px;">{{ __('admin.references.equipment_type.col_usage') }}</th>
                    <th style="width:60px;"></th>
                </tr>
            </thead>
            <tbody>
            @php $prevUsage = null; @endphp
            @forelse($items as $item)
                @if($item->TM_USAGE !== $prevUsage)
                    <tr class="table-secondary">
                        <td colspan="4" class="py-1 fw-semibold" style="font-size:var(--font-size-xs);letter-spacing:.05em;">
                            {{ $item->TM_USAGE ?: __('admin.references.equipment_type.no_usage') }}
                        </td>
                    </tr>
                    @php $prevUsage = $item->TM_USAGE; @endphp
                @endif
                <tr>
                    <td class="font-monospace align-middle" style="font-size:var(--font-size-sm);">{{ $item->TM_CODE }}</td>
                    <td class="align-middle" style="font-size:var(--font-size-sm);">
                        <form method="POST" action="{{ route('admin.references.equipment-type.update', $item->TM_ID) }}"
                              class="d-flex gap-2 align-items-center">
                            @csrf @method('PATCH')
                            <input type="text" name="TM_CODE" value="{{ $item->TM_CODE }}"
                                   class="form-control form-control-sm" style="width:120px;" maxlength="25" required>
                            <input type="text" name="TM_DESCRIPTION" value="{{ $item->TM_DESCRIPTION }}"
                                   class="form-control form-control-sm" maxlength="60" required>
                            <select name="TM_USAGE" class="form-select form-select-sm" style="width:160px;">
                                @forelse($categories as $cat)
                                    <option value="{{ $cat->TM_USAGE }}" {{ $item->TM_USAGE === $cat->TM_USAGE ? 'selected' : '' }}>
                                        {{ $cat->TM_USAGE }}
                                    </option>
                                @empty
                                    <option value="{{ $item->TM_USAGE }}">{{ $item->TM_USAGE }}</option>
                                @endforelse
                            </select>
                            <button type="submit" class="btn btn-sm btn-outline-primary flex-shrink-0" title="{{ __('common.save') }}" aria-label="{{ __('common.save') }}">
                                <i class="fas fa-save"></i>
                            </button>
                        </form>
                    </td>
                    <td class="align-middle" style="font-size:var(--font-size-sm);">{{ $item->TM_USAGE }}</td>
                    <td class="align-middle text-end">
                        <x-ob-delete-button :action="route('admin.references.equipment-type.destroy', $item->TM_ID)" :confirm="__('admin.references.equipment_type.delete_confirm', ['description' => $item->TM_DESCRIPTION])"/>
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted py-4">{{ __('admin.references.equipment_type.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </x-ob-card>
</div>

@endsection
