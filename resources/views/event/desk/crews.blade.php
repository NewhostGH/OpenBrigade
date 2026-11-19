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
{{-- ── Section: Postes requis ────────────────────────────────────────── --}}
@if($requiredPositions->isNotEmpty() || auth()->user()->hasPermission(15))
<div id="section-postes" class="ob-widget-card mb-3">
    <div class="ob-widget-card-header">
        <div class="ob-widget-card-title">
            <i class="fas fa-tasks"></i> {{ __('event.section_postes') }}
            @if($requiredPositions->isNotEmpty())
                <span class="ob-badge ob-badge-archive ms-1">{{ $requiredPositions->count() }}</span>
            @endif
        </div>
        @if(auth()->user()->hasPermission(15) && !$event->E_CLOSED && !$event->E_CANCELED)
            <button type="button" class="btn btn-sm btn-success"
                    data-bs-toggle="modal" data-bs-target="#addPosteModal">
                <i class="fas fa-plus me-1"></i> {{ __('common.add') }}
            </button>
        @endif
    </div>
    <div class="ob-widget-card-body p-0">
        @if($requiredPositions->isEmpty())
            <p class="ob-widget-empty p-3">{{ __('event.postes_empty') }}</p>
        @else
            <table class="table table-sm table-hover mb-0 align-middle">
                <thead style="background:var(--ob-header-solid);color:var(--ob-header-text)">
                    <tr>
                        <th>{{ __('event.th_poste') }}</th>
                        <th class="text-center" style="width:80px">{{ __('event.th_inscrits_short') }}</th>
                        <th class="text-center" style="width:80px">{{ __('event.th_requis') }}</th>
                        <th class="text-center" style="width:50px">{{ __('event.th_statut') }}</th>
                        @if(auth()->user()->hasPermission(15))<th style="width:50px"></th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($requiredPositions as $rp)
                    @php
                        $enough = $rp->NB == 0 || $rp->actual >= $rp->NB;
                        $excess = $rp->NB > 0 && $rp->actual > $rp->NB;
                    @endphp
                    <tr>
                        <td style="font-size:var(--font-size-sm)">
                            {{ $rp->label }}
                        </td>
                        <td class="text-center fw-semibold">{{ $rp->actual }}</td>
                        <td class="text-center">
                            @if(auth()->user()->hasPermission(15) && !$event->E_CLOSED && !$event->E_CANCELED)
                                <form method="POST" action="{{ route('event.required-position.update', [$event->E_CODE, $rp->PS_ID]) }}" class="d-inline">
                                    @csrf @method('PATCH')
                                    <input type="number" name="nb" value="{{ $rp->NB }}" min="0" max="9999"
                                           style="width:60px;text-align:center" class="form-control form-control-sm d-inline"
                                           onchange="this.form.submit()" title="{{ __('event.hint_zero_remove') }}"
                                           aria-label="{{ $rp->label }}">
                                </form>
                            @else
                                {{ $rp->NB ?: '∞' }}
                            @endif
                        </td>
                        <td class="text-center">
                            @if($rp->NB == 0)
                                <i class="fas fa-check-circle text-success" title="{{ __('event.title_no_limit') }}"></i>
                            @elseif($excess)
                                <i class="fas fa-check-circle text-primary" title="{{ __('event.title_exceeds') }}"></i>
                            @elseif($enough)
                                <i class="fas fa-check-circle text-success" title="{{ __('event.title_ok') }}"></i>
                            @else
                                <i class="fas fa-exclamation-circle text-danger" title="{{ __('event.title_insufficient') }}"></i>
                            @endif
                        </td>
                        @if(auth()->user()->hasPermission(15))
                        <td class="text-center">
                            @if(!$event->E_CLOSED && !$event->E_CANCELED)
                            <form method="POST" action="{{ route('event.required-position.destroy', [$event->E_CODE, $rp->PS_ID]) }}"
                                  data-confirm="{{ __('event.confirm_delete_poste') }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-xs btn-light py-0 px-1 text-danger" title="{{ __('common.delete') }}">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                            @endif
                        </td>
                        @endif
                    </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>
@endif

{{-- ── Section: Équipages (vehicle seats per shift) ─────────────────────── --}}
@if(! empty($seatBoard))
<div id="section-equipages" class="ob-widget-card mb-3">
    <div class="ob-widget-card-header">
        <div class="ob-widget-card-title"><i class="fas fa-user-astronaut"></i> {{ __('event.section_seats') }}</div>
        @if($canSeat && !$event->E_CANCELED)
            <form method="POST" action="{{ route('event.seat.auto', $event->E_CODE) }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-primary" title="{{ __('event.seats_auto_hint') }}">
                    <i class="fas fa-magic me-1"></i>{{ __('event.seats_auto') }}
                </button>
            </form>
        @endif
    </div>
    <div class="ob-widget-card-body">
        @foreach($seatBoard as $shift)
            <div class="fw-semibold mb-2 {{ $loop->first ? '' : 'mt-3' }}" style="font-size:var(--font-size-sm);">
                <i class="fas fa-clock me-1 text-muted"></i>{{ $shift['label'] }}
            </div>
            <div class="row g-2">
                @foreach($shift['vehicles'] as $vehicle)
                    <div class="col-md-6 col-xl-4">
                        <div class="border rounded p-2 h-100">
                            <div class="fw-semibold mb-1" style="font-size:var(--font-size-sm);"><i class="fas fa-truck me-1 text-muted"></i>{{ $vehicle['name'] }}</div>
                            @foreach($vehicle['roles'] as $role)
                                <div class="d-flex align-items-center gap-2 mb-1" style="font-size:var(--font-size-sm);">
                                    <span class="text-nowrap" style="min-width:7rem;">
                                        {{ ucfirst($role['name']) }}
                                        @if($role['competence'] !== '')
                                            <span class="ob-badge ob-badge-int ms-1" title="{{ __('event.seats_required_competence') }}">{{ $role['competence'] }}</span>
                                        @endif
                                    </span>
                                    @if($canSeat && !$event->E_CANCELED)
                                        <form method="POST" action="{{ route('event.seat.assign', $event->E_CODE) }}" class="flex-grow-1">
                                            @csrf
                                            <input type="hidden" name="EH_ID" value="{{ $shift['shift'] }}">
                                            <input type="hidden" name="V_ID" value="{{ $vehicle['id'] }}">
                                            <input type="hidden" name="ROLE_ID" value="{{ $role['id'] }}">
                                            <select name="P_ID" class="form-select form-select-sm" onchange="this.form.submit()"
                                                    aria-label="{{ $vehicle['name'] }} · {{ $role['name'] }}">
                                                <option value="">{{ __('event.seats_empty') }}</option>
                                                @foreach($role['candidates'] as $c)
                                                    <option value="{{ $c['id'] }}" @selected($role['holder'] === $c['id'])>{{ $c['name'] }}</option>
                                                @endforeach
                                            </select>
                                        </form>
                                    @else
                                        @php $holder = collect($role['candidates'])->firstWhere('id', $role['holder']); @endphp
                                        <span class="{{ $holder ? '' : 'text-muted' }}">{{ $holder['name'] ?? __('event.seats_empty') }}</span>
                                    @endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
        @endforeach
    </div>
</div>
@endif
