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

@section('title', ($company ? __('company.edit_title', ['name' => $company->C_NAME]) : __('company.new')) . ' | ' . config('app.name'))

@section('content')
@php
    $isEdit = $company !== null;
    $val = fn (string $field, $default = null) => old($field, $isEdit ? ($company->$field ?? $default) : $default);
    $locked = $editable ? '' : 'disabled';
@endphp

<x-ob-breadcrumb :items="[
    ['label' => __('company.breadcrumb'), 'url' => route('company.index')],
    ['label' => $isEdit ? $company->C_NAME : __('company.new')],
]"/>

<div class="mx-3 mt-3">
    <div class="row g-3">
        <div class="{{ $roles !== [] ? 'col-xl-8' : 'col-12' }}">
            <x-ob-card :title="$isEdit ? __('company.edit_title', ['name' => $company->C_NAME]) : __('company.new')" icon="building">
                <x-slot:actions>
                    <a href="{{ route('company.index') }}" class="btn btn-sm btn-light"><i class="fas fa-arrow-left me-1"></i>{{ __('common.back') }}</a>
                </x-slot:actions>
                <x-ob-form-errors class="mb-3"/>
                @if ($isEdit && (int) $company->C_ID === 0)
                    <div class="alert alert-info py-2" style="font-size:var(--font-size-sm);"><i class="fas fa-info-circle me-1"></i>{{ __('company.private_person') }}</div>
                @elseif (! $editable)
                    <div class="alert alert-info py-2" style="font-size:var(--font-size-sm);"><i class="fas fa-lock me-1"></i>{{ __('company.read_only') }}</div>
                @endif

                <form method="POST" action="{{ $isEdit ? route('company.update', $company->C_ID) : route('company.store') }}">
                    @csrf
                    @if ($isEdit) @method('PUT') @endif
                    <fieldset {{ $locked }}>
                        <p class="ob-form-label"><i class="fas fa-tag me-1"></i>{{ __('company.section_identity') }}</p>
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label" for="C_NAME">{{ __('company.field_name') }} <span class="text-danger">*</span></label>
                                <input type="text" class="form-control form-control-sm" id="C_NAME" name="C_NAME" maxlength="50" required value="{{ $val('C_NAME') }}">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="TC_CODE">{{ __('company.field_type') }} <span class="text-danger">*</span></label>
                                <select class="form-select form-select-sm" id="TC_CODE" name="TC_CODE" required>
                                    @foreach ($types as $code => $label)
                                        <option value="{{ $code }}" @selected((string) $val('TC_CODE') === (string) $code)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="C_SIRET">{{ __('company.field_siret') }}</label>
                                <input type="text" class="form-control form-control-sm" id="C_SIRET" name="C_SIRET" maxlength="20" inputmode="numeric" value="{{ $val('C_SIRET') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="S_ID">{{ __('company.field_section') }} <span class="text-danger">*</span></label>
                                <select class="form-select form-select-sm" id="S_ID" name="S_ID" required>
                                    @foreach ($sections as $s)
                                        <option value="{{ $s->S_ID }}" @selected((int) $val('S_ID') === (int) $s->S_ID)>{{ (int) $s->S_ID === 0 ? __('company.field_section_all') : \App\Support\Typography::join($s->S_CODE, $s->S_DESCRIPTION) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="C_PARENT">{{ __('company.field_parent') }}</label>
                                <select class="form-select form-select-sm" id="C_PARENT" name="C_PARENT">
                                    <option value="">{{ __('company.field_none') }}</option>
                                    @foreach ($parents as $pid => $pname)
                                        <option value="{{ $pid }}" @selected((int) $val('C_PARENT') === (int) $pid)>{{ $pname }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="C_DESCRIPTION">{{ __('company.field_description') }}</label>
                                <input type="text" class="form-control form-control-sm" id="C_DESCRIPTION" name="C_DESCRIPTION" maxlength="80" value="{{ $val('C_DESCRIPTION') }}">
                            </div>
                        </div>

                        <p class="ob-form-label"><i class="fas fa-address-book me-1"></i>{{ __('company.section_contact') }}</p>
                        <div class="row g-3 mb-4">
                            <div class="col-12">
                                <label class="form-label" for="C_ADDRESS">{{ __('company.field_address') }}</label>
                                <textarea class="form-control form-control-sm" id="C_ADDRESS" name="C_ADDRESS" rows="2" maxlength="150">{{ $val('C_ADDRESS') }}</textarea>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label" for="C_ZIP_CODE">{{ __('company.field_zip') }}</label>
                                <input type="text" class="form-control form-control-sm" id="C_ZIP_CODE" name="C_ZIP_CODE" data-postal-code data-postal-city="#C_CITY" autocomplete="off" maxlength="10" value="{{ $val('C_ZIP_CODE') }}">
                            </div>
                            <div class="col-md-5">
                                <label class="form-label" for="C_CITY">{{ __('company.field_city') }}</label>
                                <input type="text" class="form-control form-control-sm" id="C_CITY" name="C_CITY" maxlength="30" value="{{ $val('C_CITY') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="C_CONTACT_NAME">{{ __('company.field_contact') }}</label>
                                <input type="text" class="form-control form-control-sm" id="C_CONTACT_NAME" name="C_CONTACT_NAME" maxlength="50" value="{{ $val('C_CONTACT_NAME') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="C_PHONE">{{ __('company.field_phone') }}</label>
                                <input type="tel" class="form-control form-control-sm" id="C_PHONE" name="C_PHONE" maxlength="30" value="{{ $val('C_PHONE') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="C_FAX">{{ __('company.field_fax') }}</label>
                                <input type="tel" class="form-control form-control-sm" id="C_FAX" name="C_FAX" maxlength="20" value="{{ $val('C_FAX') }}">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label" for="C_EMAIL">{{ __('company.field_email') }}</label>
                                <input type="email" class="form-control form-control-sm" id="C_EMAIL" name="C_EMAIL" maxlength="60" value="{{ $val('C_EMAIL') }}">
                            </div>
                        </div>
                    </fieldset>
                    @if ($editable)
                        <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1"></i>{{ __('common.save') }}</button>
                    @endif
                </form>

                @if ($canDelete)
                    <form method="POST" action="{{ route('company.destroy', $company->C_ID) }}" class="mt-3" data-confirm="{{ __('company.delete_confirm') }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash me-1"></i>{{ __('company.delete') }}</button>
                    </form>
                @endif
            </x-ob-card>
        </div>

        @if ($roles !== [])
            <div class="col-xl-4">
                <x-ob-card :title="__('company.roles')" icon="user-tie">
                    <p class="text-muted" style="font-size:var(--font-size-xs);">{{ __('company.roles_hint') }}</p>
                    <form method="POST" action="{{ route('company.roles', $company->C_ID) }}">
                        @csrf @method('PUT')
                        <fieldset @disabled(! $canRoles)>
                            @foreach ($roles as $r)
                                <div class="mb-2">
                                    <label class="form-label form-label-sm" for="role_{{ $r['code'] }}">{{ $r['label'] }}</label>
                                    <select class="form-select form-select-sm" id="role_{{ $r['code'] }}" name="roles[{{ $r['code'] }}]">
                                        <option value="">{{ __('company.field_none') }}</option>
                                        @if (! $canRoles && $r['person'])
                                            @php $holder = DB::table('pompier')->where('P_ID', $r['person'])->first(['P_NOM', 'P_PRENOM']); @endphp
                                            <option selected>{{ $holder ? mb_strtoupper($holder->P_NOM).' '.$holder->P_PRENOM : '' }}</option>
                                        @endif
                                        @foreach ($candidates as $p)
                                            <option value="{{ $p->P_ID }}" @selected($r['person'] === (int) $p->P_ID)>{{ mb_strtoupper($p->P_NOM) }} {{ $p->P_PRENOM }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endforeach
                        </fieldset>
                        @if ($canRoles)
                            <button type="submit" class="btn btn-sm btn-outline-primary"><i class="fas fa-save me-1"></i>{{ __('company.roles_save') }}</button>
                        @endif
                    </form>
                </x-ob-card>
            </div>
        @endif
    </div>
</div>
@endsection

@push('scripts')
@vite('resources/js/ob-postal-code.js')
@endpush
