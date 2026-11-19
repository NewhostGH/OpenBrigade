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
{{-- ── Section: Renforts ──────────────────────────────────────────────── --}}
<div id="section-renforts" class="ob-widget-card mb-3">
    <div class="ob-widget-card-header">
        <div class="ob-widget-card-title">
            <i class="fas fa-plus-circle"></i> {{ __('event.section_renforts') }}
            @if(count($renforts) > 0)
                <span class="ob-badge ob-badge-archive ms-1">{{ count($renforts) }}</span>
            @endif
        </div>
        @if(auth()->user()->hasPermission(15))
            <button type="button" class="btn btn-sm btn-success"
                    data-bs-toggle="modal" data-bs-target="#addRenfortModal">
                <i class="fas fa-link me-1"></i> {{ __('event.btn_attach') }}
            </button>
        @endif
    </div>
    <div class="ob-widget-card-body p-0">
        @if(count($renforts) === 0)
            <p class="ob-widget-empty p-3">{{ __('event.renforts_empty') }}</p>
        @else
            <table class="table table-sm table-hover mb-0 align-middle">
                <thead style="background:var(--ob-header-solid);color:var(--ob-header-text)">
                    <tr>
                        <th style="width:60px">{{ __('event.th_numero') }}</th>
                        <th>{{ __('event.th_activite') }}</th>
                        <th>{{ __('event.field_lieu') }}</th>
                        <th class="text-center" style="width:80px">{{ __('event.th_inscrits') }}</th>
                        @if(auth()->user()->hasPermission(15))
                            <th style="width:50px"></th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($renforts as $r)
                        <tr>
                            <td style="font-size:var(--font-size-xs);color:var(--ob-muted)">
                                {{ $r->E_CODE }}
                            </td>
                            <td style="font-size:var(--font-size-sm)">
                                <a href="{{ route('event.show', $r->E_CODE) }}"
                                   class="text-decoration-none fw-semibold">
                                    {{ $r->E_LIBELLE ?? $r->E_CODE }}
                                </a>
                                @if($r->E_CANCELED)
                                    <span class="ob-badge ob-badge-bloqued ms-1">{{ __('event.renfort_canceled') }}</span>
                                @endif
                            </td>
                            <td style="font-size:var(--font-size-xs);color:var(--ob-muted)">
                                {{ $r->E_LIEU ?: __('common.empty_value') }}
                            </td>
                            <td class="text-center" style="font-size:var(--font-size-sm)">
                                {{ $r->participant_count ?? 0 }}
                            </td>
                            @if(auth()->user()->hasPermission(15))
                                <td class="text-end pe-2">
                                    <form method="POST"
                                          action="{{ route('event.reinforcement.detach', [$event->E_CODE, $r->E_CODE]) }}"
                                          class="d-inline"
                                          data-confirm="{{ __('event.confirm_detach_renfort') }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-xs btn-light py-0 px-1 text-danger"
                                                title="{{ __('event.btn_detach_title') }}">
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

{{-- ── The reinforcement request, in the same panel (edited in a modal of the activity) ── --}}
@php
    $hasRenfort = ($renfortRequest && ($renfortRequest->NB_VEHICULES > 0 || $renfortRequest->POINT_REGROUPEMENT || $renfortRequest->DEMANDE_SPECIFIQUE))
                  || $renfortVehicleTypes->isNotEmpty()
                  || $renfortMaterials->isNotEmpty();
@endphp
@if($hasRenfort || auth()->user()->hasPermission(15))
<div id="section-reinforcement-request" class="border-top">
    <div class="ob-widget-card-header">
        <div class="ob-widget-card-title">
            <i class="fas fa-ambulance"></i> {{ __('event.section_renfort_request') }}
        </div>
        @if(auth()->user()->hasPermission(15) && !$event->E_CLOSED && !$event->E_CANCELED)
            <a href="{{ route('event.show', [$event->E_CODE, 'tab' => 'reinforcements', 'modal' => 'edit-reinforcement-request']) }}" class="btn btn-sm btn-outline-primary noprint">
                <i class="fas fa-edit me-1"></i> {{ __('event.btn_manage_renfort') }}
            </a>
        @endif
    </div>
    <div class="ob-widget-card-body">
        @if(!$hasRenfort)
            <p class="ob-widget-empty mb-0">{{ __('event.renfort_request_empty') }}</p>
        @else
            @if($renfortRequest && $renfortRequest->NB_VEHICULES > 0)
                <div class="mb-1" style="font-size:var(--font-size-sm)">
                    <strong>{{ __('event.renfort_vehicles_label') }}</strong> {{ $renfortRequest->NB_VEHICULES }} {{ __('event.renfort_vehicles_total') }}
                    @foreach($renfortVehicleTypes as $vt)
                        · {{ $vt->TV_CODE }} ({{ $vt->NB_VEHICULES }})
                    @endforeach
                </div>
            @endif
            @if($renfortMaterials->isNotEmpty())
                <div class="mb-1" style="font-size:var(--font-size-sm)">
                    <strong>{{ __('event.renfort_material_label') }}</strong>
                    @foreach($renfortMaterials as $m)
                        <span class="ob-badge me-1">{{ $m->TM_CODE ?? $m->CAT_DESCRIPTION ?? $m->TYPE_MATERIEL }}</span>
                    @endforeach
                </div>
            @endif
            @if($renfortRequest && $renfortRequest->POINT_REGROUPEMENT)
                <div class="mb-1" style="font-size:var(--font-size-sm)">
                    <strong>{{ __('event.renfort_point_label') }}</strong> {{ $renfortRequest->POINT_REGROUPEMENT }}
                </div>
            @endif
            @if($renfortRequest && $renfortRequest->DEMANDE_SPECIFIQUE)
                <div style="font-size:var(--font-size-sm)">
                    <strong>{{ __('event.renfort_specific_label') }}</strong> {{ $renfortRequest->DEMANDE_SPECIFIQUE }}
                </div>
            @endif
        @endif
    </div>
</div>
@endif
</div>
