@extends('layout.app')

@section('title', __('vehicle.show_title', ['vehicle' => $vehicule->V_IMMATRICULATION ?: $vehicule->V_INDICATIF, 'app' => config('app.name')]))

@section('content')

<x-ob-breadcrumb :items="[
        ['label' => __('vehicle.title'), 'url' => route('vehicle.index')],
        ['label' => $vehicule->V_IMMATRICULATION ?: $vehicule->V_INDICATIF],
    ]" />

@php
    $tvIconMap = [
        'ASSU' => 'fas fa-ambulance',
        'VSAV' => 'fas fa-ambulance',
        'VPS' => 'fas fa-ambulance',
        'MPS' => 'fas fa-ambulance',
        'CTU' => 'fas fa-truck',
        'VTU' => 'fas fa-truck',
        'VPI' => 'fas fa-truck',
        'ERS' => 'fas fa-ship',
        'GER' => 'fas fa-bolt',
        'MOTO' => 'fas fa-motorcycle',
        'QUAD' => 'fas fa-motorcycle',
        'PCM' => 'fas fa-satellite-dish',
        'REM' => 'fas fa-trailer',
        'VCYN' => 'fas fa-dog',
        'VELO' => 'fas fa-bicycle',
        'VL' => 'fas fa-car',
        'VLC' => 'fas fa-car',
        'SSV' => 'fas fa-car',
        'VLHR' => 'fas fa-truck-monster',
        'VSR' => 'fas fa-truck-pickup',
        'VTD' => 'fas fa-hard-hat',
        'VTH' => 'fas fa-bed',
        'VTI' => 'fas fa-boxes',
        'VTP' => 'fas fa-bus',
    ];
    $tvIcon = $tvIconMap[$vehicule->TV_CODE ?? ''] ?? 'fas fa-car-side';

    // Expiry-date card helper: returns style props based on urgency
    $today = now()->toDateString();
    $soon = now()->addDays(30)->toDateString();
    $expCard = function ($date, string $label, string $icon) use ($today, $soon) {
        if (!$date) {
            return [
                'state' => 'none',
                'label' => $label,
                'icon' => $icon,
                'text' => __('common.empty_value'),
                'color' => '#64748b',
                'bg' => '#f8fafc',
                'sub' => ''
            ];
        }
        $ds = $date->toDateString();
        $diff = now()->diffInDays($date, false);
        $sub = $diff < 0
            ? __('vehicle.hint_expired', ['days' => abs((int) $diff)])
            : __('vehicle.hint_in', ['days' => (int) $diff]);
        if ($ds < $today) {
            return [
                'state' => 'late',
                'label' => $label,
                'icon' => $icon,
                'text' => $date->format('d/m/Y'),
                'color' => '#b91c1c',
                'bg' => '#fff1f2',
                'sub' => $sub,
                'stamp' => ['text' => __('vehicle.stamp_expired'), 'tone' => 'red'],
            ];
        }
        if ($ds <= $soon) {
            return [
                'state' => 'soon',
                'label' => $label,
                'icon' => $icon,
                'text' => $date->format('d/m/Y'),
                'color' => '#b45309',
                'bg' => '#fffbeb',
                'sub' => $sub,
                'stamp' => ['text' => __('vehicle.stamp_renew'), 'tone' => 'ink'],
            ];
        }
        return [
            'state' => 'ok',
            'label' => $label,
            'icon' => $icon,
            'text' => $date->format('d/m/Y'),
            'color' => '#15803d',
            'bg' => '#f0fdf4',
            'sub' => $sub
        ];
    };

    $expCards = [
        $expCard($vehicule->V_ASS_DATE, __('vehicle.exp_insurance'), 'fas fa-shield-alt'),
        $expCard($vehicule->V_CT_DATE, __('vehicle.exp_ct'), 'fas fa-clipboard-check'),
        $expCard($vehicule->V_REV_DATE, __('vehicle.exp_revision'), 'fas fa-wrench'),
        $expCard($vehicule->V_TITRE_DATE, __('vehicle.exp_titre'), 'fas fa-id-card'),
    ];

    // Status
    if ($position) {
        [$statusLabel, $statusClass] = match (true) {
            $position->VP_OPERATIONNEL >= 3 => [__('vehicle.status_operational'), 'ob-badge-actif'],
            $position->VP_OPERATIONNEL >= 1 => [__('vehicle.status_limited'), 'ob-badge-ben'],
            default => [__('vehicle.status_unavailable'), 'ob-badge-bloqued'],
        };
    }
@endphp

<div class="mx-3 mt-3">

    {{-- ── Vehicle card (a registration-card look; fields are the app's own) ───── --}}
    <div id="section-info">
        <article class="ob-cg">
            <header class="ob-cg-head">
                <div>
                    <div class="ob-cg-kicker"><i class="{{ $tvIcon }} me-1" title="{{ $vehicleType->TV_LIBELLE ?? $vehicule->TV_CODE }}"></i>{{ __('vehicle.card_kicker') }}</div>
                    <h1 class="ob-cg-title">{{ $vehicule->V_INDICATIF ?: __('common.empty_value') }}</h1>
                </div>
                <div class="ob-cg-plate">
                    @if(trim((string) $vehicule->V_IMMATRICULATION) !== '')
                        <x-ob-plate>{{ $vehicule->V_IMMATRICULATION }}</x-ob-plate>
                    @endif
                    @if($position)
                        <span class="ob-badge {{ $statusClass }}">{{ $position->VP_LIBELLE }}</span>
                    @endif
                </div>
                <div class="ob-cg-actions noprint">
                    @if(auth()->user()->hasPermission(17))
                        <a href="{{ route('vehicle.edit', $vehicule->V_ID) }}" class="btn btn-sm btn-outline-secondary">
                            <i class="fas fa-edit me-1"></i> {{ __('common.edit') }}
                        </a>
                    @endif
                    <a href="{{ route('vehicle.index') }}" class="btn btn-sm btn-outline-secondary">
                        <i class="fas fa-arrow-left me-1"></i> {{ __('common.back') }}
                    </a>
                </div>
            </header>

            <div class="ob-cg-grid">
                <div class="ob-cg-cell"><span class="ob-cg-cap">{{ __('vehicle.dt_type') }}</span><span class="ob-cg-val">{{ $vehicleType->TV_LIBELLE ?? ($vehicule->TV_CODE ?: __('common.empty_value')) }}</span></div>
                <div class="ob-cg-cell"><span class="ob-cg-cap">{{ __('vehicle.dt_model') }}</span><span class="ob-cg-val">{{ trim(($vehicule->V_MODELE ?? '') . ($vehicule->V_ANNEE ? ' (' . $vehicule->V_ANNEE . ')' : '')) ?: __('common.empty_value') }}</span></div>
                @feature('multi_site')
                <div class="ob-cg-cell"><span class="ob-cg-cap">{{ __('vehicle.dt_section') }}</span><span class="ob-cg-val">{{ $vehicule->section?->S_DESCRIPTION ?? __('common.empty_value') }}</span></div>
                @endfeature
                <div class="ob-cg-cell"><span class="ob-cg-cap">{{ __('vehicle.dt_km') }}</span><span class="ob-cg-val">{{ $vehicule->V_KM ? number_format($vehicule->V_KM, 0, ',', "\u{202f}") . ' ' . __('vehicle.unit_km') : __('common.empty_value') }}</span></div>
                <div class="ob-cg-cell"><span class="ob-cg-cap">{{ __('vehicle.label_km_revision') }}</span><span class="ob-cg-val">{{ $vehicule->V_KM_REVISION ? number_format($vehicule->V_KM_REVISION, 0, ',', "\u{202f}") . ' ' . __('vehicle.unit_km') : __('common.empty_value') }}</span></div>
                <div class="ob-cg-cell"><span class="ob-cg-cap">{{ __('vehicle.dt_inventaire') }}</span><span class="ob-cg-val">{{ $vehicule->V_INVENTAIRE ?: __('common.empty_value') }}</span></div>

                @foreach($expCards as $card)
                    <div class="ob-cg-cell ob-cg-due ob-cg-due-{{ $card['state'] }}">
                        <span class="ob-cg-cap"><i class="{{ $card['icon'] }} me-1"></i>{{ $card['label'] }}</span>
                        <span class="ob-cg-val">{{ $card['text'] }}</span>
                        @if(!empty($card['stamp']))
                            <x-ob-stamp :tone="$card['stamp']['tone']" class="ob-cg-stamp">{{ $card['stamp']['text'] }}</x-ob-stamp>
                        @endif
                        @if($card['sub'])<small class="ob-cg-hint">{{ $card['sub'] }}</small>@endif
                    </div>
                @endforeach

                <div class="ob-cg-cell ob-cg-wide">
                    <span class="ob-cg-cap">{{ __('vehicle.flags_label') }}</span>
                    <ul class="ob-veh-flags" aria-label="{{ __('vehicle.flags_label') }}">
                        @foreach([
                            ['V_FLAG1', 'fas fa-snowflake', __('vehicle.flag_snow')],
                            ['V_FLAG2', 'fas fa-wind', __('vehicle.flag_clim')],
                            ['V_FLAG3', 'fas fa-bullhorn', __('vehicle.flag_pa')],
                            ['V_FLAG4', 'fas fa-link', __('vehicle.flag_attelage')],
                        ] as [$flagKey, $flagIcon, $flagLabel])
                            <li class="ob-veh-flag {{ $vehicule->$flagKey ? 'is-on' : 'is-off' }}" title="{{ $flagLabel }}">
                                <i class="{{ $flagIcon }}"></i><span>{{ $flagLabel }}</span>
                                <span class="visually-hidden">{{ $vehicule->$flagKey ? __('list_search.yes') : __('list_search.no') }}</span>
                            </li>
                        @endforeach
                        @if($vehicule->V_EXTERNE)
                            <li class="ob-veh-flag is-on"><i class="fas fa-external-link-alt"></i><span>{{ __('vehicle.flag_externe_short') }}</span></li>
                        @endif
                    </ul>
                </div>

                @if($vehicule->V_COMMENT)
                    <div class="ob-cg-cell ob-cg-wide"><span class="ob-cg-cap">{{ __('vehicle.section_comment') }}</span><p class="ob-veh-note">{{ $vehicule->V_COMMENT }}</p></div>
                @endif
            </div>

    {{-- ── Event history ───────────────────────────────────────────────────── --}}
    <div id="section-activites" class="ob-cg-sect">
        <x-ob-logbook :entries="$logbook" :empty="__('vehicle.empty_activities', ['year' => $year])" class="ob-veh-logbook">
            <x-slot:head>
                <span class="ob-log-time">{{ $year }}</span>
                <span class="ob-log-text">
                    <b>{{ __('vehicle.section_activities') }}</b>
                    @if($vehicleStats && $vehicleStats->total_events)
                        · {{ __('vehicle.stat_total_engagements') }} {{ number_format((int) $vehicleStats->total_events, 0, ',', "\u{202f}") }}
                    @endif
                    @if($vehicleStats && $vehicleStats->total_km)
                        · {{ __('vehicle.stat_km_total') }} {{ number_format((int) $vehicleStats->total_km, 0, ',', "\u{202f}") }} {{ __('vehicle.unit_km') }}
                    @endif
                </span>
                <span class="ob-log-side noprint">
                    @if($eventYears->isNotEmpty())
                        <form method="GET">
                            <select name="year" aria-label="{{ __('vehicle.col_date') }}" class="form-select form-select-sm" onchange="this.form.submit()">
                                @foreach($eventYears as $y)
                                    <option value="{{ $y }}" @selected($y == $year)>{{ $y }}</option>
                                @endforeach
                            </select>
                        </form>
                    @endif
                </span>
            </x-slot:head>
            @if($eventHistory->hasPages())
                <div class="ob-log-pages noprint">{{ $eventHistory->links() }}</div>
            @endif
        </x-ob-logbook>
    </div>

    {{-- ── Matériel embarqué ────────────────────────────────────────────────── --}}
    <div id="section-materiel" class="ob-cg-sect">
        <div class="ob-widget-card-header">
            <div class="ob-widget-card-title">
                <i class="fas fa-boxes"></i> {{ __('vehicle.section_equipment_title') }}
                @if($materiels->isNotEmpty())
                    <span class="ob-badge ob-badge-archive ms-1">{{ $materiels->count() }}</span>
                @endif
            </div>
            @if(auth()->user()->hasPermission(17) && $availableEquipment->isNotEmpty())
                <form method="POST" action="{{ route('vehicle.equipment.attach', $vehicule->V_ID) }}"
                      class="d-flex align-items-center gap-1">
                    @csrf
                    <select name="MA_ID" aria-label="{{ __('vehicle.load_equipment_placeholder') }}" class="form-select form-select-sm" style="max-width:280px;" required>
                        <option value="">{{ __('vehicle.load_equipment_placeholder') }}</option>
                        @php $prevType = null; @endphp
                        @foreach($availableEquipment as $eq)
                            @if($eq->TM_DESCRIPTION !== $prevType)
                                @if($prevType !== null)</optgroup>@endif
                                <optgroup label="{{ $eq->TM_DESCRIPTION ?? $eq->TM_CODE ?? __('vehicle.option_other') }}">
                                @php $prevType = $eq->TM_DESCRIPTION; @endphp
                            @endif
                            <option value="{{ $eq->MA_ID }}">
                                {{ $eq->MA_MODELE ?: __('common.empty_value') }}
                                @if($eq->MA_NUMERO_SERIE) - {{ $eq->MA_NUMERO_SERIE }} @endif
                            </option>
                        @endforeach
                        @if($prevType !== null)</optgroup>@endif
                    </select>
                    <button type="submit" class="btn btn-sm btn-outline-primary flex-shrink-0" title="{{ __('vehicle.attach_btn_title') }}">
                        <i class="fas fa-plus"></i>
                    </button>
                </form>
            @endif
        </div>
        <div class="ob-widget-card-body p-0">
            @if($materiels->isEmpty())
                <p class="ob-widget-empty p-3">{{ __('vehicle.empty_equipment') }}</p>
            @else
                <table class="table table-sm table-hover mb-0">
                    <thead style="background:var(--ob-header-solid);color:var(--ob-header-text)">
                        <tr>
                            <th>{{ __('vehicle.col_eq_type') }}</th>
                            <th>{{ __('vehicle.col_eq_model') }}</th>
                            <th>{{ __('vehicle.col_eq_serial') }}</th>
                            <th>{{ __('vehicle.col_eq_inventory') }}</th>
                            <th class="text-end">{{ __('vehicle.col_eq_qty') }}</th>
                            @if(auth()->user()->hasPermission(17))<th></th>@endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($materiels as $mat)
                            <tr>
                                <td style="font-size:var(--font-size-sm)">{{ $mat->TM_DESCRIPTION ?? $mat->TM_CODE ?? __('common.empty_value') }}</td>
                                <td style="font-size:var(--font-size-sm)">{{ $mat->MA_MODELE ?: __('common.empty_value') }}</td>
                                <td style="font-size:var(--font-size-xs);color:var(--ob-muted)">
                                    {{ $mat->MA_NUMERO_SERIE ?: __('common.empty_value') }}</td>
                                <td style="font-size:var(--font-size-xs);color:var(--ob-muted)">
                                    {{ $mat->MA_INVENTAIRE ?: __('common.empty_value') }}</td>
                                <td class="text-end" style="font-size:var(--font-size-sm)">{{ $mat->MA_NB ?? 1 }}</td>
                                @if(auth()->user()->hasPermission(17))
                                    <td class="text-end">
                                        <form method="POST"
                                              action="{{ route('vehicle.equipment.detach', [$vehicule->V_ID, $mat->MA_ID]) }}"
                                              data-confirm="{{ __('vehicle.confirm_unload') }}">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="btn btn-xs btn-outline-danger"
                                                    style="font-size:var(--font-size-xs);padding:1px 6px;"
                                                    title="{{ __('vehicle.btn_unload_title') }}">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </div>
    </div>

    {{-- ── Documents ────────────────────────────────────────────────────────── --}}
    @isset($attachments)
    <div id="section-documents" class="ob-cg-sect">
        @include('attachments._panel', ['attachments' => $attachments])
    </div>
    @endisset

        </article>
    </div>

</div>

@endsection
