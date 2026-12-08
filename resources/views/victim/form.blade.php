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

@section('title', ($victim ? __('victim.title_victim', ['num' => $victim->VI_NUMEROTATION]) : __('victim.new')) . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => $event->E_LIBELLE, 'url' => route('event.show', $event->E_CODE)],
    ['label' => __('victim.title'), 'url' => route('event.show', [$event->E_CODE, 'tab' => 'victims'])],
    ['label' => $victim ? __('victim.title_victim', ['num' => $victim->VI_NUMEROTATION]) : __('victim.new')],
]"/>

@php
    $v = $victim;
    $val = fn (string $field, string $col, $default = null) => old($field, $v->{$col} ?? $default);
    $intervention = (int) old('intervention', $v->EL_ID ?? ($preset['intervention'] ?? 0));
    $cav = (int) old('cav', $v->CAV_ID ?? ($preset['cav'] ?? 0));
    $datePart = fn ($dt) => $dt ? substr((string) $dt, 0, 10) : '';
    $timePart = fn ($dt) => $dt ? substr((string) $dt, 11, 5) : '';
@endphp

@include('victim._bar', ['title' => $v ? __('victim.title_victim', ['num' => $v->VI_NUMEROTATION]) . ($v->VI_NOM ? ' · ' . mb_strtoupper((string) $v->VI_NOM) . ' ' . ucfirst((string) $v->VI_PRENOM) : '') : __('victim.new'), 'icon' => 'user-injured', 'url' => route('event.show', [$event->E_CODE, 'tab' => 'victims'])])

<ul class="nav nav-tabs mx-3 mt-2 noprint">
    @foreach (array_flip(\App\Http\Controllers\VictimController::TABS) as $key => $urlKey)
        @php $label = $key === 'fiche' ? __('victim.sheet') : __('victim.tab_'.$key); @endphp
        <li class="nav-item">
            <a class="nav-link {{ $tab === $key ? 'active' : '' }} {{ ! $v && $key !== 'fiche' ? 'disabled' : '' }}"
               href="{{ $v ? route('victim.edit', [$v->VI_ID, 'tab' => $urlKey]) : '#' }}">{{ $label }}</a>
        </li>
    @endforeach
</ul>

<div class="mx-3 mt-3 mb-3">
    @if ($tab === 'pse' || $tab === 'pssp')
        <x-ob-card :title="__('victim.tab_' . $tab)" icon="notes-medical" body-class="p-0">
            @include('victim._assessment', ['page' => $tab, 'sections' => $tab === 'pse' ? $pse : $pssp])
        </x-ob-card>
    @elseif ($tab === 'documents' && $attachments)
        <div id="documents">@include('attachments._panel', ['attachments' => $attachments])</div>
    @else
        <div class="alert alert-info py-2" style="font-size:var(--font-size-sm);"><i class="fas fa-user-shield me-1"></i>{{ __('victim.cnil') }}</div>
        <form id="victimForm" method="POST" action="{{ $v ? route('victim.update', $v->VI_ID) : route('victim.store', $event->E_CODE) }}">
            @csrf
            @if ($v) @method('PUT') @endif
            <x-ob-form-errors class="mb-3"/>
            <fieldset @disabled(! $canManage)>
                <x-ob-card :title="__('victim.location')" icon="map-marker-alt" body-class="p-3">
                    <div class="row g-2">
                        <div class="col-md-6">
                            <label class="form-label form-label-sm" for="vInter">{{ __('victim.location_intervention') }}</label>
                            <select id="vInter" name="intervention" class="form-select form-select-sm" @disabled((bool) $v)>
                                <option value="0">{{ __('victim.none') }}</option>
                                @foreach ($interventions as $i)
                                    <option value="{{ $i->EL_ID }}" @selected($intervention === (int) $i->EL_ID)>{{ $i->EL_TITLE ?: '#' . $i->EL_ID }} ({{ \Carbon\Carbon::parse($i->EL_DEBUT)->format('d/m H:i') }})</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label form-label-sm" for="vCav">{{ __('victim.location_cav') }}</label>
                            <select id="vCav" name="cav" class="form-select form-select-sm">
                                <option value="0">{{ __('victim.none') }}</option>
                                @foreach ($cavs as $c)
                                    <option value="{{ $c->CAV_ID }}" @selected($cav === (int) $c->CAV_ID)>{{ $c->CAV_NAME }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label form-label-sm" for="vInDate">{{ __('victim.in') }}</label>
                            <input id="vInDate" type="date" name="in_date" class="form-control form-control-sm" value="{{ old('in_date', $datePart($v->CAV_ENTREE ?? null)) }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label form-label-sm" for="vInTime">&nbsp;</label>
                            <input id="vInTime" type="time" name="in_time" class="form-control form-control-sm" value="{{ old('in_time', $timePart($v->CAV_ENTREE ?? null)) }}" aria-label="{{ __('victim.in') }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label form-label-sm" for="vOutDate">{{ __('victim.out') }}</label>
                            <input id="vOutDate" type="date" name="out_date" class="form-control form-control-sm" value="{{ old('out_date', $datePart($v->CAV_SORTIE ?? null)) }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label form-label-sm" for="vOutTime">&nbsp;</label>
                            <input id="vOutTime" type="time" name="out_time" class="form-control form-control-sm" value="{{ old('out_time', $timePart($v->CAV_SORTIE ?? null)) }}" aria-label="{{ __('victim.out') }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label form-label-sm" for="vReason">{{ __('victim.reason') }}</label>
                            <input id="vReason" name="reason" maxlength="50" class="form-control form-control-sm" value="{{ $val('reason', 'CAV_RAISON') }}">
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="form-check">
                                <input type="checkbox" class="form-check-input" name="regulated" value="1" id="vReg" @checked($val('regulated', 'CAV_REGULATED', 0))>
                                <label class="form-check-label" for="vReg">{{ __('victim.regulated') }}</label>
                            </div>
                        </div>
                    </div>
                </x-ob-card>

                <x-ob-card class="mt-3" :title="__('victim.identity')" icon="id-card" body-class="p-3">
                    <div class="row g-2">
                        @if ($v)
                            <div class="col-md-2">
                                <label class="form-label form-label-sm" for="vNum">{{ __('victim.number') }}</label>
                                <input id="vNum" type="number" min="0" name="number" class="form-control form-control-sm" value="{{ $val('number', 'VI_NUMEROTATION') }}">
                            </div>
                        @endif
                        <div class="col-md-{{ $v ? 5 : 6 }}">
                            <label class="form-label form-label-sm" for="vLast">{{ __('victim.last_name') }}</label>
                            <input id="vLast" name="last_name" maxlength="30" class="form-control form-control-sm" value="{{ mb_strtoupper((string) $val('last_name', 'VI_NOM', '')) }}">
                        </div>
                        <div class="col-md-{{ $v ? 5 : 6 }}">
                            <label class="form-label form-label-sm" for="vFirst">{{ __('victim.first_name') }}</label>
                            <input id="vFirst" name="first_name" maxlength="20" class="form-control form-control-sm" value="{{ ucfirst((string) $val('first_name', 'VI_PRENOM', '')) }}">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label form-label-sm" for="vBirth">{{ __('victim.birthdate') }}</label>
                            <input id="vBirth" type="date" name="birthdate" class="form-control form-control-sm" value="{{ $val('birthdate', 'VI_BIRTHDATE') }}">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label form-label-sm" for="vAge">{{ __('victim.age') }}</label>
                            <input id="vAge" type="number" min="0" max="127" name="age" class="form-control form-control-sm" value="{{ $val('age', 'VI_AGE') }}">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label form-label-sm" for="vSex">{{ __('victim.sex') }}</label>
                            <select id="vSex" name="sex" class="form-select form-select-sm">
                                <option value="M" @selected($val('sex', 'VI_SEXE', 'M') === 'M')>{{ __('victim.sex_m') }}</option>
                                <option value="F" @selected($val('sex', 'VI_SEXE', 'M') === 'F')>{{ __('victim.sex_f') }}</option>
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label form-label-sm" for="vCountry">{{ __('victim.country') }}</label>
                            <select id="vCountry" name="country" class="form-select form-select-sm">
                                @foreach ($countries as $id => $name)
                                    <option value="{{ $id }}" @selected((int) $val('country', 'VI_PAYS', 65) === (int) $id)>{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label form-label-sm" for="vAddress">{{ __('victim.address') }}</label>
                            <input id="vAddress" name="address" maxlength="150" class="form-control form-control-sm" value="{{ $val('address', 'VI_ADDRESS') }}">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label form-label-sm" for="vIdent">{{ __('victim.identification') }}</label>
                            <input id="vIdent" name="identification" maxlength="40" class="form-control form-control-sm" value="{{ old('identification', $v->IDENTIFICATION ?? ($preset['identification'] ?? '')) }}">
                        </div>
                    </div>
                </x-ob-card>

                <x-ob-card class="mt-3" :title="__('victim.state')" icon="heartbeat" body-class="p-3">
                    <div class="row g-1">
                        @foreach ($flags as $f)
                            <div class="col-md-4">
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" name="flags[{{ $f }}]" value="1" id="vf{{ $f }}" @checked(old('flags.' . $f, $v->{$f} ?? 0))>
                                    <label class="form-check-label" for="vf{{ $f }}">{{ __('victim.flags.' . $f) }}</label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="row g-2 mt-2">
                        <div class="col-md-5">
                            <label class="form-label form-label-sm" for="vCarrier">{{ __('victim.carrier') }}</label>
                            <select id="vCarrier" name="carrier" class="form-select form-select-sm">
                                @foreach ($carriers as $code => $name)
                                    <option value="{{ $code }}" @selected($val('carrier', 'T_CODE', 'ASS') === $code)>{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-5">
                            <label class="form-label form-label-sm" for="vDest">{{ __('victim.destination') }}</label>
                            <select id="vDest" name="destination" class="form-select form-select-sm">
                                @foreach ($destinations as $code => $name)
                                    <option value="{{ $code }}" @selected($val('destination', 'D_CODE', 'NR') === $code)>{{ $name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label form-label-sm" for="vHosp">{{ __('victim.hospital_time') }}</label>
                            <input id="vHosp" type="time" name="hospital_time" class="form-control form-control-sm" value="{{ old('hospital_time', isset($v->HEURE_HOPITAL) ? substr((string) $v->HEURE_HOPITAL, 0, 5) : '') }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label form-label-sm" for="vComment">{{ __('victim.comment') }}</label>
                            <textarea id="vComment" name="comment" rows="3" maxlength="1000" class="form-control form-control-sm">{{ $val('comment', 'VI_COMMENTAIRE') }}</textarea>
                        </div>
                    </div>
                </x-ob-card>
            </fieldset>
        </form>
    @endif
    @if ($v && $canManage)
        <form id="victimDelete" method="POST" action="{{ route('victim.destroy', $v->VI_ID) }}" hidden data-confirm="{{ __('victim.delete_confirm', ['num' => $v->VI_NUMEROTATION]) }}">
            @csrf @method('DELETE')
        </form>
    @endif
    @if ($canManage)
        @include('victim._foot', [
            'save' => $tab === 'pse' || $tab === 'pssp' ? ($v ? 'victimAssessForm' : null) : ($tab === 'documents' && $attachments ? null : 'victimForm'),
            'delete' => $v ? 'victimDelete' : null,
        ])
    @endif
</div>

@endsection
