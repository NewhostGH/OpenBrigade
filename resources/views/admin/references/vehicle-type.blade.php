@extends('layout.app')

@section('title', __('admin.references.vehicle_type.title') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('admin.administration')],
    ['label' => __('admin.references.title'), 'url' => route('admin.references')],
    ['label' => __('admin.references.vehicle_type.title')],
]"/>

<div class="mx-3 mt-3">

    {{-- Add form --}}
    <x-ob-card class="mb-3" :title="__('admin.references.vehicle_type.new_title')" icon="plus" body-class="p-3">
        <form method="POST" action="{{ route('admin.references.vehicle-type.store') }}">
            @csrf
            <x-ob-form-errors class="mb-3"/>
            <div class="row g-2 align-items-end">
                <div class="col-auto">
                    <label class="form-label form-label-sm">{{ __('admin.references.col_code') }} <span class="text-danger">*</span></label>
                    <input type="text" name="TV_CODE" value="{{ old('TV_CODE') }}"
                           class="form-control form-control-sm text-uppercase" style="width:90px;"
                           maxlength="10" required placeholder="VSAV">
                </div>
                <div class="col">
                    <label class="form-label form-label-sm">{{ __('admin.references.col_label') }} <span class="text-danger">*</span></label>
                    <input type="text" name="TV_LIBELLE" value="{{ old('TV_LIBELLE') }}"
                           class="form-control form-control-sm" maxlength="60" required>
                </div>
                <div class="col-auto">
                    <label class="form-label form-label-sm">{{ __('admin.references.vehicle_type.label_usage') }} <span class="text-danger">*</span></label>
                    <input type="text" name="TV_USAGE" value="{{ old('TV_USAGE') }}"
                           class="form-control form-control-sm text-uppercase" style="width:110px;" maxlength="12" required
                           placeholder="SECOURS">
                </div>
                <div class="col-auto">
                    <label class="form-label form-label-sm">{{ __('admin.references.vehicle_type.label_nb') }}</label>
                    <input type="number" name="TV_NB" value="{{ old('TV_NB', 0) }}"
                           class="form-control form-control-sm" style="width:80px;" min="0">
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
    <x-ob-card :title="__('admin.references.vehicle_type.list_title', ['count' => $items->count()])" icon="truck" body-class="table-responsive">
        <table class="table table-sm table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width:90px;">{{ __('admin.references.col_code') }}</th>
                    <th>{{ __('admin.references.col_label') }}</th>
                    <th style="width:120px;">{{ __('admin.references.vehicle_type.col_usage') }}</th>
                    <th style="width:80px;" class="text-center">{{ __('admin.references.vehicle_type.col_default') }}</th>
                    <th style="width:60px;"></th>
                </tr>
            </thead>
            <tbody>
            @php $prevUsage = null; @endphp
            @forelse($items as $item)
                @if($item->TV_USAGE !== $prevUsage)
                    <tr class="table-secondary">
                        <td colspan="5" class="py-1 fw-semibold" style="font-size:var(--font-size-xs);letter-spacing:.05em;">
                            {{ $item->TV_USAGE ?: __('admin.references.vehicle_type.no_usage') }}
                        </td>
                    </tr>
                    @php $prevUsage = $item->TV_USAGE; @endphp
                @endif
                <tr>
                    <td class="font-monospace align-middle fw-semibold" style="font-size:var(--font-size-sm);">{{ $item->TV_CODE }}</td>
                    <td class="align-middle" style="font-size:var(--font-size-sm);">
                        <form method="POST" action="{{ route('admin.references.vehicle-type.update', $item->TV_CODE) }}"
                              class="d-flex gap-2 align-items-center">
                            @csrf @method('PATCH')
                            <input type="text" name="TV_LIBELLE" value="{{ $item->TV_LIBELLE }}"
                                   class="form-control form-control-sm" maxlength="60" required style="min-width:160px;">
                            <input type="text" name="TV_USAGE" value="{{ $item->TV_USAGE }}"
                                   class="form-control form-control-sm text-uppercase" style="width:100px;" maxlength="12" required>
                            <input type="number" name="TV_NB" value="{{ $item->TV_NB ?? 0 }}"
                                   class="form-control form-control-sm" style="width:70px;" min="0">
                            <button type="submit" class="btn btn-sm btn-outline-primary flex-shrink-0">
                                <i class="fas fa-save"></i>
                            </button>
                        </form>
                    </td>
                    <td class="align-middle" style="font-size:var(--font-size-sm);">{{ $item->TV_USAGE }}</td>
                    <td class="text-center align-middle" style="font-size:var(--font-size-sm);">{{ $item->TV_NB ?? 0 }}</td>
                    <td class="align-middle text-end">
                        <x-ob-delete-button :action="route('admin.references.vehicle-type.destroy', $item->TV_CODE)" :confirm="__('admin.references.vehicle_type.delete_confirm', ['code' => $item->TV_CODE])"/>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">{{ __('admin.references.vehicle_type.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </x-ob-card>
</div>

@endsection
