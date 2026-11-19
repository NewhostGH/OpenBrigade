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

@section('title', ($cav ? __('victim.cav_edit') : __('victim.cav_new')) . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => $event->E_LIBELLE, 'url' => route('event.show', $event->E_CODE)],
    ['label' => __('victim.title'), 'url' => route('event.show', [$event->E_CODE, 'tab' => 'victims'])],
    ['label' => $cav ? $cav->CAV_NAME : __('victim.cav_new')],
]"/>

@include('victim._bar', ['title' => $cav ? $cav->CAV_NAME : __('victim.cav_new'), 'icon' => 'hospital', 'url' => route('event.show', [$event->E_CODE, 'tab' => 'victims'])])

<div class="mx-3 mt-3">
    <x-ob-card body-class="p-3">
        <form id="cavForm" method="POST" action="{{ $cav ? route('victim.cav.update', [$event->E_CODE, $cav->CAV_ID]) : route('victim.cav.store', $event->E_CODE) }}">
            @csrf
            @if ($cav) @method('PUT') @endif
            <x-ob-form-errors class="mb-3"/>
            <div class="row g-3">
                <div class="col-md-8">
                    <label class="form-label form-label-sm" for="cName">{{ __('victim.cav_name') }} <span class="text-danger">*</span></label>
                    <input id="cName" name="name" maxlength="30" required class="form-control form-control-sm" value="{{ old('name', $cav->CAV_NAME ?? $defaultName) }}">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <div class="form-check">
                        <input type="hidden" name="open" value="0">
                        <input type="checkbox" class="form-check-input" name="open" value="1" id="cOpen" @checked(old('open', $cav->CAV_OUVERT ?? 1))>
                        <label class="form-check-label" for="cOpen">{{ __('victim.cav_open') }}</label>
                    </div>
                </div>
                <div class="col-12">
                    <label class="form-label form-label-sm" for="cAddress">{{ __('victim.cav_address') }}</label>
                    <input id="cAddress" name="address" maxlength="300" class="form-control form-control-sm" value="{{ old('address', $cav->CAV_ADDRESS ?? '') }}">
                </div>
                <div class="col-12">
                    <label class="form-label form-label-sm" for="cResp">{{ __('victim.cav_responsable') }}</label>
                    <select id="cResp" name="responsable" class="form-select form-select-sm">
                        <option value="">{{ __('victim.none') }}</option>
                        @foreach ($staff as $p)
                            <option value="{{ $p->P_ID }}" @selected((int) old('responsable', $cav->CAV_RESPONSABLE ?? 0) === (int) $p->P_ID)>{{ mb_strtoupper($p->P_NOM) }} {{ $p->P_PRENOM }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12">
                    <label class="form-label form-label-sm" for="cComment">{{ __('victim.cav_comment') }}</label>
                    <textarea id="cComment" name="comment" rows="3" maxlength="500" class="form-control form-control-sm">{{ old('comment', $cav->CAV_COMMENTAIRE ?? '') }}</textarea>
                </div>
            </div>
        </form>
        @if ($cav)
            <form id="cavDelete" method="POST" action="{{ route('victim.cav.destroy', [$event->E_CODE, $cav->CAV_ID]) }}" hidden data-confirm="{{ __('victim.cav_delete_confirm', ['name' => $cav->CAV_NAME]) }}">
                @csrf @method('DELETE')
            </form>
        @endif
        @include('victim._foot', ['save' => 'cavForm', 'delete' => $cav ? 'cavDelete' : null])
    </x-ob-card>
</div>

@endsection
