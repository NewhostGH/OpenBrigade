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

@section('title', ($event->E_LIBELLE ?? $event->E_CODE) . ' | Activités | ' . config('app.name'))

@section('content')

@php
    // Dossier tabs: one per capability the activity shows (UI migration plan §4).
    $canManage = auth()->user()->hasPermission(15);
    $showEquipage = $requiredPositions->isNotEmpty() || $canManage || ! empty($seatBoard);
    $showBilan = ! empty($dps) || ($stats ?? null) !== null;
    $showOptions = $eventOptions->isNotEmpty() || $canManage;
    $showLog = $eventLog->isNotEmpty() || $canManage;

    // Progress stamps: planned, ongoing, over, closed.
    $firstDay = $event->horaires->min('EH_DATE_DEBUT');
    $lastDay = $event->horaires->map(fn ($h) => $h->EH_DATE_FIN ?? $h->EH_DATE_DEBUT)->max();
    $today = now()->startOfDay();
    $stage = match (true) {
        (bool) $event->E_CLOSED => 3,
        $lastDay !== null && \Carbon\Carbon::parse($lastDay)->lt($today) => 2,
        $firstDay !== null && \Carbon\Carbon::parse($firstDay)->lte($today) => 1,
        default => 0,
    };
@endphp

<x-ob-pagebar :items="[
    ['label' => __('event.title'), 'url' => route('event.index')],
    ['label' => $event->E_LIBELLE ?? $event->E_CODE ?? ''],
]">
    @include('event._self-registration')
    @if ($canManage)
        <a href="{{ route('event.show', [$event->E_CODE, 'modal' => 'edit']) }}" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-edit me-1" aria-hidden="true"></i>{{ __('event.btn_edit') }}
        </a>
        @php
            $notifyItems = [
                'enroll' => ['icon' => 'bullhorn', 'flag' => $event->E_MAIL1,
                    'enabled' => ! $event->E_CLOSED && ! $event->E_CANCELED, 'unavailable' => null],
                'closed' => ['icon' => 'check-circle', 'flag' => $event->E_MAIL2,
                    'enabled' => $event->E_CLOSED && ! $event->E_CANCELED, 'unavailable' => __('event.notify_closed_unavailable')],
                'canceled' => ['icon' => 'ban', 'flag' => $event->E_MAIL3,
                    'enabled' => (bool) $event->E_CANCELED, 'unavailable' => __('event.notify_canceled_unavailable')],
            ];
        @endphp
        <div class="dropdown">
            <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fas fa-envelope me-1" aria-hidden="true"></i>{{ __('event.notify_btn') }}
            </button>
            <ul class="dropdown-menu dropdown-menu-end" style="min-width:300px;">
                @foreach ($notifyItems as $action => $item)
                    <li>
                        @if ($item['enabled'] && $action === 'canceled')
                            <button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#notifyCancelModal">
                                @include('event._notify-item', ['action' => $action, 'item' => $item])
                            </button>
                        @elseif ($item['enabled'])
                            <form method="POST" action="{{ route('event.notify', [$event->E_CODE, $action]) }}" data-confirm="{{ __('event.notify_confirm') }}">
                                @csrf
                                <button type="submit" class="dropdown-item">
                                    @include('event._notify-item', ['action' => $action, 'item' => $item])
                                </button>
                            </form>
                        @else
                            <span class="dropdown-item disabled" aria-disabled="true">
                                @include('event._notify-item', ['action' => $action, 'item' => $item])
                            </span>
                        @endif
                    </li>
                @endforeach
            </ul>
        </div>
    @endif
    <div class="dropdown">
        <button type="button" class="btn btn-sm btn-outline-secondary dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false">
            <i class="fas fa-ellipsis-h me-1" aria-hidden="true"></i>{{ __('event.btn_more') }}
        </button>
        <ul class="dropdown-menu dropdown-menu-end">
            <li><a class="dropdown-item" href="{{ route('event.photo-board', $event->E_CODE) }}"><i class="fas fa-id-badge fa-fw me-2" aria-hidden="true"></i>{{ __('event.btn_trombinoscope') }}</a></li>
            @if ($resultsAllowed ?? false)
                <li><a class="dropdown-item" href="{{ route('event.results', $event->E_CODE) }}"><i class="fas fa-user-graduate fa-fw me-2" aria-hidden="true"></i>{{ __('training.button') }}</a></li>
            @endif
            @if ($conventionAllowed ?? false)
                <li><a class="dropdown-item" href="{{ route('event.convention', $event->E_CODE) }}"><i class="fas fa-file-signature fa-fw me-2" aria-hidden="true"></i>{{ __('convention.button') }}
                    @if ($event->E_DATE_ENVOI_CONVENTION)
                        <i class="fas fa-paper-plane ms-1 text-success" title="{{ __('event.form_convention_sent') }} {{ \Carbon\Carbon::parse($event->E_DATE_ENVOI_CONVENTION)->format('d/m/Y') }}"></i>
                    @endif
                </a></li>
            @endif
            @if ($event->TE_CODE === 'FOR' && auth()->user()->hasPermissionInSection(15, (int) $event->S_ID))
                <li><button type="button" class="dropdown-item" data-attestation-pdf="{{ route('attestation.event', $event->E_CODE) }}" data-error="{{ __('attestation.error') }}" title="{{ __('attestation.button_event_hint') }}"><i class="fas fa-file-pdf fa-fw me-2 text-danger" aria-hidden="true"></i>{{ __('attestation.button_event') }}</button></li>
            @endif
            {{-- Documents of the activity (EventDocumentService::KINDS). --}}
            @foreach ($eventDocuments ?? [] as $doc)
                <li><button type="button" class="dropdown-item" data-attestation-pdf="{{ $doc['url'] }}" data-error="{{ __('attestation.error') }}" data-event-document="{{ $doc['kind'] }}"><i class="fas {{ $doc['icon'] }} fa-fw me-2" aria-hidden="true"></i>{{ $doc['label'] }}</button></li>
            @endforeach
            @if (auth()->user()->hasPermission(43))
                <li><a class="dropdown-item" href="{{ route('communication.compose', ['event' => $event->E_CODE]) }}"><i class="fas fa-paper-plane fa-fw me-2" aria-hidden="true"></i>{{ __('message.compose_write_participants') }}</a></li>
            @endif
            <li><hr class="dropdown-divider"></li>
            <li><a class="dropdown-item" href="{{ route('event.export.participants', $event->E_CODE) }}"><i class="fas fa-file-excel fa-fw me-2" aria-hidden="true"></i>{{ __('event.btn_export_xls_title') }}</a></li>
            <li><a class="dropdown-item" href="{{ route('event.ical', $event->E_CODE) }}"><i class="fas fa-calendar-plus fa-fw me-2" aria-hidden="true"></i>{{ __('event.btn_ical_title') }}</a></li>
            @if ($canManage)
                <li><a class="dropdown-item" href="{{ route('event.report', $event->E_CODE) }}"><i class="fas fa-file-alt fa-fw me-2" aria-hidden="true"></i>{{ __('event.btn_report') }}</a></li>
                <li><button type="button" class="dropdown-item" data-bs-toggle="modal" data-bs-target="#duplicateModal"><i class="fas fa-copy fa-fw me-2" aria-hidden="true"></i>{{ __('event.btn_duplicate') }}</button></li>
            @endif
        </ul>
    </div>
</x-ob-pagebar>

<div class="mx-2 mx-sm-3 mt-3 ob-dossier">

    {{-- ── Cover ────────────────────────────────────────────────────────── --}}
    <div class="ob-dossier-cover">
        <div class="me-auto min-w-0">
            <div class="ob-dossier-kicker">{{ $typeLabel ?? $event->TE_CODE ?? __('event.dossier_kicker') }}</div>
            <h1 class="h4 m-0">{{ $event->E_LIBELLE ?? $event->E_CODE }}</h1>
            <div class="small d-flex flex-wrap align-items-center gap-2 mt-1">
                <span>{{ $event->section?->S_DESCRIPTION ?? __('common.empty_value') }}@if ($event->E_LIEU) · {{ $event->E_LIEU }}@endif</span>
                {{-- Informational status flags (display-only; persisted on the event form) --}}
                @if ($event->E_OPEN_TO_EXT)
                    <span class="ob-badge ob-badge-ext" title="{{ __('event.flag_open_to_ext_title') }}"><i class="fas fa-user-friends me-1" aria-hidden="true"></i>{{ __('event.flag_open_to_ext') }}</span>
                @endif
                @if ($event->E_VISIBLE_OUTSIDE)
                    <span class="ob-badge ob-badge-int" title="{{ __('event.flag_visible_outside_title') }}"><i class="fas fa-eye me-1" aria-hidden="true"></i>{{ __('event.flag_visible_outside') }}</span>
                @endif
                @if ($event->E_EXTERIEUR)
                    <span class="ob-badge ob-badge-archive" title="{{ __('event.flag_exterieur_title') }}"><i class="fas fa-map-marker-alt me-1" aria-hidden="true"></i>{{ __('event.flag_exterieur') }}</span>
                @endif
                @if (! $event->E_VISIBLE_INSIDE)
                    <span class="ob-badge ob-badge-bloqued" title="{{ __('event.flag_hidden_title') }}"><i class="fas fa-eye-slash me-1" aria-hidden="true"></i>{{ __('event.flag_hidden') }}</span>
                @endif
            </div>
        </div>
        @if ($event->E_CANCELED)
            <x-ob-stamp>{{ __('event.status_canceled') }}</x-ob-stamp>
        @else
            <div class="ob-steps" role="list" aria-label="{{ __('event.steps_label') }}">
                @foreach (['planned', 'ongoing', 'over', 'closed'] as $i => $step)
                    <span role="listitem" class="ob-step {{ $i < $stage ? 'done' : ($i === $stage ? 'current' : '') }}" @if ($i === $stage) aria-current="step" @endif>{{ __('event.step_'.$step) }}</span>
                @endforeach
            </div>
        @endif
    </div>

    @include('event.desk._desk')

</div>  {{-- close dossier --}}

{{-- ══════════════════════════════════════════════════════════════════════════
     MODALS
════════════════════════════════════════════════════════════════════════════ --}}

{{-- Remplacement: the request slip of Remplacements ▸ Nouvelle demande, loaded when the modal opens (js/ob-replacement.js). --}}
@if ($canAskReplacement ?? false)
<div class="modal fade" id="replacementModal" tabindex="-1" aria-labelledby="replacementModalTitle" aria-hidden="true" data-ob-url="modal=add-replacement">
    <div class="modal-dialog modal-xl modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="replacementModalTitle"><i class="fas fa-exchange-alt me-2" aria-hidden="true"></i>{{ __('replacement.new') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button>
            </div>
            <div class="modal-body" data-replacement-modal data-replacement-src="{{ route('replacement.index', ['modal' => 'add', 'event' => $event->E_CODE, 'fragment' => 1]) }}">
                <p class="ob-widget-empty mb-0">{{ __('common.loading') }}</p>
            </div>
        </div>
    </div>
</div>
@endif

{{-- Main courante modals --}}
@if(auth()->user()->hasPermission(15))

{{-- Add log entry --}}
<div class="modal fade" id="addLogModal" tabindex="-1" aria-hidden="true" data-ob-url="modal=add-log">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" style="font-size:var(--font-size-base)">{{ __('event.modal_add_log_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('event.log.store', $event->E_CODE) }}">
                @csrf
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.log_type_label') }} <span class="text-danger">*</span></label>
                        <select name="TEL_CODE" class="form-select form-select-sm" required>
                            <option value="">{{ __('event.form_choose') }}</option>
                            @foreach($logTypes as $lt)
                                <option value="{{ $lt->TEL_CODE }}">{{ $lt->TEL_DESCRIPTION }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.log_debut_label') }} <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="EL_DEBUT" class="form-control form-control-sm" required>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col">
                            <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.log_fin_label') }}</label>
                            <input type="datetime-local" name="EL_FIN" class="form-control form-control-sm">
                        </div>
                        <div class="col">
                            <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.log_sll_label') }}</label>
                            <input type="time" name="EL_SLL" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.log_title_label') }}</label>
                        <input type="text" name="EL_TITLE" class="form-control form-control-sm" maxlength="50">
                    </div>
                    <div class="mb-2">
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.log_comment_label') }}</label>
                        <textarea name="EL_COMMENTAIRE" class="form-control form-control-sm" rows="3" maxlength="2000"></textarea>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="EL_IMPORTANT" value="1" id="addLogImportant">
                        <label class="form-check-label" for="addLogImportant" style="font-size:var(--font-size-sm)">{{ __('event.log_important_label') }}</label>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary">{{ __('event.btn_add_log') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Edit log entry --}}
<div class="modal fade" id="editLogModal" tabindex="-1" aria-hidden="true" data-ob-url="modal=edit-log">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" style="font-size:var(--font-size-base)">{{ __('event.modal_edit_log_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" id="editLogForm">
                @csrf @method('PATCH')
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.log_type_label') }} <span class="text-danger">*</span></label>
                        <select name="TEL_CODE" id="editLogTelCode" class="form-select form-select-sm" required>
                            <option value="">{{ __('event.form_choose') }}</option>
                            @foreach($logTypes as $lt)
                                <option value="{{ $lt->TEL_CODE }}">{{ $lt->TEL_DESCRIPTION }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.log_debut_label') }} <span class="text-danger">*</span></label>
                        <input type="datetime-local" name="EL_DEBUT" id="editLogDebut" class="form-control form-control-sm" required>
                    </div>
                    <div class="row g-2 mb-2">
                        <div class="col">
                            <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.log_fin_label') }}</label>
                            <input type="datetime-local" name="EL_FIN" id="editLogFin" class="form-control form-control-sm">
                        </div>
                        <div class="col">
                            <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.log_sll_label') }}</label>
                            <input type="time" name="EL_SLL" id="editLogSll" class="form-control form-control-sm">
                        </div>
                    </div>
                    <div class="mb-2">
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.log_title_label') }}</label>
                        <input type="text" name="EL_TITLE" id="editLogTitle" class="form-control form-control-sm" maxlength="50">
                    </div>
                    <div class="mb-2">
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.log_comment_label') }}</label>
                        <textarea name="EL_COMMENTAIRE" id="editLogComment" class="form-control form-control-sm" rows="3" maxlength="2000"></textarea>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="EL_IMPORTANT" value="1" id="editLogImportant">
                        <label class="form-check-label" for="editLogImportant" style="font-size:var(--font-size-sm)">{{ __('event.log_important_label') }}</label>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary">{{ __('common.save') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

@endif {{-- permission 15 for log modals --}}

{{-- Assign matériel --}}
@if(auth()->user()->hasPermission(15))
<div class="modal fade" id="assignMaterielModal" tabindex="-1" aria-hidden="true" data-ob-url="modal=assign-equipment">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" style="font-size:var(--font-size-base)">{{ __('event.modal_assign_materiel_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('event.equipment.attach', $event->E_CODE) }}">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" style="font-size:var(--font-size-sm)">
                            {{ __('event.materiel_label') }} <span class="text-danger">*</span>
                        </label>
                        <select name="MA_ID" class="form-select form-select-sm" required>
                            <option value="">{{ __('event.form_choose') }}</option>
                            @foreach($allMateriels as $m)
                                <option value="{{ $m->MA_ID }}">
                                    {{ $m->MA_MODELE }}{{ $m->MA_NUMERO_SERIE ? ' (' . $m->MA_NUMERO_SERIE . ')' : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.qty_label') }}</label>
                        <input name="EM_NB" type="number" min="1" max="9999" value="1"
                               class="form-control form-control-sm" style="width:80px;">
                    </div>
                    @if($equipes->count() > 0)
                        <div>
                            <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.team_label') }}</label>
                            <select name="EE_ID" class="form-select form-select-sm">
                                <option value="">{{ __('event.option_all_teams') }}</option>
                                @foreach($equipes as $eq)
                                    <option value="{{ $eq->EE_ID }}">{{ $eq->EE_NAME }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary">{{ __('event.btn_assign') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Assign vehicle --}}
@if(auth()->user()->hasPermission(15))
<div class="modal fade" id="assignVehiculeModal" tabindex="-1" aria-hidden="true" data-ob-url="modal=assign-vehicle">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" style="font-size:var(--font-size-base)">{{ __('event.modal_assign_vehicle_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('event.vehicle.attach', $event->E_CODE) }}">
                @csrf
                <div class="modal-body">
                    <label class="form-label" style="font-size:var(--font-size-sm)">
                        {{ __('event.vehicle_label') }} <span class="text-danger">*</span>
                    </label>
                    <select name="V_ID" class="form-select form-select-sm" required>
                        <option value="">{{ __('event.form_choose') }}</option>
                        @php
                            $assignedIds = collect($vehicules)->pluck('V_ID')->all();
                        @endphp
                        @foreach($allVehicles as $v)
                            @if(!in_array($v->V_ID, $assignedIds))
                                <option value="{{ $v->V_ID }}">
                                    {{ $v->V_IMMATRICULATION ?: $v->V_INDICATIF }}
                                </option>
                            @endif
                        @endforeach
                    </select>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary">{{ __('event.btn_assign') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Add participant --}}
@if(auth()->user()->hasPermission(10))
<div class="modal fade" id="addParticipantModal" tabindex="-1" aria-hidden="true" data-ob-url="modal=add-participant">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" style="font-size:var(--font-size-base)">{{ __('event.modal_add_participant_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('event.participant.store', $event->E_CODE) }}">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" style="font-size:var(--font-size-sm)">
                            {{ __('event.member_label') }} <span class="text-danger">*</span>
                        </label>
                        <select name="P_ID" class="form-select form-select-sm" required>
                            <option value="">{{ __('event.form_choose') }}</option>
                            @foreach($candidates as $c)
                                <option value="{{ $c->P_ID }}">
                                    {{ mb_strtoupper($c->P_NOM) }} {{ $c->P_PRENOM }}
                                    @feature('grades')@if($c->P_GRADE) - {{ $c->P_GRADE }} @endif @endfeature
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:var(--font-size-sm)">
                            {{ __('event.creneau_label') }} <span class="text-danger">*</span>
                        </label>
                        <select name="EH_ID" class="form-select form-select-sm" required>
                            @foreach($event->horaires as $h)
                                <option value="{{ $h->EH_ID }}">
                                    {{ __('event.form_partie_label') }} {{ $h->EH_ID }}
                                    - {{ \Carbon\Carbon::parse($h->EH_DATE_DEBUT)->format('d/m/Y') }}
                                    @if($h->EH_DEBUT) {{ substr($h->EH_DEBUT, 0, 5) }} @endif
                                </option>
                            @endforeach
                        </select>
                    </div>
                    @if($functions->count() > 0)
                        <div class="mb-3">
                            <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.function_label') }}</label>
                            <select name="TP_ID" class="form-select form-select-sm">
                                <option value="">{{ __('event.option_no_team') }}</option>
                                @foreach($functions as $f)
                                    <option value="{{ $f->TP_ID }}">{{ $f->TP_LIBELLE }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    @if($equipes->count() > 0)
                        <div class="mb-3">
                            <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.team_label') }}</label>
                            <select name="EE_ID" class="form-select form-select-sm">
                                <option value="">{{ __('event.option_no_team') }}</option>
                                @foreach($equipes as $eq)
                                    <option value="{{ $eq->EE_ID }}">{{ $eq->EE_NAME }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div>
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.comment_label') }}</label>
                        <input name="EP_COMMENT" type="text" class="form-control form-control-sm" maxlength="150">
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary">{{ __('event.btn_enroll_submit') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Edit participant --}}
<div class="modal fade" id="editParticipantModal" tabindex="-1" aria-hidden="true" data-ob-url="modal=edit-participant">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" style="font-size:var(--font-size-base)">{{ __('event.modal_edit_participant_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editParticipantForm" method="POST">
                @csrf @method('PATCH')
                <div class="modal-body">
                    @if($functions->count() > 0)
                        <div class="mb-3">
                            <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.function_label') }}</label>
                            <select id="editTpId" name="TP_ID" class="form-select form-select-sm">
                                <option value="">{{ __('event.option_no_team') }}</option>
                                @foreach($functions as $f)
                                    <option value="{{ $f->TP_ID }}">{{ $f->TP_LIBELLE }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    @if($equipes->count() > 0)
                        <div class="mb-3">
                            <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.team_label') }}</label>
                            <select id="editEeId" name="EE_ID" class="form-select form-select-sm">
                                <option value="">{{ __('event.option_no_team') }}</option>
                                @foreach($equipes as $eq)
                                    <option value="{{ $eq->EE_ID }}">{{ $eq->EE_NAME }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div>
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.comment_label') }}</label>
                        <input id="editComment" name="EP_COMMENT" type="text"
                               class="form-control form-control-sm" maxlength="150">
                    </div>
                    <div class="form-check form-switch mt-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="editAbsent" name="EP_ABSENT" value="1">
                        <label class="form-check-label" for="editAbsent" style="font-size:var(--font-size-sm)">{{ __('event.participant_absent') }}</label>
                    </div>
                    @if(($canTariff ?? false) && (float) ($event->E_TARIF ?? 0) > 0)
                        <fieldset class="border rounded p-2 mt-3">
                            <legend class="float-none w-auto px-1 mb-0" style="font-size:var(--font-size-sm);"><i class="fas fa-euro-sign me-1"></i>{{ __('event.tariff_title') }}</legend>
                            <div class="row g-2">
                                <div class="col-6">
                                    <label class="form-label" for="editTarif" style="font-size:var(--font-size-sm)">{{ __('event.tariff_amount') }}</label>
                                    <input id="editTarif" name="EP_TARIF" type="number" min="0" step="0.01" class="form-control form-control-sm">
                                </div>
                                <div class="col-6 d-flex align-items-end">
                                    <div class="form-check form-switch mb-1">
                                        <input class="form-check-input" type="checkbox" role="switch" id="editPaid" name="EP_PAID" value="1">
                                        <label class="form-check-label" for="editPaid" style="font-size:var(--font-size-sm)">{{ __('event.tariff_paid') }}</label>
                                    </div>
                                </div>
                                <div class="col-6">
                                    <label class="form-label" for="editMode" style="font-size:var(--font-size-sm)">{{ __('event.tariff_mode') }}</label>
                                    <select id="editMode" name="MODE_PAIEMENT" class="form-select form-select-sm"
                                            onchange="document.getElementById('editChequeRow').classList.toggle('d-none', this.value !== '4')">
                                        @foreach($paymentModes ?? [] as $id => $label)
                                            <option value="{{ $id }}">{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-6" id="editChequeRow">
                                    <label class="form-label" for="editCheque" style="font-size:var(--font-size-sm)">{{ __('event.tariff_cheque') }}</label>
                                    <input id="editCheque" name="NUM_CHEQUE" type="text" maxlength="20" class="form-control form-control-sm">
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="editPayeur" style="font-size:var(--font-size-sm)">{{ __('event.tariff_payer') }}</label>
                                    <input id="editPayeur" name="NOM_PAYEUR" type="text" maxlength="40" class="form-control form-control-sm">
                                </div>
                            </div>
                        </fieldset>
                    @endif
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" role="switch" id="editReminder" name="EP_REMINDER" value="1">
                        <label class="form-check-label" for="editReminder" style="font-size:var(--font-size-sm)">{{ __('event.participant_reminder') }}</label>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary">{{ __('common.save') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Add équipe --}}
@if(auth()->user()->hasPermission(15))
<div class="modal fade" id="addEquipeModal" tabindex="-1" aria-hidden="true" data-ob-url="modal=add-team">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" style="font-size:var(--font-size-base)">{{ __('event.modal_add_equipe_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('event.team.store', $event->E_CODE) }}">
                @csrf
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.equipe_nom_label') }} <span class="text-danger">*</span></label>
                        <input name="EE_NAME" type="text" class="form-control form-control-sm" maxlength="30" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.equipe_order_label') }}</label>
                        <input name="EE_ORDER" type="number" class="form-control form-control-sm" min="1" max="50" value="1">
                    </div>
                    <div class="mb-2">
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.equipe_radio_label') }}</label>
                        <input name="EE_ID_RADIO" type="text" class="form-control form-control-sm" maxlength="12">
                    </div>
                    <div>
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.equipe_desc_label') }}</label>
                        <textarea name="EE_DESCRIPTION" class="form-control form-control-sm"
                                  rows="2" maxlength="300"></textarea>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary">{{ __('common.create') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Edit équipe --}}
<div class="modal fade" id="editEquipeModal" tabindex="-1" aria-hidden="true" data-ob-url="modal=edit-team">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" style="font-size:var(--font-size-base)">{{ __('event.modal_edit_equipe_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="editEquipeForm" method="POST">
                @csrf @method('PUT')
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.equipe_nom_label') }} <span class="text-danger">*</span></label>
                        <input id="editEeName" name="EE_NAME" type="text" class="form-control form-control-sm" maxlength="30" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.equipe_order_label') }}</label>
                        <input id="editEeOrder" name="EE_ORDER" type="number" class="form-control form-control-sm" min="1" max="50">
                    </div>
                    <div class="mb-2">
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.equipe_radio_label') }}</label>
                        <input id="editEeRadio" name="EE_ID_RADIO" type="text" class="form-control form-control-sm" maxlength="12">
                    </div>
                    <div>
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.equipe_desc_label') }}</label>
                        <textarea id="editEeDesc" name="EE_DESCRIPTION" class="form-control form-control-sm"
                                  rows="2" maxlength="300"></textarea>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary">{{ __('common.save') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Add renfort --}}
<div class="modal fade" id="addRenfortModal" tabindex="-1" aria-hidden="true" data-ob-url="modal=add-reinforcement">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" style="font-size:var(--font-size-base)">{{ __('event.modal_add_renfort_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('event.reinforcement.attach', $event->E_CODE) }}">
                @csrf
                <div class="modal-body">
                    <label class="form-label" style="font-size:var(--font-size-sm)">
                        {{ __('event.renfort_number_label') }} <span class="text-danger">*</span>
                    </label>
                    @php $hasCandidates = $renfortCandidates['renforts']->isNotEmpty() || $renfortCandidates['others']->isNotEmpty(); @endphp
                    <select name="renfort" class="form-select form-select-sm" required @disabled(! $hasCandidates)>
                        <option value="">{{ __('event.renfort_select_placeholder') }}</option>
                        @if($renfortCandidates['renforts']->isNotEmpty())
                            <optgroup label="{{ __('event.renfort_select_group_renforts') }}">
                                @foreach($renfortCandidates['renforts'] as $c)
                                    <option value="{{ $c->E_CODE }}">{{ $c->label }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                        @if($renfortCandidates['others']->isNotEmpty())
                            <optgroup label="{{ __('event.renfort_select_group_others') }}">
                                @foreach($renfortCandidates['others'] as $c)
                                    <option value="{{ $c->E_CODE }}">{{ $c->label }}</option>
                                @endforeach
                            </optgroup>
                        @endif
                    </select>
                    <div class="form-text mt-1">
                        {{ $hasCandidates ? __('event.renfort_number_help') : __('event.renfort_select_empty') }}
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary" @disabled(! $hasCandidates)>{{ __('event.btn_attach_renfort') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- ── Duplicate modal ─────────────────────────────────────────────────────── --}}
@if(auth()->user()->hasPermission(15))
<div class="modal fade" id="duplicateModal" tabindex="-1" aria-labelledby="duplicateModalLabel" aria-hidden="true" data-ob-url="modal=duplicate-event">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('event.duplicate', $event->E_CODE) }}">
                @csrf
                <div class="modal-header py-2">
                    <h6 class="modal-title" id="duplicateModalLabel">
                        <i class="fas fa-copy me-1"></i> {{ __('event.modal_duplicate_title') }}
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted mb-3" style="font-size:var(--font-size-sm)">
                        {!! __('event.duplicate_intro', ['name' => '<strong>' . e($event->E_LIBELLE ?? $event->E_CODE) . '</strong>']) !!}
                    </p>
                    <div class="mb-3">
                        <label for="dup_new_date" class="form-label">
                            {{ __('event.duplicate_date_label') }} <span class="text-danger">*</span>
                        </label>
                        <input id="dup_new_date" type="date" name="new_date"
                               class="form-control form-control-sm"
                               value="{{ now()->addWeek()->toDateString() }}"
                               required>
                        <div class="form-text">{{ __('event.duplicate_date_help') }}</div>
                    </div>
                    <div class="mb-2 form-check">
                        <input class="form-check-input" type="checkbox" name="copy_participants"
                               id="dup_participants" value="1">
                        <label class="form-check-label" for="dup_participants"
                               style="font-size:var(--font-size-sm)">
                            {{ __('event.duplicate_copy_people') }}
                        </label>
                    </div>
                    <div class="mb-0 form-check">
                        <input class="form-check-input" type="checkbox" name="copy_vehicles"
                               id="dup_vehicles" value="1">
                        <label class="form-check-label" for="dup_vehicles"
                               style="font-size:var(--font-size-sm)">
                            {{ __('event.duplicate_copy_vehicles') }}
                        </label>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="fas fa-copy me-1"></i> {{ __('event.btn_duplicate') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- Add required position modal --}}
@if(auth()->user()->hasPermission(15))
<div class="modal fade" id="addPosteModal" tabindex="-1" aria-hidden="true" data-ob-url="modal=add-position">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" style="font-size:var(--font-size-base)">{{ __('event.modal_add_poste_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('event.required-position.store', $event->E_CODE) }}">
                @csrf
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" style="font-size:var(--font-size-sm)">
                            {{ __('event.poste_label') }} <span class="text-danger">*</span>
                        </label>
                        <select name="ps_id" class="form-select form-select-sm" required>
                            <option value="">{{ __('event.form_choose') }}</option>
                            <option value="0" @if($requiredPositions->where('PS_ID', 0)->isNotEmpty()) disabled @endif>
                                {{ __('event.poste_global_option') }}
                            </option>
                            @foreach($availablePositions as $pos)
                                <option value="{{ $pos->PS_ID }}">{{ $pos->TYPE }} - {{ $pos->DESCRIPTION }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label" style="font-size:var(--font-size-sm)">
                            {{ __('event.nb_requis_label') }} <span class="text-danger">*</span>
                        </label>
                        <input type="number" name="nb" class="form-control form-control-sm"
                               min="1" max="9999" value="1" required>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-success">
                        <i class="fas fa-plus me-1"></i> {{ __('event.btn_add_poste') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

{{-- ══ Event options modals ══════════════════════════════════════════════════ --}}
@if(auth()->user()->hasPermission(15))

{{-- Add option group --}}
<div class="modal fade" id="addOptionGroupModal" tabindex="-1" aria-hidden="true" data-ob-url="modal=add-option-group">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" style="font-size:var(--font-size-base)">{{ __('event.modal_add_group_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('event.option-group.store', $event->E_CODE) }}">
                @csrf
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.group_nom_label') }} <span class="text-danger">*</span></label>
                        <input name="EOG_TITLE" type="text" class="form-control form-control-sm" maxlength="80" required>
                    </div>
                    <div>
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.group_order_label') }}</label>
                        <input name="EOG_ORDER" type="number" class="form-control form-control-sm" min="1" max="99" value="1">
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary">{{ __('common.create') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Edit option group (one modal per group) --}}
@foreach($optionGroups as $grp)
<div class="modal fade" id="editGroupModal-{{ $grp->EOG_ID }}" tabindex="-1" aria-hidden="true" data-ob-url="modal=edit-option-group&item={{ $grp->EOG_ID }}">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" style="font-size:var(--font-size-base)">{{ __('event.modal_edit_group_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('event.option-group.update', [$event->E_CODE, $grp->EOG_ID]) }}">
                @csrf @method('PATCH')
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.group_nom_label') }} <span class="text-danger">*</span></label>
                        <input name="EOG_TITLE" type="text" class="form-control form-control-sm" maxlength="80" value="{{ $grp->EOG_TITLE }}" required>
                    </div>
                    <div>
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.group_order_label') }}</label>
                        <input name="EOG_ORDER" type="number" class="form-control form-control-sm" min="1" max="99" value="{{ $grp->EOG_ORDER }}">
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary">{{ __('common.save') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

{{-- Add option --}}
<div class="modal fade" id="addOptionModal" tabindex="-1" aria-hidden="true" data-ob-url="modal=add-option">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" style="font-size:var(--font-size-base)">{{ __('event.modal_add_option_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('event.option.store', $event->E_CODE) }}">
                @csrf
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.option_nom_label') }} <span class="text-danger">*</span></label>
                        <input name="EO_TITLE" type="text" class="form-control form-control-sm" maxlength="80" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.option_type_label') }} <span class="text-danger">*</span></label>
                        <select name="EO_TYPE" class="form-select form-select-sm" required>
                            <option value="checkbox">{{ __('event.opt_type_checkbox_long') }}</option>
                            <option value="text">{{ __('event.opt_type_text_long') }}</option>
                            <option value="textnum">{{ __('event.opt_type_textnum_long') }}</option>
                            <option value="dropdown">{{ __('event.opt_type_dropdown_long') }}</option>
                            <option value="date">{{ __('event.opt_type_date_long') }}</option>
                            <option value="hour">{{ __('event.opt_type_hour_long') }}</option>
                        </select>
                    </div>
                    @if($optionGroups->isNotEmpty())
                    <div class="mb-2">
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.option_group_label') }}</label>
                        <select name="EOG_ID" class="form-select form-select-sm">
                            <option value="">{{ __('event.option_no_group') }}</option>
                            @foreach($optionGroups as $grp)
                                <option value="{{ $grp->EOG_ID }}">{{ $grp->EOG_TITLE }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif
                    <div class="mb-2">
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.option_order_label') }}</label>
                        <input name="EO_ORDER" type="number" class="form-control form-control-sm" min="1" max="99" value="1">
                    </div>
                    <div>
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.option_desc_label') }}</label>
                        <textarea name="EO_COMMENT" class="form-control form-control-sm" rows="2" maxlength="255"></textarea>
                    </div>
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-plus me-1"></i> {{ __('common.create') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Edit option (one modal per option) --}}
@foreach($eventOptions as $opt)
<div class="modal fade" id="editOptionModal-{{ $opt->EO_ID }}" tabindex="-1" aria-hidden="true" data-ob-url="modal=edit-option&item={{ $opt->EO_ID }}">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" style="font-size:var(--font-size-base)">{{ __('event.modal_edit_option_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('event.option.update', [$event->E_CODE, $opt->EO_ID]) }}">
                @csrf @method('PATCH')
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.option_nom_label') }} <span class="text-danger">*</span></label>
                        <input name="EO_TITLE" type="text" class="form-control form-control-sm" maxlength="80" value="{{ $opt->EO_TITLE }}" required>
                    </div>
                    <div class="mb-2">
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.option_type_label') }} <span class="text-danger">*</span></label>
                        <select name="EO_TYPE" class="form-select form-select-sm" required>
                            @foreach(['checkbox'=>__('event.opt_type_checkbox_long'),'text'=>__('event.opt_type_text_long'),'textnum'=>__('event.opt_type_textnum_long'),'dropdown'=>__('event.opt_type_dropdown_long'),'date'=>__('event.opt_type_date_long'),'hour'=>__('event.opt_type_hour_long')] as $v => $lbl)
                                <option value="{{ $v }}" @selected($opt->EO_TYPE === $v)>{{ $lbl }}</option>
                            @endforeach
                        </select>
                    </div>
                    @if($optionGroups->isNotEmpty())
                    <div class="mb-2">
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.option_group_label') }}</label>
                        <select name="EOG_ID" class="form-select form-select-sm">
                            <option value="">{{ __('event.option_no_group') }}</option>
                            @foreach($optionGroups as $grp)
                                <option value="{{ $grp->EOG_ID }}" @selected($opt->EOG_ID == $grp->EOG_ID)>{{ $grp->EOG_TITLE }}</option>
                            @endforeach
                        </select>
                    </div>
                    @endif
                    <div class="mb-2">
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.option_order_label_short') }}</label>
                        <input name="EO_ORDER" type="number" class="form-control form-control-sm" min="1" max="99" value="{{ $opt->EO_ORDER }}">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" style="font-size:var(--font-size-sm)">{{ __('event.option_desc_label') }}</label>
                        <textarea name="EO_COMMENT" class="form-control form-control-sm" rows="2" maxlength="255">{{ $opt->EO_COMMENT }}</textarea>
                    </div>
                    {{-- Dropdown choices management --}}
                    @if($opt->EO_TYPE === 'dropdown')
                    <hr>
                    <p class="mb-2" style="font-size:var(--font-size-sm)"><strong>{{ __('event.dropdown_choices_heading') }}</strong></p>
                    @foreach($opt->dropdown_choices->skip(1) as $dc)
                    <div class="d-flex gap-1 align-items-center mb-1">
                        <span class="flex-grow-1" style="font-size:var(--font-size-sm)">{{ $dc->EOD_TEXTE }}</span>
                        <form method="POST"
                              action="{{ route('event.option.choice.destroy', [$event->E_CODE, $opt->EO_ID, $dc->EOD_ID]) }}"
                              data-confirm="{{ __('event.confirm_delete_choice') }}">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-xs btn-light text-danger" title="{{ __('common.delete') }}">
                                <i class="fas fa-times"></i>
                            </button>
                        </form>
                    </div>
                    @endforeach
                    <form method="POST"
                          action="{{ route('event.option.choice.store', [$event->E_CODE, $opt->EO_ID]) }}"
                          class="d-flex gap-1 mt-2">
                        @csrf
                        <input name="EOD_TEXTE" type="text" class="form-control form-control-sm" maxlength="80" placeholder="{{ __('event.choice_placeholder') }}" required>
                        <input name="EOD_ORDER" type="number" class="form-control form-control-sm" min="1" max="99" value="1" style="width:60px" title="{{ __('event.th_order') }}">
                        <button type="submit" class="btn btn-sm btn-success" title="{{ __('common.add') }}" aria-label="{{ __('common.add') }}"><i class="fas fa-plus"></i></button>
                    </form>
                    @endif
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary">{{ __('common.save') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

@endif {{-- permission 15 --}}

{{-- Participant choices modals (perm 15 or self, shown for enrolled participants with options) --}}
@if($eventOptions->isNotEmpty())
@foreach($participants as $p)
@php $isSelf = auth()->id() === (int)$p->P_ID; @endphp
@if(auth()->user()->hasPermission(15) || $isSelf)
<div class="modal fade" id="choicesModal-{{ $p->P_ID }}" tabindex="-1" aria-hidden="true" data-ob-url="modal=edit-choices&item={{ $p->P_ID }}">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" style="font-size:var(--font-size-base)">
                    {{ __('event.choices_modal_heading') }} - {{ $p->P_PRENOM }} {{ $p->P_NOM }}
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form method="POST" action="{{ route('event.participant-choices.save', [$event->E_CODE, $p->P_ID]) }}">
                @csrf
                <div class="modal-body">
                    @php
                        $savedChoices = \Illuminate\Support\Facades\DB::table('evenement_option_choix')
                            ->where('E_CODE', $event->E_CODE)->where('P_ID', $p->P_ID)
                            ->pluck('EOC_VALUE', 'EO_ID');
                    @endphp
                    @foreach($eventOptions as $opt)
                    <div class="mb-3">
                        <label class="form-label" style="font-size:var(--font-size-sm)">
                            <strong>{{ $opt->EO_TITLE }}</strong>
                            @if($opt->EOG_TITLE) <span class="text-muted">({{ $opt->EOG_TITLE }})</span> @endif
                        </label>
                        @if($opt->EO_COMMENT)
                            <div class="form-text mb-1">{{ $opt->EO_COMMENT }}</div>
                        @endif
                        @include('event._option-field', ['opt' => $opt, 'saved' => $savedChoices[$opt->EO_ID] ?? null, 'fid' => 'opt-'.$p->P_ID.'-'.$opt->EO_ID])
                    </div>
                    @endforeach
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-success">{{ __('common.save') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endforeach
@endif

@if (auth()->user()->hasPermission(15) && $event->E_CANCELED)
    <div class="modal fade" id="notifyCancelModal" tabindex="-1" aria-hidden="true" data-ob-url="modal=cancel-event">
        <div class="modal-dialog">
            <form method="POST" class="modal-content" action="{{ route('event.notify', [$event->E_CODE, 'canceled']) }}">
                @csrf
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-ban me-2"></i>{{ __('event.notify_canceled') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted" style="font-size:var(--font-size-sm);">{{ __('event.notify_canceled_hint') }}</p>
                    <label class="form-label" for="cancelDetail">{{ __('event.notify_cancel_reason') }}</label>
                    <input type="text" class="form-control" id="cancelDetail" name="E_CANCEL_DETAIL" maxlength="50"
                           value="{{ $event->E_CANCEL_DETAIL }}">
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-success"><i class="fas fa-paper-plane me-1"></i>{{ __('event.notify_btn') }}</button>
                </div>
            </form>
        </div>
    </div>
@endif

@endsection

@push('scripts')
<script>window.EVT_SHOW_CONFIG = { participantsUrl: @json(url('/operations/events/' . $event->E_CODE . '/participants')), equipesUrl: @json(url('/operations/events/' . $event->E_CODE . '/teams')) };</script>
@vite(['resources/js/ob-event-show.js', 'resources/js/ob-pdf-attestation.js', 'resources/js/ob-mini-map.js'])
@if(auth()->user()->hasPermission(15))
<script>
function openEditLogModal(log) {
    const fmt = (dt) => dt ? dt.replace(' ', 'T').substring(0, 16) : '';
    document.getElementById('editLogTelCode').value  = log.TEL_CODE   ?? '';
    document.getElementById('editLogDebut').value    = fmt(log.EL_DEBUT);
    document.getElementById('editLogFin').value      = fmt(log.EL_FIN);
    document.getElementById('editLogSll').value      = (log.EL_SLL || '').slice(0, 5);
    document.getElementById('editLogTitle').value    = log.EL_TITLE   ?? '';
    document.getElementById('editLogComment').value  = log.EL_COMMENTAIRE ?? '';
    document.getElementById('editLogImportant').checked = !!parseInt(log.EL_IMPORTANT);
    document.getElementById('editLogForm').action =
        '{{ url('/operations/events') }}/' + {{ json_encode($event->E_CODE) }} + '/log/' + log.EL_ID;
    new bootstrap.Modal(document.getElementById('editLogModal')).show();
}
</script>
@endif
@endpush
