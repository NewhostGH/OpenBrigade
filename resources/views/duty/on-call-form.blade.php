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
@extends($obLayout ?? 'layout.app')

@section('title', ($entry ? __('duty.on_call_edit') : __('duty.new_on_call')) . ' | ' . config('app.name'))

@section('content')
@php
    $isEdit = $entry !== null;
    $val = fn (string $field) => old($field, $isEdit ? $entry->$field : ($defaults[$field] ?? null));
    $dt = fn (string $field) => ($v = $val($field)) ? \Carbon\Carbon::parse($v)->format('Y-m-d\TH:i') : '';
@endphp

<x-ob-breadcrumb :items="[
    ['label' => __('duty.breadcrumb_duty'), 'url' => route('duty.index')],
    ['label' => __('duty.title_on_call'), 'url' => route('duty.on-call')],
    ['label' => $isEdit ? __('duty.on_call_edit') : __('duty.new_on_call')],
]"/>

<div class="mx-3 mt-3" style="max-width:820px;">
    <x-ob-card :title="$isEdit ? __('duty.on_call_edit') : __('duty.new_on_call')" icon="user-clock">
        <x-slot:actions>
            <a href="{{ route('duty.on-call') }}" class="btn btn-sm btn-light"><i class="fas fa-arrow-left me-1"></i>{{ __('common.back') }}</a>
        </x-slot:actions>
        <x-ob-form-errors class="mb-3"/>
        @if ($roles->isEmpty())
            <div class="alert alert-warning py-2" style="font-size:var(--font-size-sm);">{{ __('duty.on_call_no_role') }}</div>
        @endif
        <form method="POST" action="{{ $isEdit ? route('duty.on-call.update', $entry->AS_ID) : route('duty.on-call.store') }}">
            @csrf
            @if ($isEdit) @method('PUT') @endif
            <div class="row g-3 mb-3">
                <div class="col-md-6">
                    <label class="form-label" for="GP_ID">{{ __('duty.on_call_role') }} <span class="text-danger">*</span></label>
                    <select class="form-select form-select-sm" id="GP_ID" name="GP_ID" required>
                        <option value="">—</option>
                        @foreach ($roles as $id => $name)
                            <option value="{{ $id }}" @selected((int) $val('GP_ID') === (int) $id)>{{ $name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="S_ID">{{ __('duty.on_call_section') }} <span class="text-danger">*</span></label>
                    <select class="form-select form-select-sm" id="S_ID" name="S_ID" required>
                        @foreach ($sections as $s)
                            <option value="{{ $s->S_ID }}" @selected((int) $val('S_ID') === (int) $s->S_ID)>{{ $s->S_CODE }} - {{ $s->S_DESCRIPTION }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="P_ID">{{ __('duty.on_call_person') }} <span class="text-danger">*</span></label>
                    <select class="form-select form-select-sm" id="P_ID" name="P_ID" required>
                        <option value="">—</option>
                        @foreach ($people as $p)
                            <option value="{{ $p->P_ID }}" @selected((int) $val('P_ID') === (int) $p->P_ID)>{{ mb_strtoupper($p->P_NOM) }} {{ $p->P_PRENOM }} ({{ $p->S_CODE }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="AS_DEBUT">{{ __('duty.on_call_start') }} <span class="text-danger">*</span></label>
                    <input type="datetime-local" class="form-control form-control-sm" id="AS_DEBUT" name="AS_DEBUT" required value="{{ $dt('AS_DEBUT') }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="AS_FIN">{{ __('duty.on_call_end') }} <span class="text-danger">*</span></label>
                    <input type="datetime-local" class="form-control form-control-sm" id="AS_FIN" name="AS_FIN" required value="{{ $dt('AS_FIN') }}">
                </div>
            </div>
            <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1"></i>{{ __('common.save') }}</button>
        </form>
        @if ($isEdit)
            <form method="POST" action="{{ route('duty.on-call.destroy', $entry->AS_ID) }}" class="mt-3" data-confirm="{{ __('duty.on_call_delete_confirm') }}">
                @csrf @method('DELETE')
                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash me-1"></i>{{ __('duty.on_call_delete') }}</button>
            </form>
        @endif
    </x-ob-card>
</div>
@endsection
