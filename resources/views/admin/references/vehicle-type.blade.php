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

@section('title', __('admin.references.vehicle_type.title') . ' | ' . config('app.name'))

@section('content')

<x-ob-ref-crud id="vtTable"
    :title="__('admin.references.vehicle_type.title')"
    :parent="[['label' => __('admin.administration')], ['label' => __('admin.references.title'), 'url' => route('admin.references')]]"
    :rows="$items"
    :columns="[
        ['key' => 'icon', 'label' => __('admin.references.vehicle_type.col_icon'), 'type' => 'html', 'value' => fn ($i) => '<i class=\''.\App\Support\VehicleTypeIcon::for($i->TV_CODE).' fa-lg\' aria-hidden=\'true\'></i>', 'exportable' => false],
        ['key' => 'code', 'label' => __('admin.references.col_code'), 'type' => 'text', 'value' => fn ($i) => $i->TV_CODE],
        ['key' => 'label', 'label' => __('admin.references.col_label'), 'type' => 'text', 'value' => fn ($i) => $i->TV_LIBELLE],
        ['key' => 'usage', 'label' => __('admin.references.vehicle_type.col_usage'), 'type' => 'text', 'value' => fn ($i) => $i->TV_USAGE ?: __('admin.references.vehicle_type.no_usage')],
        ['key' => 'roles', 'label' => __('admin.references.vehicle_roles_title'), 'type' => 'text', 'value' => fn ($i) => ($roles[$i->TV_CODE] ?? collect())->pluck('ROLE_NAME')->implode(', ')],
        ['key' => 'default', 'label' => __('admin.references.vehicle_type.col_default'), 'type' => 'text', 'value' => fn ($i) => $i->TV_NB ?? 0],
    ]"
    :fields="[
        ['name' => 'TV_CODE', 'label' => __('admin.references.col_code'), 'maxlength' => 10, 'required' => true, 'create_only' => true, 'placeholder' => 'VSAV'],
        ['name' => 'TV_LIBELLE', 'label' => __('admin.references.col_label'), 'maxlength' => 60, 'required' => true],
        ['name' => 'TV_USAGE', 'label' => __('admin.references.vehicle_type.label_usage'), 'maxlength' => 12, 'required' => true, 'placeholder' => 'SECOURS'],
        ['name' => 'TV_NB', 'label' => __('admin.references.vehicle_type.label_nb'), 'type' => 'number', 'min' => 0, 'default' => 0],
    ]"
    :store-url="route('admin.references.vehicle-type.store')"
    :update-url="fn ($i) => route('admin.references.vehicle-type.update', $i->TV_CODE)"
    :destroy-url="fn ($i) => route('admin.references.vehicle-type.destroy', $i->TV_CODE)"
    :values="fn ($i) => ['TV_LIBELLE' => $i->TV_LIBELLE, 'TV_USAGE' => $i->TV_USAGE, 'TV_NB' => $i->TV_NB ?? 0]"
    :edit-link="['label' => __('admin.references.vehicle_roles_title'), 'icon' => 'user-astronaut', 'target' => fn ($i) => '#roles-'.$i->TV_CODE]"
    :confirm="fn ($i) => __('admin.references.vehicle_type.delete_confirm', ['code' => $i->TV_CODE])"
    :labels="['new' => __('admin.references.vehicle_type.new_title'), 'empty' => __('admin.references.vehicle_type.empty')]"/>

@foreach($items as $item)
    @php $typeRoles = $roles[$item->TV_CODE] ?? collect(); @endphp
    <div class="modal fade" id="roles-{{ $item->TV_CODE }}" tabindex="-1" aria-hidden="true" data-ob-url="modal=edit-roles&item={{ $item->TV_CODE }}">
        <div class="modal-dialog">
            <form method="POST" action="{{ route('admin.references.vehicle-type.roles', $item->TV_CODE) }}" class="modal-content">
                @csrf @method('PUT')
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-user-astronaut me-2" aria-hidden="true"></i>{{ __('admin.references.vehicle_roles_title') }} · {{ $item->TV_CODE }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted" style="font-size:var(--font-size-sm);">{{ __('admin.references.vehicle_roles_hint') }}</p>
                    @for ($i = 0; $i < max(4, $typeRoles->count() + 2); $i++)
                        @php $r = $typeRoles->values()[$i] ?? null; @endphp
                        <div class="d-flex gap-2 mb-2">
                            <input type="text" name="roles[{{ $i }}][name]" value="{{ $r->ROLE_NAME ?? '' }}" maxlength="40" class="form-control form-control-sm"
                                   placeholder="{{ __('admin.references.vehicle_roles_name') }}" aria-label="{{ __('admin.references.vehicle_roles_name') }}">
                            <select name="roles[{{ $i }}][ps]" class="form-select form-select-sm" aria-label="{{ __('admin.references.vehicle_roles_competence') }}">
                                <option value="0">{{ __('admin.references.vehicle_roles_any') }}</option>
                                @foreach ($postes as $family => $list)
                                    <optgroup label="{{ $family }}">
                                        @foreach ($list as $p)
                                            <option value="{{ $p->PS_ID }}" @selected($r && (int) $r->PS_ID === (int) $p->PS_ID)>{{ $p->TYPE }} - {{ $p->DESCRIPTION }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                        </div>
                    @endfor
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-save me-1" aria-hidden="true"></i>{{ __('common.save') }}</button>
                </div>
            </form>
        </div>
    </div>
@endforeach

@endsection
