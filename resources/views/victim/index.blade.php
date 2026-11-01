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
                <a href="{{ route('victim.create', $event->E_CODE) }}" class="btn btn-sm btn-success"><i class="fas fa-plus me-1"></i>{{ __('victim.add') }}</a>
                <a href="{{ route('victim.scan', $event->E_CODE) }}" class="btn btn-sm btn-outline-secondary"><i class="fas fa-qrcode me-1"></i>{{ __('victim.scan') }}</a>
            </div>
        @endif
    </form>

    <p class="mb-2"><span class="ob-badge ob-badge-archive">{{ trans_choice('victim.count', $victims->count(), ['count' => $victims->count()]) }}</span></p>
    @if ($toRegulate > 0)
        <div class="alert alert-danger py-2">{{ trans_choice('victim.to_regulate_alert', $toRegulate, ['count' => $toRegulate]) }}</div>
    @endif

    <x-ob-card :title="__('victim.title')" icon="user-injured" body-class="p-0 table-responsive">
        @if ($victims->isEmpty())
            <p class="ob-widget-empty p-3 mb-0">{{ __('victim.empty') }}</p>
        @else
            @php
                $sort = fn (string $key, string $label) => '<a href="' . e(request()->fullUrlWithQuery(['order' => $key])) . '" class="text-reset">' . e($label) . '</a>';
            @endphp
            <table class="table table-sm table-hover align-middle mb-0" style="font-size:var(--font-size-sm);">
                <thead style="background:var(--table-header-bg);color:var(--table-header-text)">
                    <tr>
                        <th>{!! $sort('VI_NUMEROTATION', __('victim.col_number')) !!}</th>
                        <th>{!! $sort('place', __('victim.col_place')) !!}</th>
                        <th>{!! $sort('CAV_ENTREE', __('victim.col_in')) !!}</th>
                        <th>{!! $sort('CAV_SORTIE', __('victim.col_out')) !!}</th>
                        <th>{!! $sort('VI_NOM', __('victim.col_identity')) !!}</th>
                        <th>{!! $sort('VI_AGE', __('victim.col_age')) !!}</th>
                        <th>{{ __('victim.col_sex') }}</th>
                        <th>{{ __('victim.col_country') }}</th>
                        @foreach (array_keys(__('victim.flags_short')) as $f)
                            <th class="text-center" title="{{ __('victim.flags.' . $f) }}">{!! $sort($f, __('victim.flags_short.' . $f)) !!}</th>
                        @endforeach
                        <th class="text-center">{!! $sort('CAV_REGULATED', __('victim.col_regulated')) !!}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($victims as $v)
                        @php
                            $in = (int) $v->CAV_ID > 0 ? $v->CAV_ENTREE : $v->EL_DEBUT;
                            $out = (int) $v->CAV_ID > 0 ? $v->CAV_SORTIE : $v->EL_FIN;
                        @endphp
                        <tr class="{{ (int) $v->CAV_ID > 0 && (int) $v->CAV_REGULATED === 0 ? 'table-danger' : '' }}">
                            <td><a href="{{ route('victim.edit', $v->VI_ID) }}" class="fw-semibold">V{{ $v->VI_NUMEROTATION }}</a>
                                @if ($v->IDENTIFICATION)<i class="fas fa-hashtag text-muted ms-1" title="{{ $v->IDENTIFICATION }}"></i>@endif
                            </td>
                            <td>{{ (int) $v->CAV_ID > 0 ? $v->CAV_NAME : ($v->EL_TITLE ?: __('victim.on_intervention')) }}</td>
                            <td>{{ $in ? \Carbon\Carbon::parse($in)->format('d/m H:i') : '' }}</td>
                            <td>{{ $out ? \Carbon\Carbon::parse($out)->format('d/m H:i') : '' }}</td>
                            <td>{{ mb_strtoupper((string) $v->VI_NOM) }} {{ ucfirst((string) $v->VI_PRENOM) }}</td>
                            <td>{{ $v->VI_AGE }}</td>
                            <td>{{ $v->VI_SEXE }}</td>
                            <td>{{ $v->PAYS }}</td>
                            @foreach (array_keys(__('victim.flags_short')) as $f)
                                <td class="text-center">
                                    @if ((int) $v->{$f} === 1)
                                        <i class="fas fa-check" title="{{ __('victim.flags.' . $f) }}{{ $f === 'VI_TRANSPORT' ? ' : ' . $v->D_NAME . ' / ' . $v->T_NAME : '' }}"></i>
                                    @endif
                                </td>
                            @endforeach
                            <td class="text-center">
                                @if ((int) $v->CAV_ID > 0)
                                    <i class="fas {{ (int) $v->CAV_REGULATED === 1 ? 'fa-check-circle text-success' : 'fa-exclamation-triangle text-warning' }}"></i>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </x-ob-card>

    {{-- Centres --}}
    <x-ob-card class="mt-3" :title="__('victim.cavs')" icon="hospital" body-class="p-0">
        @if ($canManage)
            <x-slot:actions>
                <a href="{{ route('victim.cav.create', $event->E_CODE) }}" class="btn btn-sm btn-success"><i class="fas fa-plus me-1"></i>{{ __('victim.cav_new') }}</a>
            </x-slot:actions>
        @endif
        <ul class="list-group list-group-flush" style="font-size:var(--font-size-sm);">
            @forelse ($cavs as $c)
                <li class="list-group-item d-flex justify-content-between">
                    <span><i class="fas fa-hospital me-1 {{ (int) $c->CAV_OUVERT === 1 ? 'text-success' : 'text-muted' }}"></i>{{ $c->CAV_NAME }}
                        @if ((int) $c->CAV_OUVERT === 0)<span class="ob-badge ob-badge-archive ms-1">{{ __('victim.cav_closed') }}</span>@endif
                    </span>
                    <span class="d-flex gap-2">
                        <a href="{{ route('victim.index', [$event->E_CODE, 'scope' => $c->CAV_ID]) }}">{{ trans_choice('victim.cav_victims', $victims->where('CAV_ID', $c->CAV_ID)->count(), ['count' => $victims->where('CAV_ID', $c->CAV_ID)->count()]) }}</a>
                        <a href="{{ route('victim.cav.edit', [$event->E_CODE, $c->CAV_ID]) }}" aria-label="{{ __('victim.cav_edit') }}"><i class="fas fa-edit"></i></a>
                    </span>
                </li>
            @empty
                <li class="list-group-item text-muted">{{ __('victim.empty') }}</li>
            @endforelse
        </ul>
    </x-ob-card>

    {{-- Interventions --}}
    <x-ob-card class="mt-3 mb-3" :title="__('victim.interventions')" icon="ambulance" body-class="p-0">
        @if ($canManage)
            <x-slot:actions>
                <a href="{{ route('victim.intervention.create', $event->E_CODE) }}" class="btn btn-sm btn-success"><i class="fas fa-plus me-1"></i>{{ __('victim.intervention_new') }}</a>
            </x-slot:actions>
        @endif
        <ul class="list-group list-group-flush" style="font-size:var(--font-size-sm);">
            @forelse ($interventions as $i)
                <li class="list-group-item d-flex justify-content-between">
                    <a href="{{ route('victim.intervention.edit', [$event->E_CODE, $i->EL_ID]) }}">{{ $i->EL_TITLE ?: '#' . $i->EL_ID }}</a>
                    <span class="text-muted">{{ \Carbon\Carbon::parse($i->EL_DEBUT)->format('d/m H:i') }}</span>
                </li>
            @empty
                <li class="list-group-item text-muted">{{ __('victim.empty') }}</li>
            @endforelse
        </ul>
    </x-ob-card>
</div>

@endsection
