@extends('layout.app')

@section('title', __('admin.references.event_type.title') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('admin.administration')],
    ['label' => __('admin.references.title'), 'url' => route('admin.references')],
    ['label' => __('admin.references.event_type.title')],
]"/>

<div class="mx-3 mt-3">

    {{-- Add form --}}
    <x-ob-card class="mb-3" :title="__('admin.references.event_type.new_title')" icon="plus" body-class="p-3">
        <form method="POST" action="{{ route('admin.references.event-type.store') }}">
            @csrf
            <x-ob-form-errors class="mb-3"/>
            <div class="row g-2 align-items-end">
                <div class="col-auto">
                    <label class="form-label form-label-sm">{{ __('admin.references.col_code') }} <span class="text-danger">*</span></label>
                    <input type="text" name="TE_CODE" value="{{ old('TE_CODE') }}"
                           class="form-control form-control-sm text-uppercase" style="width:80px;"
                           maxlength="5" required placeholder="{{ __('admin.references.event_type.ph_code') }}">
                </div>
                <div class="col">
                    <label class="form-label form-label-sm">{{ __('admin.references.col_label') }} <span class="text-danger">*</span></label>
                    <input type="text" name="TE_LIBELLE" value="{{ old('TE_LIBELLE') }}"
                           class="form-control form-control-sm" maxlength="40" required>
                </div>
                <div class="col-auto">
                    <label class="form-label form-label-sm">{{ __('admin.references.col_category') }} <span class="text-danger">*</span></label>
                    <select name="CEV_CODE" class="form-select form-select-sm" required style="width:160px;">
                        <option value="">{{ __('admin.references.choose') }}</option>
                        @foreach($categories as $c)
                            <option value="{{ $c->CEV_CODE }}" @selected(old('CEV_CODE') == $c->CEV_CODE)>
                                {{ $c->CEV_DESCRIPTION }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-auto d-flex gap-3 pb-1">
                    <div class="form-check form-check-sm">
                        <input class="form-check-input" type="checkbox" name="FICHE_PRESENCE" id="fp_new" value="1" {{ old('FICHE_PRESENCE') ? 'checked' : '' }}>
                        <label class="form-check-label" for="fp_new" style="font-size:var(--font-size-xs);">{{ __('admin.references.event_type.label_presence') }}</label>
                    </div>
                    <div class="form-check form-check-sm">
                        <input class="form-check-input" type="checkbox" name="ORDRE_MISSION" id="om_new" value="1" {{ old('ORDRE_MISSION') ? 'checked' : '' }}>
                        <label class="form-check-label" for="om_new" style="font-size:var(--font-size-xs);">{{ __('admin.references.event_type.label_mission') }}</label>
                    </div>
                    <div class="form-check form-check-sm">
                        <input class="form-check-input" type="checkbox" name="CONVOCATIONS" id="conv_new" value="1" {{ old('CONVOCATIONS') ? 'checked' : '' }}>
                        <label class="form-check-label" for="conv_new" style="font-size:var(--font-size-xs);">{{ __('admin.references.event_type.label_convocations') }}</label>
                    </div>
                    <div class="form-check form-check-sm">
                        <input class="form-check-input" type="checkbox" name="CONVENTION" id="cvt_new" value="1" {{ old('CONVENTION') ? 'checked' : '' }}>
                        <label class="form-check-label" for="cvt_new" style="font-size:var(--font-size-xs);">{{ __('admin.references.event_type.label_convention') }}</label>
                    </div>
                    <div class="form-check form-check-sm">
                        <input class="form-check-input" type="checkbox" name="TE_DPS" id="dps_new" value="1" {{ old('TE_DPS') ? 'checked' : '' }}>
                        <label class="form-check-label" for="dps_new" style="font-size:var(--font-size-xs);">{{ __('dps.type_flag') }}</label>
                    </div>
                    <div class="form-check form-check-sm">
                        <input class="form-check-input" type="checkbox" name="TE_MAP" id="map_new" value="1" {{ old('TE_MAP') ? 'checked' : '' }}>
                        <label class="form-check-label" for="map_new" style="font-size:var(--font-size-xs);">{{ __('sitac.title') }}</label>
                    </div>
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
    <x-ob-card :title="__('admin.references.event_type.list_title', ['count' => $items->count()])" icon="calendar-alt" body-class="table-responsive">
        <table class="table table-sm table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width:70px;">{{ __('admin.references.col_code') }}</th>
                    <th>{{ __('admin.references.col_label') }}</th>
                    <th style="width:140px;">{{ __('admin.references.col_category') }}</th>
                    <th class="text-center" style="width:110px;">{{ __('admin.references.event_type.col_presence') }}</th>
                    <th class="text-center" style="width:120px;">{{ __('admin.references.event_type.col_mission') }}</th>
                    <th class="text-center" style="width:110px;">{{ __('admin.references.event_type.col_convocations') }}</th>
                    <th class="text-center" style="width:110px;">{{ __('admin.references.event_type.col_convention') }}</th>
                    <th class="text-center" style="width:80px;">DPS</th>
                    <th class="text-center" style="width:80px;">{{ __('sitac.title') }}</th>
                    <th class="text-center" style="width:110px;">{{ __('admin.references.event_type.col_stats') }}</th>
                    <th style="width:60px;"></th>
                </tr>
            </thead>
            <tbody>
            @forelse($items as $item)
                <tr>
                    <td class="font-monospace align-middle fw-semibold" style="font-size:var(--font-size-sm);">
                        {{ $item->TE_CODE }}
                    </td>
                    <td class="align-middle" style="font-size:var(--font-size-sm);">
                        <form method="POST" action="{{ route('admin.references.event-type.update', $item->TE_CODE) }}"
                              class="d-flex gap-2 align-items-center">
                            @csrf @method('PATCH')
                            <input type="text" name="TE_LIBELLE" value="{{ $item->TE_LIBELLE }}"
                                   class="form-control form-control-sm" maxlength="40" required style="min-width:160px;">
                            <select name="CEV_CODE" class="form-select form-select-sm" required style="width:130px;">
                                @foreach($categories as $c)
                                    <option value="{{ $c->CEV_CODE }}" @selected($item->CEV_CODE === $c->CEV_CODE)>
                                        {{ $c->CEV_DESCRIPTION }}
                                    </option>
                                @endforeach
                            </select>
                            <input type="hidden" name="FICHE_PRESENCE" value="0">
                            <input type="hidden" name="ORDRE_MISSION" value="0">
                            <input type="hidden" name="CONVOCATIONS" value="0">
                            <input type="hidden" name="CONVENTION" value="0">
                            <input type="hidden" name="TE_DPS" value="0">
                            <input type="hidden" name="TE_MAP" value="0">
                            <input class="form-check-input" type="checkbox" name="FICHE_PRESENCE" value="1" {{ $item->FICHE_PRESENCE ? 'checked' : '' }} style="margin-top:0;">
                            <input class="form-check-input" type="checkbox" name="ORDRE_MISSION" value="1" {{ $item->ORDRE_MISSION ? 'checked' : '' }} style="margin-top:0;">
                            <input class="form-check-input" type="checkbox" name="CONVOCATIONS" value="1" {{ $item->CONVOCATIONS ? 'checked' : '' }} style="margin-top:0;">
                            <input class="form-check-input" type="checkbox" name="CONVENTION" value="1" {{ $item->CONVENTION ? 'checked' : '' }} style="margin-top:0;" title="{{ __('admin.references.event_type.col_convention') }}">
                            <input class="form-check-input" type="checkbox" name="TE_DPS" value="1" {{ $item->TE_DPS ? 'checked' : '' }} style="margin-top:0;" title="{{ __('dps.type_flag') }}" aria-label="{{ __('dps.type_flag') }}">
                            <input class="form-check-input" type="checkbox" name="TE_MAP" value="1" {{ $item->TE_MAP ? 'checked' : '' }} style="margin-top:0;" title="{{ __('sitac.title') }}" aria-label="{{ __('sitac.title') }}">
                            <button type="submit" class="btn btn-sm btn-outline-primary flex-shrink-0" title="{{ __('common.save') }}" aria-label="{{ __('common.save') }}">
                                <i class="fas fa-save"></i>
                            </button>
                        </form>
                    </td>
                    <td class="align-middle" style="font-size:var(--font-size-sm);">{{ $item->CEV_DESCRIPTION }}</td>
                    <td class="text-center align-middle">
                        @if($item->FICHE_PRESENCE)<i class="fas fa-check text-success"></i>@else<i class="fas fa-times text-muted"></i>@endif
                    </td>
                    <td class="text-center align-middle">
                        @if($item->ORDRE_MISSION)<i class="fas fa-check text-success"></i>@else<i class="fas fa-times text-muted"></i>@endif
                    </td>
                    <td class="text-center align-middle">
                        @if($item->CONVOCATIONS)<i class="fas fa-check text-success"></i>@else<i class="fas fa-times text-muted"></i>@endif
                    </td>
                    <td class="text-center align-middle">
                        @if($item->CONVENTION)<i class="fas fa-check text-success"></i>@else<i class="fas fa-times text-muted"></i>@endif
                    </td>
                    <td class="text-center align-middle">
                        @if($item->TE_DPS)<i class="fas fa-check text-success"></i>@else<i class="fas fa-times text-muted"></i>@endif
                    </td>
                    <td class="text-center align-middle">
                        @if($item->TE_MAP)<i class="fas fa-check text-success"></i>@else<i class="fas fa-times text-muted"></i>@endif
                    </td>
                    <td class="text-center align-middle">
                        <a href="{{ route('admin.references.event-type.statistics', $item->TE_CODE) }}" class="btn btn-sm btn-outline-secondary py-0" title="{{ __('admin.references.event_type.col_stats') }}">
                            <i class="fas fa-chart-bar me-1"></i>{{ $item->stats_count }}
                        </a>
                    </td>
                    <td class="align-middle text-end">
                        <x-ob-delete-button :action="route('admin.references.event-type.destroy', $item->TE_CODE)" :confirm="__('admin.references.event_type.delete_confirm', ['label' => $item->TE_LIBELLE])"/>
                    </td>
                </tr>
            @empty
                <tr><td colspan="11" class="text-center text-muted py-4">{{ __('admin.references.event_type.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </x-ob-card>
</div>

@endsection
