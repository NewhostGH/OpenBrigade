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

@section('title', __('replacement.detail') . ' | ' . config('app.name'))

@section('content')
@php
    $name = fn ($pid) => isset($people[$pid]) ? $people[$pid]->P_PRENOM.' '.mb_strtoupper($people[$pid]->P_NOM) : '';
    $at = fn ($d) => $d ? \Carbon\Carbon::parse($d)->format('d/m/Y H:i') : '';
    $badge = ['pending' => 'ob-badge-int', 'accepted' => 'ob-badge-int', 'approved' => 'ob-badge-actif', 'rejected' => 'ob-badge-bloqued'][$status];
@endphp

<x-ob-breadcrumb :items="[
    ['label' => __('replacement.breadcrumb'), 'url' => route('replacement.index')],
    ['label' => __('replacement.detail')],
]"/>

<div class="mx-3 mt-3" style="max-width:860px;">
    <x-ob-card :title="__('replacement.detail')" icon="exchange-alt">
        <x-slot:actions>
            <a href="{{ route('replacement.index') }}" class="btn btn-sm btn-light"><i class="fas fa-arrow-left me-1"></i>{{ __('common.back') }}</a>
        </x-slot:actions>
        <x-ob-form-errors class="mb-3"/>

        <dl class="row mb-3" style="font-size:var(--font-size-sm);">
            <dt class="col-sm-4">{{ __('replacement.activity') }}</dt>
            <dd class="col-sm-8"><a href="{{ route('event.show', $event->E_CODE) }}">{{ $event->E_LIBELLE }}</a></dd>
            <dt class="col-sm-4">{{ __('replacement.period') }}</dt>
            <dd class="col-sm-8">{{ $period }}</dd>
            <dt class="col-sm-4">{{ __('replacement.replaced') }}</dt>
            <dd class="col-sm-8">{{ $name($r->REPLACED) }}</dd>
            <dt class="col-sm-4">{{ __('replacement.substitute') }}</dt>
            <dd class="col-sm-8">{{ $r->SUBSTITUTE ? $name($r->SUBSTITUTE) : __('replacement.substitute_none') }}</dd>
            <dt class="col-sm-4">{{ __('replacement.col_status') }}</dt>
            <dd class="col-sm-8"><span class="ob-badge {{ $badge }}">{{ __('replacement.status.'.$status) }}</span></dd>
        </dl>
        <ul class="list-unstyled text-muted mb-3" style="font-size:var(--font-size-xs);">
            <li>{{ __('replacement.requested_by', ['date' => $at($r->REQUEST_DATE), 'name' => $name($r->REQUEST_BY)]) }}</li>
            @if ($r->ACCEPT_DATE)<li>{{ __('replacement.accepted_by', ['date' => $at($r->ACCEPT_DATE), 'name' => $name($r->ACCEPT_BY)]) }}</li>@endif
            @if ($r->APPROVED_DATE)<li>{{ __('replacement.approved_by', ['date' => $at($r->APPROVED_DATE), 'name' => $name($r->APPROVED_BY)]) }}</li>@endif
            @if ($r->REJECT_DATE)<li>{{ __('replacement.rejected_by', ['date' => $at($r->REJECT_DATE), 'name' => $name($r->REJECT_BY)]) }}</li>@endif
        </ul>

        @if (in_array('update', $actions, true))
            <form method="POST" action="{{ route('replacement.act', [$r->R_ID, 'update']) }}" class="row g-2 align-items-end mb-3">
                @csrf
                <div class="col-md-6">
                    <label class="form-label" for="substitute">{{ __('replacement.substitute') }}</label>
                    <select class="form-select form-select-sm" id="substitute" name="substitute">
                        <option value="">{{ __('replacement.substitute_none') }}</option>
                        @foreach ($candidates as $c)
                            <option value="{{ $c->P_ID }}" @selected((int) $r->SUBSTITUTE === (int) $c->P_ID)>{{ mb_strtoupper($c->P_NOM) }} {{ $c->P_PRENOM }}</option>
                        @endforeach
                        @if ($r->SUBSTITUTE && ! $candidates->contains('P_ID', (int) $r->SUBSTITUTE))
                            <option value="{{ $r->SUBSTITUTE }}" selected>{{ $name($r->SUBSTITUTE) }}</option>
                        @endif
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="period">{{ __('replacement.period') }}</label>
                    <select class="form-select form-select-sm" id="period" name="period">
                        <option value="0">{{ __('replacement.period_whole') }}</option>
                        @if ($shifts->count() > 1)
                            @foreach ($shifts as $h)
                                <option value="{{ $h->EH_ID }}" @selected((int) $r->EH_ID === (int) $h->EH_ID)>{{ app(\App\Services\ReplacementService::class)->shiftLabel($h) }}</option>
                            @endforeach
                        @endif
                    </select>
                </div>
                <div class="col-md-2"><button type="submit" class="btn btn-sm btn-outline-primary w-100">{{ __('replacement.action.update') }}</button></div>
            </form>
        @endif

        <div class="d-flex flex-wrap gap-2">
            @foreach (['accept' => 'btn-success', 'refuse' => 'btn-outline-secondary', 'approve' => 'btn-success', 'reject' => 'btn-outline-danger', 'delete' => 'btn-outline-danger'] as $action => $class)
                @if (in_array($action, $actions, true))
                    <form method="POST" action="{{ route('replacement.act', [$r->R_ID, $action]) }}" @if (__('replacement.confirm.'.$action) !== 'replacement.confirm.'.$action) data-confirm="{{ __('replacement.confirm.'.$action) }}" @endif>
                        @csrf
                        <button type="submit" class="btn btn-sm {{ $class }}">{{ __('replacement.action.'.$action) }}</button>
                    </form>
                @endif
            @endforeach
        </div>
    </x-ob-card>
</div>
@endsection
