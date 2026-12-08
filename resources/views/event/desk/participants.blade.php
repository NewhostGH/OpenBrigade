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
{{-- ── Section: Participants ───────────────────────────────────────────── --}}

<div id="section-participants" class="ob-widget-card mb-3">
    <div class="ob-widget-card-header">
        <div class="ob-widget-card-title">
            <i class="fas fa-users"></i> {{ __('event.section_participants') }}
            @if(count($participants) > 0)
                <span class="ob-badge ob-badge-archive ms-1">{{ count($participants) }}</span>
            @endif
        </div>
        <div class="d-flex gap-1">
        @if($event->TE_CODE === 'GAR' && app(\App\Services\DutyStaffingService::class)->canStaff(auth()->user(), (object) $event->getAttributes()))
            <a href="{{ route('duty.staffing', $event->E_CODE) }}" class="btn btn-sm btn-outline-primary">
                <i class="fas fa-th-list me-1"></i> {{ __('duty.staffing_title') }}
            </a>
        @endif
        @if(auth()->user()->hasPermission(10) && !$event->E_CLOSED && !$event->E_CANCELED)
            <button type="button" class="btn btn-sm btn-success"
                    data-bs-toggle="modal" data-bs-target="#addParticipantModal">
                <i class="fas fa-user-plus me-1"></i> {{ __('event.btn_enroll') }}
            </button>
        @endif
        </div>
    </div>
    <div class="ob-widget-card-body p-0">
        @if(count($participants) === 0)
            <p class="ob-widget-empty p-3">{{ __('event.participants_empty') }}</p>
        @else
            <table class="table table-sm table-hover mb-0 align-middle">
                <thead style="background:var(--ob-header-solid);color:var(--ob-header-text)">
                    <tr>
                        <th style="width:36px"></th>
                        <th>{{ __('event.th_name') }}</th>
                        @feature('grades')<th>{{ __('event.th_grade') }}</th>@endfeature
                        <th>{{ __('event.th_function') }}</th>
                        <th>{{ __('event.th_team') }}</th>
                        @if($eventOptions->isNotEmpty())
                            <th style="width:40px"></th>
                        @endif
                        @if(auth()->user()->hasPermission(10))
                            <th style="width:72px"></th>
                        @endif
                    </tr>
                </thead>
                <tbody>
                    @foreach($participants as $p)
                        <tr @class(['ob-roster-absent' => $p->EP_ABSENT])>
                            <td>
                                <img src="{{ route('personnel.photo', $p->P_ID) }}" alt=""
                                     width="28" height="28"
                                     style="border-radius:6px;object-fit:cover;"
                                     onerror="this.src='{{ asset('images/autre.png') }}'">
                            </td>
                            <td style="font-size:var(--font-size-sm)">
                                <a href="{{ route('personnel.show', $p->P_ID) }}"
                                   class="text-decoration-none fw-semibold">
                                    {{ $p->P_PRENOM }} {{ mb_strtoupper($p->P_NOM) }}
                                </a>
                                {{-- Answers to the registration options, as written on the roster. --}}
                                @php $answers = ($optionAnswers ?? collect())->get($p->P_ID, collect()); @endphp
                                @if ($answers->isNotEmpty())
                                    <div class="ob-roster-answers">
                                        @foreach ($eventOptions as $opt)
                                            @php $val = $answers[$opt->EO_ID] ?? null; @endphp
                                            @continue($val === null || ($opt->EO_TYPE === 'checkbox' && $val !== '1') || ($opt->EO_TYPE === 'dropdown' && (int) $val <= 0))
                                            <span class="ob-roster-answer">{{ $opt->EO_TITLE }}@if ($opt->EO_TYPE !== 'checkbox') : <b>{{ $opt->EO_TYPE === 'dropdown' ? ($opt->dropdown_choices->firstWhere('EOD_ID', (int) $val)?->EOD_TEXTE ?? $val) : $val }}</b>@else ✓@endif</span>
                                        @endforeach
                                    </div>
                                @endif
                                @if((float) ($event->E_TARIF ?? 0) > 0 || $p->EP_TARIF !== null)
                                    @php $tarif = $p->EP_TARIF ?? $event->E_TARIF; @endphp
                                    <span class="ob-badge {{ $p->EP_PAID ? 'ob-badge-actif' : 'ob-badge-archive' }} ms-1"
                                          title="{{ $p->EP_PAID ? __('event.tariff_paid') : __('event.tariff_unpaid') }}">
                                        <i class="fas fa-euro-sign me-1"></i>{{ number_format((float) $tarif, 2, ',', ' ') }}{{ $p->EP_PAID ? ' · '.__('event.tariff_paid') : '' }}
                                    </span>
                                @endif
                                @if($p->EP_ABSENT)
                                    <span class="ob-badge ob-badge-bloqued ms-1" title="{{ __('event.participant_absent_title') }}">
                                        <i class="fas fa-user-slash me-1"></i>{{ __($p->P_SEXE === 'F' ? 'event.participant_absent_f' : 'event.participant_absent_m') }}
                                    </span>
                                @endif
                                <x-ob-competence-tags :items="$competences[$p->P_ID] ?? []" />
                            </td>
                            @feature('grades')
                            <td style="font-size:var(--font-size-xs);color:var(--ob-muted)">
                                {{ $p->P_GRADE ?? __('common.empty_value') }}
                            </td>
                            @endfeature
                            <td style="font-size:var(--font-size-xs);color:var(--ob-muted)">
                                {{ $p->TP_LIBELLE ?? __('common.empty_value') }}
                            </td>
                            @if(auth()->user()->hasPermission(10) && $equipes->count() > 0 && !$event->E_CLOSED && !$event->E_CANCELED)
                                <td style="font-size:var(--font-size-xs);">
                                    <form method="POST"
                                          action="{{ route('event.participant.team', [$event->E_CODE, $p->P_ID]) }}"
                                          class="d-inline">
                                        @csrf @method('PATCH')
                                        <select name="EE_ID" onchange="this.form.submit()"
                                                class="form-select form-select-sm"
                                                style="font-size:var(--font-size-xs);padding:1px 20px 1px 4px;min-width:90px;">
                                            <option value="">{{ __('event.option_no_team') }}</option>
                                            @foreach($equipes as $eq)
                                                <option value="{{ $eq->EE_ID }}"
                                                        {{ (int)$p->EE_ID === (int)$eq->EE_ID ? 'selected' : '' }}>
                                                    {{ $eq->EE_NAME }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </form>
                                </td>
                            @else
                                <td style="font-size:var(--font-size-xs);color:var(--ob-muted)">
                                    {{ $p->EE_NAME ?? __('common.empty_value') }}
                                </td>
                            @endif
                            @php $pIsSelf = auth()->id() === (int)$p->P_ID; @endphp
                            @if($eventOptions->isNotEmpty() && (auth()->user()->hasPermission(15) || $pIsSelf))
                                <td class="text-center">
                                    <button type="button"
                                            class="btn btn-xs btn-light py-0 px-1"
                                            data-bs-toggle="modal"
                                            data-bs-target="#choicesModal-{{ $p->P_ID }}"
                                            title="{{ __('event.section_options') }}">
                                        <i class="fas fa-sliders-h"></i>
                                    </button>
                                </td>
                            @elseif($eventOptions->isNotEmpty())
                                <td></td>
                            @endif
                            @if(auth()->user()->hasPermission(10))
                                <td class="text-end pe-2">
                                    <button type="button"
                                            class="btn btn-xs btn-light py-0 px-1 me-1"
                                            onclick="openEditParticipant({{ json_encode([
                                                'p_id'       => $p->P_ID,
                                                'tp_id'      => $p->TP_ID ?? 0,
                                                'ee_id'      => $p->EE_ID,
                                                'ep_comment' => $p->EP_COMMENT ?? '',
                                                'ep_absent'  => (int) ($p->EP_ABSENT ?? 0),
                                                'ep_reminder' => (int) ($p->EP_REMINDER ?? 0),
                                                'ep_tarif'   => $p->EP_TARIF ?? $event->E_TARIF,
                                                'ep_paid'    => (int) ($p->EP_PAID ?? 0),
                                                'mode'       => (int) ($p->MODE_PAIEMENT ?? 0),
                                                'cheque'     => $p->NUM_CHEQUE ?? '',
                                                'payeur'     => $p->NOM_PAYEUR ?? '',
                                            ]) }})" title="{{ __('common.edit') }}" aria-label="{{ __('common.edit') }}">
                                        <i class="fas fa-edit"></i>
                                    </button>
                                    <form method="POST"
                                          action="{{ route('event.participant.destroy', [$event->E_CODE, $p->P_ID]) }}"
                                          class="d-inline"
                                          data-confirm="{{ __('event.confirm_unsubscribe', ['name' => $p->P_PRENOM . ' ' . mb_strtoupper($p->P_NOM)]) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-xs btn-light py-0 px-1 text-danger" title="{{ __('common.remove') }}" aria-label="{{ __('common.remove') }}">
                                            <i class="fas fa-user-minus"></i>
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

{{-- ── Section: Équipes ───────────────────────────────────────────────── --}}
<div id="section-equipes" class="ob-widget-card mb-3">
    <div class="ob-widget-card-header">
        <div class="ob-widget-card-title">
            <i class="fas fa-layer-group"></i> {{ __('event.section_equipes') }}
            @if(count($equipes) > 0)
                <span class="ob-badge ob-badge-archive ms-1">{{ count($equipes) }}</span>
            @endif
        </div>
        @if(auth()->user()->hasPermission(15) && !$event->E_CLOSED && !$event->E_CANCELED)
            <button type="button" class="btn btn-sm btn-success"
                    data-bs-toggle="modal" data-bs-target="#addEquipeModal">
                <i class="fas fa-plus me-1"></i> {{ __('common.add') }}
            </button>
        @endif
    </div>
    <div class="ob-widget-card-body p-0">
        @if(count($equipes) === 0)
            <p class="ob-widget-empty p-3">{{ __('event.equipes_empty') }}</p>
        @else
            @php
                $participantsByTeam = $participants->groupBy('EE_ID');
                $materielsByTeam    = $materiels->groupBy('EE_ID');
                $unassignedP = $participantsByTeam->get(null, collect())->merge($participantsByTeam->get(0, collect()));
                $canManage   = auth()->user()->hasPermission(15) && !$event->E_CLOSED && !$event->E_CANCELED;
                $canEnroll   = auth()->user()->hasPermission(10)  && !$event->E_CLOSED && !$event->E_CANCELED;
            @endphp
            <div class="p-3 d-flex flex-wrap gap-3 align-items-start">
            @foreach($equipes as $eq)
                @php
                    $teamMembers   = $participantsByTeam->get($eq->EE_ID, collect());
                    $teamMateriels = $materielsByTeam->get($eq->EE_ID, collect());
                @endphp
                <div style="min-width:220px; flex:1; background:var(--ob-surface-solid); border-radius:var(--ob-radius-sm);">
                    {{-- Team header --}}
                    <div class="d-flex align-items-center gap-2 px-2 py-1"
                         style="background:var(--ob-header-solid); border-bottom:1px solid var(--ob-divider); border-radius:var(--ob-radius-sm) var(--ob-radius-sm) 0 0;">
                        <span class="fw-semibold" style="font-size:var(--font-size-sm); flex:1;">
                            {{ $eq->EE_NAME }}
                            @if($eq->EE_ID_RADIO)
                                <span class="text-muted fw-normal ms-1" style="font-size:var(--font-size-xs)">
                                    <i class="fas fa-broadcast-tower"></i> {{ $eq->EE_ID_RADIO }}
                                </span>
                            @endif
                        </span>
                        @if(auth()->user()->hasPermission(15))
                            <button type="button"
                                    class="btn btn-xs btn-light py-0 px-1"
                                    onclick="openEditEquipe({{ json_encode([
                                        'ee_id'    => $eq->EE_ID,
                                        'ee_name'  => $eq->EE_NAME,
                                        'ee_order' => $eq->EE_ORDER,
                                        'ee_desc'  => $eq->EE_DESCRIPTION ?? '',
                                        'ee_radio' => $eq->EE_ID_RADIO ?? '',
                                    ]) }})" title="{{ __('common.edit') }}" aria-label="{{ __('common.edit') }}">
                                <i class="fas fa-edit"></i>
                            </button>
                            <form method="POST"
                                  action="{{ route('event.team.destroy', [$event->E_CODE, $eq->EE_ID]) }}"
                                  class="d-inline"
                                  data-confirm="{{ __('event.confirm_delete_team', ['name' => $eq->EE_NAME]) }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="btn btn-xs btn-light py-0 px-1 text-danger" title="{{ __('common.delete') }}" aria-label="{{ __('common.delete') }}">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        @endif
                    </div>
                    @if($eq->EE_DESCRIPTION)
                        <div class="px-2 pt-1" style="font-size:var(--font-size-xs);color:var(--ob-muted);">
                            {{ $eq->EE_DESCRIPTION }}
                        </div>
                    @endif

                    {{-- Personnel --}}
                    <div class="px-2 pt-2 pb-1">
                        <div class="mb-1" style="font-size:var(--font-size-xs);font-weight:600;color:var(--ob-muted);text-transform:uppercase;letter-spacing:.04em;">
                            <i class="fas fa-users me-1"></i>{{ __('event.team_personnel_label') }} ({{ $teamMembers->count() }})
                        </div>
                        @foreach($teamMembers as $tm)
                            <div class="d-flex align-items-center gap-1 mb-1">
                                <img src="{{ route('personnel.photo', $tm->P_ID) }}" alt=""
                                     width="20" height="20"
                                     style="border-radius:4px;object-fit:cover;flex-shrink:0;"
                                     onerror="this.src='{{ asset('images/autre.png') }}'">
                                <span style="font-size:var(--font-size-xs);flex:1;min-width:0;">
                                    <a href="{{ route('personnel.show', $tm->P_ID) }}" class="text-decoration-none">
                                        {{ $tm->P_PRENOM }} {{ mb_strtoupper($tm->P_NOM) }}
                                    </a>
                                    @if($tm->TP_LIBELLE)
                                        <span class="text-muted">- {{ $tm->TP_LIBELLE }}</span>
                                    @endif
                                </span>
                                @if($canEnroll)
                                    <form method="POST"
                                          action="{{ route('event.participant.team', [$event->E_CODE, $tm->P_ID]) }}"
                                          class="d-inline flex-shrink-0">
                                        @csrf @method('PATCH')
                                        <input type="hidden" name="EE_ID" value="">
                                        <button type="submit" class="btn btn-xs btn-light py-0 px-1 text-muted"
                                                title="{{ __('event.team_remove_title') }}">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                        @if($canEnroll && $unassignedP->count() > 0)
                            <form method="POST"
                                  action="{{ route('event.team.participant.add', [$event->E_CODE, $eq->EE_ID]) }}"
                                  class="d-flex gap-1 mt-1">
                                @csrf
                                <select name="P_ID" class="form-select form-select-sm"
                                        style="font-size:var(--font-size-xs);flex:1;">
                                    <option value="">{{ __('event.team_add_placeholder') }}</option>
                                    @foreach($unassignedP as $up)
                                        <option value="{{ $up->P_ID }}">
                                            {{ mb_strtoupper($up->P_NOM) }} {{ $up->P_PRENOM }}
                                        </option>
                                    @endforeach
                                </select>
                                <button type="submit" class="btn btn-xs btn-success flex-shrink-0" title="{{ __('common.add') }}" aria-label="{{ __('common.add') }}">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </form>
                        @endif
                    </div>

                    {{-- Matériel --}}
                    <div class="px-2 pt-1 pb-2">
                        <div class="mb-1" style="font-size:var(--font-size-xs);font-weight:600;color:var(--ob-muted);text-transform:uppercase;letter-spacing:.04em;">
                            <i class="fas fa-box me-1"></i>{{ __('event.team_materiel_label') }} ({{ $teamMateriels->count() }})
                        </div>
                        @foreach($teamMateriels as $tm)
                            <div class="d-flex align-items-center gap-1 mb-1">
                                <span style="font-size:var(--font-size-xs);flex:1;">
                                    {{ $tm->EM_NB }}× {{ $tm->MA_MODELE }}
                                </span>
                                @if($canManage)
                                    <form method="POST"
                                          action="{{ route('event.equipment.detach', [$event->E_CODE, $tm->MA_ID]) }}"
                                          class="d-inline flex-shrink-0"
                                          data-confirm="{{ __('event.confirm_remove_materiel', ['name' => $tm->MA_MODELE]) }}">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="btn btn-xs btn-light py-0 px-1 text-muted"
                                                title="{{ __('common.delete') }}">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                        @if($canManage && $allMateriels->count() > 0)
                            <form method="POST"
                                  action="{{ route('event.team.equipment.add', [$event->E_CODE, $eq->EE_ID]) }}"
                                  class="d-flex gap-1 mt-1">
                                @csrf
                                <select name="MA_ID" class="form-select form-select-sm" aria-label="{{ __('event.team_add_placeholder') }}"
                                        style="font-size:var(--font-size-xs);flex:1;">
                                    <option value="">{{ __('event.team_add_placeholder') }}</option>
                                    @foreach($allMateriels as $am)
                                        <option value="{{ $am->MA_ID }}">
                                            {{ $am->MA_MODELE }}
                                        </option>
                                    @endforeach
                                </select>
                                <input type="number" name="EM_NB" value="1" min="1" max="9999" aria-label="{{ __('event.team_add_quantity') }}"
                                       class="form-control form-control-sm flex-shrink-0"
                                       style="width:50px;font-size:var(--font-size-xs);">
                                <button type="submit" class="btn btn-xs btn-success flex-shrink-0" title="{{ __('common.add') }}" aria-label="{{ __('common.add') }}">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </form>
                        @endif
                    </div>
                </div>
            @endforeach
            </div>
            @if($unassignedP->count() > 0)
                <div class="px-3 pb-3">
                    <span style="font-size:var(--font-size-xs);color:var(--ob-muted);font-style:italic;">
                        {{ __('event.unassigned_count', ['count' => $unassignedP->count()]) }}
                    </span>
                </div>
            @endif
        @endif
    </div>
</div>
