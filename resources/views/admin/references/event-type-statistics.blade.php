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

@section('title', __('admin.references.event_type.stats_title', ['label' => $type->TE_LIBELLE]) . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('admin.administration')],
    ['label' => __('admin.references.title'), 'url' => route('admin.references')],
    ['label' => __('admin.references.event_type.title'), 'url' => route('admin.references.event-type')],
    ['label' => __('admin.references.event_type.stats_title', ['label' => $type->TE_LIBELLE])],
]"/>

<div class="mx-3 mt-3">
    <p class="text-muted" style="font-size:var(--font-size-sm);"><i class="fas fa-info-circle me-1"></i>{{ __('admin.references.event_type.stats_help') }}</p>

    <x-ob-card :title="__('admin.references.event_type.stats_title', ['label' => $type->TE_LIBELLE])" icon="chart-bar" body-class="p-0">
        @if ($fields === [])
            <p class="text-muted p-3 mb-0">{{ __('admin.references.event_type.stats_empty') }}</p>
        @else
            <form method="POST" action="{{ route('admin.references.event-type.statistics.update', $type->TE_CODE) }}" id="statsForm">
                @csrf @method('PUT')
                <x-ob-form-errors class="m-3"/>
                <table class="table table-sm align-middle mb-0" style="font-size:var(--font-size-sm);">
                    <thead class="table-light">
                        <tr>
                            <th style="width:50px;">{{ __('admin.references.event_type.stats_col_num') }}</th>
                            <th>{{ __('admin.references.event_type.stats_col_label') }}</th>
                            <th title="{{ __('admin.references.event_type.stats_auto_hint') }}">{{ __('admin.references.event_type.stats_col_auto') }} <i class="fas fa-question-circle text-muted"></i></th>
                            <th class="text-center" style="width:150px;">{{ __('admin.references.event_type.stats_col_usage') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($fields as $f)
                            <tr>
                                <td><span class="ob-badge ob-badge-archive">{{ $f->TB_NUM }}</span></td>
                                <td><input type="text" name="fields[{{ $f->TB_NUM }}][label]" value="{{ old('fields.' . $f->TB_NUM . '.label', $f->TB_LIBELLE) }}" class="form-control form-control-sm" maxlength="40" required aria-label="{{ __('admin.references.event_type.stats_col_label') }} {{ $f->TB_NUM }}"></td>
                                <td class="d-flex gap-1">
                                    @foreach (['auto1' => $f->VICTIME_DETAIL, 'auto2' => $f->VICTIME_DETAIL2] as $key => $current)
                                        <select name="fields[{{ $f->TB_NUM }}][{{ $key }}]" class="form-select form-select-sm" aria-label="{{ __('admin.references.event_type.stats_col_auto') }} {{ $f->TB_NUM }}">
                                            <option value="">{{ __('admin.references.event_type.stats_auto_none') }}</option>
                                            @foreach ($sources as $src)
                                                <option value="{{ $src }}" @selected($current === $src)>{{ __('admin.references.event_type.stats_sources.' . $src) }}</option>
                                            @endforeach
                                        </select>
                                    @endforeach
                                </td>
                                <td class="text-center">{{ $usage[$f->TB_NUM] ?? 0 }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </form>
        @endif
        <div class="d-flex flex-wrap gap-2 justify-content-end p-3">
            @if ($fields !== [])
                @php $last = end($fields); @endphp
                <form method="POST" action="{{ route('admin.references.event-type.statistics.destroy', $type->TE_CODE) }}"
                      data-confirm="{{ __('admin.references.event_type.stats_delete_confirm', ['label' => $last->TB_LIBELLE, 'count' => $usage[$last->TB_NUM] ?? 0]) }}">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash me-1"></i>{{ __('admin.references.event_type.stats_delete_last') }}</button>
                </form>
            @endif
            <form method="POST" action="{{ route('admin.references.event-type.statistics.store', $type->TE_CODE) }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-plus me-1"></i>{{ __('admin.references.event_type.stats_add') }}</button>
            </form>
            @if ($fields !== [])
                <button type="submit" form="statsForm" class="btn btn-sm btn-primary"><i class="fas fa-save me-1"></i>{{ __('common.save') }}</button>
            @endif
        </div>
    </x-ob-card>
</div>

@endsection
