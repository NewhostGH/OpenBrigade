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
{{-- ── Section: Véhicules ─────────────────────────────────────────────── --}}
<div id="section-vehicules" class="ob-widget-card mb-3">
    <div class="ob-widget-card-header">
        <div class="ob-widget-card-title"><i class="fas fa-truck"></i> {{ __('event.section_vehicules') }}</div>
        <div class="d-flex gap-2">
            @if(count($vehicules) > 0)
                <a href="{{ route('event.export.vehicles', $event->E_CODE) }}"
                   class="btn btn-sm btn-outline-secondary" title="{{ __('event.btn_export_vehicles_title') }}">
                    <i class="fas fa-file-excel me-1"></i> {{ __('event.btn_export_xls') }}
                </a>
            @endif
            @if(auth()->user()->hasPermission(15) && !$event->E_CLOSED && !$event->E_CANCELED)
                <button type="button" class="btn btn-sm btn-success"
                        data-bs-toggle="modal" data-bs-target="#assignVehiculeModal">
                    <i class="fas fa-plus me-1"></i> {{ __('event.btn_assign_vehicle') }}
                </button>
            @endif
        </div>
    </div>
    <div class="ob-widget-card-body p-0">
        @if(count($vehicules) === 0)
            <p class="ob-widget-empty p-3">{{ __('event.vehicules_empty') }}</p>
        @else
            <table class="table table-sm table-hover mb-0 align-middle">
                <thead style="background:var(--ob-header-solid);color:var(--ob-header-text)">
                    <tr>
                        <th>{{ __('event.th_immat') }}</th>
                        <th>{{ __('event.th_indicatif') }}</th>
                        <th class="text-end">{{ __('event.th_km') }}</th>
                        @if(auth()->user()->hasPermission(15))
                            <th style="width:50px"></th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($vehicules as $v)
                        <tr>
                            <td class="fw-semibold" style="font-size:var(--font-size-sm)">
                                <a href="{{ route('vehicle.show', $v->V_ID) }}" class="text-decoration-none">
                                    {{ $v->V_IMMATRICULATION ?: __('common.empty_value') }}
                                </a>
                            </td>
                            <td style="font-size:var(--font-size-sm)">{{ $v->V_INDICATIF ?: __('common.empty_value') }}</td>
                            <td class="text-end" style="font-size:var(--font-size-xs);color:var(--ob-muted)">
                                {{ $v->EV_KM ? number_format($v->EV_KM, 0, ',', "\u{202f}") . ' km' : __('common.empty_value') }}
                            </td>
                            @if(auth()->user()->hasPermission(15))
                                <td class="text-end pe-2">
                                    <form method="POST"
                                          action="{{ route('event.vehicle.detach', [$event->E_CODE, $v->V_ID]) }}"
                                          class="d-inline"
                                          data-confirm="{{ __('event.confirm_remove_vehicle') }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-xs btn-light py-0 px-1 text-danger" title="{{ __('common.unlink') }}" aria-label="{{ __('common.unlink') }}">
                                            <i class="fas fa-unlink"></i>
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

{{-- ── Section: Matériel ─────────────────────────────────────────────── --}}
<div id="section-materiels" class="ob-widget-card mb-3">
    <div class="ob-widget-card-header">
        <div class="ob-widget-card-title">
            <i class="fas fa-box"></i> {{ __('event.section_materiels') }}
            @if(count($materiels) > 0)
                <span class="ob-badge ob-badge-archive ms-1">{{ count($materiels) }}</span>
            @endif
        </div>
        @if(auth()->user()->hasPermission(15) && !$event->E_CLOSED && !$event->E_CANCELED)
            <button type="button" class="btn btn-sm btn-success"
                    data-bs-toggle="modal" data-bs-target="#assignMaterielModal">
                <i class="fas fa-plus me-1"></i> {{ __('event.btn_assign_materiel') }}
            </button>
        @endif
    </div>
    <div class="ob-widget-card-body p-0">
        @if(count($materiels) === 0)
            <p class="ob-widget-empty p-3">{{ __('event.materiels_empty') }}</p>
        @else
            <table class="table table-sm table-hover mb-0 align-middle">
                <thead style="background:var(--ob-header-solid);color:var(--ob-header-text)">
                    <tr>
                        <th>{{ __('event.th_designation') }}</th>
                        <th>{{ __('event.th_reference') }}</th>
                        <th class="text-center" style="width:80px">{{ __('event.th_qty') }}</th>
                        @if(auth()->user()->hasPermission(15))
                            <th style="width:50px"></th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($materiels as $m)
                        <tr>
                            <td class="fw-semibold" style="font-size:var(--font-size-sm)">
                                {{ $m->MA_MODELE }}
                            </td>
                            <td style="font-size:var(--font-size-xs);color:var(--ob-muted)">
                                {{ $m->MA_NUMERO_SERIE ?: __('common.empty_value') }}
                            </td>
                            <td class="text-center" style="font-size:var(--font-size-sm)">
                                @if(auth()->user()->hasPermission(15) && !$event->E_CLOSED && !$event->E_CANCELED)
                                    <form method="POST"
                                          action="{{ route('event.equipment.qty', [$event->E_CODE, $m->MA_ID]) }}"
                                          class="d-inline">
                                        @csrf @method('PATCH')
                                        <input type="number" name="EM_NB" value="{{ $m->EM_NB }}"
                                               min="1" max="9999"
                                               class="form-control form-control-sm text-center d-inline-block"
                                               style="width:60px;font-size:var(--font-size-xs);"
                                               onchange="this.form.submit()">
                                    </form>
                                @else
                                    {{ $m->EM_NB }}
                                @endif
                            </td>
                            @if(auth()->user()->hasPermission(15))
                                <td class="text-end pe-2">
                                    <form method="POST"
                                          action="{{ route('event.equipment.detach', [$event->E_CODE, $m->MA_ID]) }}"
                                          class="d-inline"
                                          data-confirm="{{ __('event.confirm_remove_materiel', ['name' => $m->MA_MODELE]) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-xs btn-light py-0 px-1 text-danger" title="{{ __('common.unlink') }}" aria-label="{{ __('common.unlink') }}">
                                            <i class="fas fa-unlink"></i>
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

@include('event._consumables')
