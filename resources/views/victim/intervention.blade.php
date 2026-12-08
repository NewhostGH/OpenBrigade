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

@section('title', ($intervention ? $intervention->EL_TITLE : __('victim.intervention_new')) . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => $event->E_LIBELLE, 'url' => route('event.show', $event->E_CODE)],
    ['label' => __('victim.title'), 'url' => route('event.show', [$event->E_CODE, 'tab' => 'victims'])],
    ['label' => $intervention ? ($intervention->EL_TITLE ?: __('victim.intervention')) : __('victim.intervention_new')],
]"/>

@include('victim._bar', ['title' => $intervention ? ($intervention->EL_TITLE ?: __('victim.intervention')) : __('victim.intervention_new'), 'icon' => 'ambulance', 'url' => route('event.show', [$event->E_CODE, 'tab' => 'victims'])])

@php
    $dt = fn ($v) => $v ? \Carbon\Carbon::parse($v)->format('Y-m-d\TH:i') : '';
@endphp
<div class="row g-3 mx-2 mt-2">
    <div class="{{ $intervention ? 'col-lg-7' : 'col-12' }}">
        <x-ob-card body-class="p-3">
            <form id="interventionForm" method="POST" action="{{ $intervention ? route('victim.intervention.update', [$event->E_CODE, $intervention->EL_ID]) : route('victim.intervention.store', $event->E_CODE) }}">
                @csrf
                @if ($intervention) @method('PUT') @endif
                <x-ob-form-errors class="mb-3"/>
                <fieldset @disabled(! $canManage)>
                    <div class="row g-2">
                        <div class="col-12">
                            <label class="form-label form-label-sm" for="iTitle">{{ __('victim.intervention_title') }} <span class="text-danger">*</span></label>
                            <input id="iTitle" name="title" maxlength="50" required class="form-control form-control-sm" value="{{ old('title', $intervention->EL_TITLE ?? '') }}">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label form-label-sm" for="iStart">{{ __('victim.intervention_start') }} <span class="text-danger">*</span></label>
                            <input id="iStart" type="datetime-local" name="start" required class="form-control form-control-sm" value="{{ old('start', $dt($intervention->EL_DEBUT ?? now())) }}">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label form-label-sm" for="iSll">{{ __('victim.intervention_on_site') }}</label>
                            <input id="iSll" type="time" name="on_site" class="form-control form-control-sm" value="{{ old('on_site', isset($intervention->EL_SLL) ? substr((string) $intervention->EL_SLL, 0, 5) : '') }}">
                        </div>
                        <div class="col-md-5">
                            <label class="form-label form-label-sm" for="iEnd">{{ __('victim.intervention_end') }}</label>
                            <input id="iEnd" type="datetime-local" name="end" class="form-control form-control-sm" value="{{ old('end', $dt($intervention->EL_FIN ?? null)) }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label form-label-sm" for="iAddress">{{ __('victim.intervention_address') }}</label>
                            <input id="iAddress" name="address" maxlength="150" class="form-control form-control-sm" value="{{ old('address', $intervention->EL_ADDRESS ?? '') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label form-label-sm" for="iOrigin">{{ __('victim.intervention_origin') }}</label>
                            <input id="iOrigin" name="origin" maxlength="50" class="form-control form-control-sm" value="{{ old('origin', $intervention->EL_ORIGINE ?? '') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label form-label-sm" for="iRecipient">{{ __('victim.intervention_recipient') }}</label>
                            <input id="iRecipient" name="recipient" maxlength="50" class="form-control form-control-sm" value="{{ old('recipient', $intervention->EL_DESTINATAIRE ?? '') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label form-label-sm" for="iResp">{{ __('victim.intervention_responsable') }}</label>
                            <select id="iResp" name="responsable" class="form-select form-select-sm">
                                <option value="">{{ __('victim.none') }}</option>
                                @foreach ($staff as $p)
                                    <option value="{{ $p->P_ID }}" @selected((int) old('responsable', $intervention->EL_RESPONSABLE ?? 0) === (int) $p->P_ID)>{{ mb_strtoupper($p->P_NOM) }} {{ $p->P_PRENOM }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6 d-flex align-items-end gap-3">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" name="important" value="1" id="iImp" @checked(old('important', $intervention->EL_IMPORTANT ?? 0))>
                                <label class="form-check-label" for="iImp">{{ __('victim.intervention_important') }}</label>
                            </div>
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" name="print" value="1" id="iPrint" @checked(old('print', $intervention->EL_IMPRIMER ?? 1))>
                                <label class="form-check-label" for="iPrint">{{ __('victim.intervention_print') }}</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <span class="form-label form-label-sm d-block">{{ __('victim.intervention_teams') }}</span>
                            @forelse ($teams as $t)
                                <div class="form-check form-check-inline">
                                    <input type="checkbox" class="form-check-input" name="teams[]" value="{{ $t->EE_ID }}" id="iTeam{{ $t->EE_ID }}" @checked($t->engaged)>
                                    <label class="form-check-label" for="iTeam{{ $t->EE_ID }}">{{ $t->EE_NAME }}</label>
                                </div>
                            @empty
                                <span class="text-muted">{{ __('victim.no_teams') }}</span>
                            @endforelse
                        </div>
                        <div class="col-12">
                            <label class="form-label form-label-sm" for="iComment">{{ __('victim.intervention_comment') }}</label>
                            <textarea id="iComment" name="comment" rows="5" maxlength="3000" class="form-control form-control-sm">{{ old('comment', $intervention->EL_COMMENTAIRE ?? '') }}</textarea>
                        </div>
                    </div>
                </fieldset>
            </form>
            @if ($intervention && $canManage)
                <form id="interventionDelete" method="POST" action="{{ route('victim.intervention.destroy', [$event->E_CODE, $intervention->EL_ID]) }}" hidden data-confirm="{{ __('victim.intervention_delete_confirm') }}">
                    @csrf @method('DELETE')
                </form>
            @endif
            @if ($canManage)
                @include('victim._foot', ['save' => 'interventionForm', 'delete' => $intervention ? 'interventionDelete' : null])
            @endif
        </x-ob-card>
    </div>
    @if ($intervention)
        <div class="col-lg-5">
            <x-ob-card :title="__('victim.intervention_victims')" icon="user-injured" body-class="p-0">
                <ul class="list-group list-group-flush" style="font-size:var(--font-size-sm);">
                    @forelse ($victims as $v)
                        <li class="list-group-item"><a href="{{ route('victim.edit', $v->VI_ID) }}">V{{ $v->VI_NUMEROTATION }} · {{ mb_strtoupper((string) $v->VI_NOM) }} {{ ucfirst((string) $v->VI_PRENOM) }}</a>
                            @foreach (\App\Services\VictimService::FLAGS as $f)
                                @if ((int) $v->{$f} === 1)<span class="ob-badge ob-badge-archive ms-1">{{ __('victim.flags.' . $f) }}</span>@endif
                            @endforeach
                        </li>
                    @empty
                        <li class="list-group-item text-muted">{{ __('victim.empty') }}</li>
                    @endforelse
                </ul>
                @if ($canManage)
                    <div class="p-2 text-end">
                        <a href="{{ route('event.show', [$event->E_CODE, 'tab' => 'victims', 'modal' => 'add', 'intervention' => $intervention->EL_ID]) }}" class="btn btn-sm btn-success"><i class="fas fa-plus me-1"></i>{{ __('victim.add') }}</a>
                    </div>
                @endif
            </x-ob-card>
        </div>
    @endif
</div>

@endsection
