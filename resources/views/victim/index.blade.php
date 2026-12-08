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

@section('title', __('victim.title') . ' : ' . $event->E_LIBELLE . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('event.title'), 'url' => route('event.index')],
    ['label' => $event->E_LIBELLE, 'url' => route('event.show', $event->E_CODE)],
    ['label' => __('victim.title')],
]"/>

<div class="mx-3 mt-3">
    {{-- Filters --}}
    <form method="GET" class="d-flex flex-wrap gap-3 align-items-end mb-3 noprint">
        <div>
            <label class="form-label form-label-sm" for="vScope">{{ __('victim.scope') }}</label>
            <select id="vScope" name="scope" class="form-select form-select-sm" onchange="this.form.submit()">
                <option value="all" @selected($filters['scope'] === 'all')>{{ __('victim.scope_all') }}</option>
                <option value="intervention" @selected($filters['scope'] === 'intervention')>{{ __('victim.scope_intervention') }}</option>
                <option value="cav" @selected($filters['scope'] === 'cav')>{{ __('victim.scope_cav') }}</option>
                @foreach ($cavs as $c)
                    <option value="{{ $c->CAV_ID }}" @selected($filters['scope'] === (string) $c->CAV_ID)>{{ $c->CAV_NAME }}{{ (int) $c->CAV_OUVERT === 0 ? __('victim.closed_suffix') : '' }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-check">
            <input type="checkbox" class="form-check-input" name="in_progress" value="1" id="vProgress" @checked($filters['in_progress']) onchange="this.form.submit()">
            <label class="form-check-label" for="vProgress">{{ __('victim.in_progress') }}</label>
        </div>
        <div class="form-check">
            <input type="checkbox" class="form-check-input" name="to_regulate" value="1" id="vRegulate" @checked($filters['to_regulate']) onchange="this.form.submit()">
            <label class="form-check-label" for="vRegulate">{{ __('victim.to_regulate') }}</label>
        </div>
        <input type="hidden" name="order" value="{{ $filters['order'] }}">
        @if ($canManage)
            <div class="ms-auto d-flex gap-2">
                <a href="{{ route('event.show', [$event->E_CODE, 'tab' => 'victims', 'modal' => 'add']) }}" class="btn btn-sm btn-success"><i class="fas fa-plus me-1"></i>{{ __('victim.add') }}</a>
                <a href="{{ route('victim.scan', $event->E_CODE) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-qrcode me-1"></i>{{ __('victim.scan') }}</a>
            </div>
        @endif
    </form>

    <p class="mb-2"><span class="ob-badge ob-badge-archive">{{ trans_choice('victim.count', $victims->count(), ['count' => $victims->count()]) }}</span></p>
    @if ($toRegulate > 0)
        <div class="alert alert-danger py-2">{{ trans_choice('victim.to_regulate_alert', $toRegulate, ['count' => $toRegulate]) }}</div>
    @endif

    @php
        $dash = fn (?string $d) => $d ? \Carbon\Carbon::parse($d)->format('d/m H:i') : '';
        $columns = [
            ['key' => 'number', 'label' => __('victim.col_number'), 'sortField' => 'VI_NUMEROTATION', 'alwaysVisible' => true, 'cardShow' => true, 'type' => 'html',
                'value' => fn ($v) => '<a href="' . e(route('victim.edit', $v->VI_ID)) . '" class="fw-semibold">V' . e($v->VI_NUMEROTATION) . '</a>'
                    . ($v->IDENTIFICATION ? ' <i class="fas fa-hashtag text-muted" title="' . e($v->IDENTIFICATION) . '"></i>' : '')],
            ['key' => 'place', 'label' => __('victim.col_place'), 'sortField' => 'place', 'cardShow' => true,
                'value' => fn ($v) => (int) $v->CAV_ID > 0 ? $v->CAV_NAME : ($v->EL_TITLE ?: __('victim.on_intervention'))],
            ['key' => 'in', 'label' => __('victim.col_in'), 'sortField' => 'CAV_ENTREE', 'value' => fn ($v) => $dash((int) $v->CAV_ID > 0 ? $v->CAV_ENTREE : $v->EL_DEBUT)],
            ['key' => 'out', 'label' => __('victim.col_out'), 'sortField' => 'CAV_SORTIE', 'value' => fn ($v) => $dash((int) $v->CAV_ID > 0 ? $v->CAV_SORTIE : $v->EL_FIN)],
            ['key' => 'identity', 'label' => __('victim.col_identity'), 'sortField' => 'VI_NOM', 'cardShow' => true,
                'value' => fn ($v) => trim(mb_strtoupper((string) $v->VI_NOM) . ' ' . ucfirst((string) $v->VI_PRENOM))],
            ['key' => 'age', 'label' => __('victim.col_age'), 'sortField' => 'VI_AGE', 'value' => fn ($v) => $v->VI_AGE],
            ['key' => 'sex', 'label' => __('victim.col_sex'), 'value' => fn ($v) => $v->VI_SEXE],
            ['key' => 'country', 'label' => __('victim.col_country'), 'value' => fn ($v) => $v->PAYS],
        ];
        foreach (__('victim.flags_short') as $f => $short) {
            $columns[] = ['key' => strtolower($f), 'label' => $short, 'sortField' => $f, 'type' => 'html',
                'value' => fn ($v) => (int) $v->{$f} === 1
                    ? '<i class="fas fa-check" title="' . e(__('victim.flags.' . $f) . ($f === 'VI_TRANSPORT' ? ' : ' . $v->D_NAME . ' / ' . $v->T_NAME : '')) . '"></i><span class="visually-hidden">' . e(__('victim.flags.' . $f)) . '</span>'
                    : ''];
        }
        $columns[] = ['key' => 'regulated', 'label' => __('victim.col_regulated'), 'sortField' => 'CAV_REGULATED', 'type' => 'html',
            'value' => fn ($v) => (int) $v->CAV_ID > 0
                ? ((int) $v->CAV_REGULATED === 1
                    ? '<i class="fas fa-check-circle text-success" aria-hidden="true"></i><span class="visually-hidden">' . e(__('victim.col_regulated')) . '</span>'
                    : '<i class="fas fa-exclamation-triangle text-warning" aria-hidden="true"></i><span class="visually-hidden">' . e(__('victim.to_regulate')) . '</span>')
                : ''];

        $cavUrl = str_replace('__ID__', '{CAV_ID}', route('event.show', [$event->E_CODE, 'tab' => 'victims', 'modal' => 'edit-reception-centre', 'item' => '__ID__']));
        $cavRows = $cavs->map(function ($c) use ($victims) {
            $c->victim_count = $victims->where('CAV_ID', $c->CAV_ID)->count();

            return $c;
        });
        $cavColumns = [
            ['key' => 'name', 'label' => __('victim.cav_col_name'), 'alwaysVisible' => true, 'cardShow' => true, 'type' => 'html',
                'value' => fn ($c) => '<i class="fas fa-hospital me-1 ' . ((int) $c->CAV_OUVERT === 1 ? 'text-success' : 'text-muted') . '" aria-hidden="true"></i>' . e($c->CAV_NAME)
                    . ((int) $c->CAV_OUVERT === 0 ? ' <span class="ob-badge ob-badge-archive ms-1">' . e(__('victim.cav_closed')) . '</span>' : '')],
            ['key' => 'victims', 'label' => __('victim.cav_col_victims'), 'cardShow' => true, 'type' => 'html',
                'value' => fn ($c) => '<a href="' . e(route('event.show', [$event->E_CODE, 'tab' => 'victims', 'scope' => $c->CAV_ID])) . '">' . e(trans_choice('victim.cav_victims', $c->victim_count, ['count' => $c->victim_count])) . '</a>'],
        ];
        $interventionUrl = str_replace('__ID__', '{EL_ID}', route('event.show', [$event->E_CODE, 'tab' => 'victims', 'modal' => 'edit-intervention', 'item' => '__ID__']));
        $interventionColumns = [
            ['key' => 'title', 'label' => __('victim.intervention_col_title'), 'alwaysVisible' => true, 'cardShow' => true,
                'value' => fn ($i) => $i->EL_TITLE ?: '#' . $i->EL_ID],
            ['key' => 'start', 'label' => __('victim.intervention_col_start'), 'cardShow' => true,
                'value' => fn ($i) => $dash($i->EL_DEBUT)],
        ];
    @endphp

    <x-ob-commandbar table-id="victimTable" :total="$victims->count()" :total-label="__('victim.title')" :show-sel-count="false">
        <x-ob-table :columns="$columns" :items="$victims" table-id="victimTable" storage-key="victimColsV1"
            :current-order="$filters['order']" row-url-pattern="/operations/victims/{VI_ID}" :empty-text="__('victim.empty')"/>
    </x-ob-commandbar>

    {{-- Centres --}}
    <section class="mt-3">
        <div class="d-flex align-items-center gap-2 mb-2">
            <h2 class="h6 mb-0"><i class="fas fa-hospital me-1" aria-hidden="true"></i>{{ __('victim.cavs') }}</h2>
            @if ($canManage)
                <a href="{{ route('event.show', [$event->E_CODE, 'tab' => 'victims', 'modal' => 'add-reception-centre']) }}" class="btn btn-sm btn-success ms-auto"><i class="fas fa-plus me-1"></i>{{ __('victim.cav_new') }}</a>
            @endif
        </div>
        <x-ob-commandbar table-id="cavTable" :total="$cavRows->count()" :total-label="__('victim.cavs')" :show-sel-count="false">
            <x-ob-table :columns="$cavColumns" :items="$cavRows" table-id="cavTable" storage-key="cavColsV1"
                :row-url-pattern="$cavUrl" :empty-text="__('victim.empty')"/>
        </x-ob-commandbar>
    </section>

    {{-- Interventions --}}
    <section class="mt-3 mb-3">
        <div class="d-flex align-items-center gap-2 mb-2">
            <h2 class="h6 mb-0"><i class="fas fa-ambulance me-1" aria-hidden="true"></i>{{ __('victim.interventions') }}</h2>
            @if ($canManage)
                <a href="{{ route('event.show', [$event->E_CODE, 'tab' => 'victims', 'modal' => 'add-intervention']) }}" class="btn btn-sm btn-success ms-auto"><i class="fas fa-plus me-1"></i>{{ __('victim.intervention_new') }}</a>
            @endif
        </div>
        <x-ob-commandbar table-id="interventionTable" :total="$interventions->count()" :total-label="__('victim.interventions')" :show-sel-count="false">
            <x-ob-table :columns="$interventionColumns" :items="$interventions" table-id="interventionTable" storage-key="interventionColsV1"
                :row-url-pattern="$interventionUrl" :empty-text="__('victim.empty')"/>
        </x-ob-commandbar>
    </section>
</div>

@endsection
