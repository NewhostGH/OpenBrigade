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
@use('Illuminate\Support\Str')
@extends('layout.app')

@section('title', $personnel->P_NOM . ' ' . $personnel->P_PRENOM . ' | Personnel | ' . config('app.name'))

@section('content')
@php
    // Locate on request: permission 41 in the member's section, someone else, reachable.
    $canLocate = auth()->id() !== $personnel->P_ID && auth()->user()->hasPermissionInSection(41, (int) $personnel->P_SECTION)
        && app(\App\Services\FeatureService::class)->isEnabled('geolocalize_enabled') && ($personnel->P_EMAIL || $personnel->P_PHONE);
@endphp

@php
    // Dossier tabs: one per section the file shows (same rules as the panes below).
    $dossierTabs = array_filter([
        'info' => ['label' => __('personnel.dossier_info')],
        'skills' => ['label' => __('personnel.dossier_competences'), 'count' => $personnel->qualifications->count()],
        'training' => ['label' => __('personnel.dossier_formations'), 'count' => $formations->count()],
        'dues' => ['label' => __('personnel.dossier_cotisations'), 'count' => $cotisations->count()],
        'participation' => ['label' => __('personnel.dossier_participation'), 'count' => $participation->count()],
        'issued-items' => ['label' => __('personnel.dossier_dotation'), 'count' => $tenues->count()],
        'documents' => ['label' => __('personnel.dossier_documents')],
        'expenses' => $memberExpenses !== null ? ['label' => __('personnel.dossier_notedfrais'), 'count' => $memberExpenses['notes']->count()] : null,
        'availability' => $memberAvailability !== null ? ['label' => __('personnel.dossier_disponibilite')] : null,
        'calendar' => $memberCalendar ? ['label' => __('personnel.dossier_calendrier')] : null,
        'absences' => $memberAbsences !== null ? ['label' => __('personnel.dossier_absences'), 'count' => $memberAbsences['absences']->count()] : null,
        'geo' => ['label' => __('personnel.dossier_geo')],
        'access' => ['label' => __('personnel.dossier_acces')],
        'contacts' => isset($contactHandles) && $contactHandles->isNotEmpty() ? ['label' => __('personnel.dossier_contacts')] : null,
        'custom-fields' => isset($customFields) && $customFields->isNotEmpty() ? ['label' => __('personnel.nav_custom_fields')] : null,
        'employment' => auth()->user()->hasPermission(2) && $personnel->P_STATUT === 'SAL' ? ['label' => __('personnel.dossier_salarie')] : null,
        'namesakes' => $homonyms->isNotEmpty() ? ['label' => __('personnel.dossier_homonymes'), 'count' => $homonyms->count()] : null,
        'history' => ['label' => __('personnel.dossier_historique')],
    ]);
    // A tab whose feature is switched off never shows, nor does its pane.
    $tabFeatures = ['skills' => 'competences', 'dues' => 'cotisations', 'participation' => 'activités', 'issued-items' => 'materiel',
        'expenses' => 'notes', 'availability' => 'disponibilites', 'calendar' => 'activités', 'absences' => 'disponibilites', 'geo' => 'geolocalize_enabled'];
    $dossierTabs = array_filter($dossierTabs, fn ($tab, $key) => ! isset($tabFeatures[$key]) || app(\App\Services\FeatureService::class)->isEnabled($tabFeatures[$key]), ARRAY_FILTER_USE_BOTH);
@endphp

<x-ob-pagebar :items="[
    ['label' => __('personnel.title'), 'url' => route('personnel.index')],
    ['label' => $personnel->P_NOM . ' ' . $personnel->P_PRENOM],
]">

        <a href="{{ route('personnel.show', [$personnel, 'modal' => 'edit']) }}" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-edit me-1"></i> {{ __('personnel.btn_edit') }}
        </a>
        @if(auth()->id() !== $personnel->P_ID && auth()->user()->hasPermission(43) && ($personnel->P_EMAIL || $personnel->P_PHONE))
        <a href="{{ route('communication.compose', ['to' => $personnel->P_ID]) }}" class="btn btn-sm btn-outline-secondary noprint" title="{{ __('message.compose_write_member') }}" aria-label="{{ __('message.compose_write_member') }}">
            <i class="fas fa-paper-plane" aria-hidden="true"></i>
        </a>
        @endif
        @if(auth()->id() === $personnel->P_ID || auth()->user()->hasPermission(2))
        <a href="{{ route('personnel.preferences', $personnel) }}" class="btn btn-sm btn-outline-secondary noprint" title="{{ __('personnel.btn_preferences_title') }}" aria-label="{{ __('personnel.btn_preferences_title') }}">
            <i class="fas fa-sliders-h" aria-hidden="true"></i>
        </a>
        @endif
        <div class="dropdown">
            <button class="btn btn-sm btn-outline-secondary dropdown-toggle" type="button"
                    data-bs-toggle="dropdown" title="{{ __('personnel.btn_export_title') }}">
                <i class="fas fa-download"></i>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li>
                    <a class="dropdown-item" href="{{ route('personnel.vcard', $personnel) }}">
                        <i class="fas fa-address-card me-2 text-muted"></i> {{ __('personnel.export_vcard') }}
                    </a>
                </li>
                @if(auth()->id() === $personnel->P_ID || auth()->user()->hasPermission(14))
                <li>
                    <a class="dropdown-item" href="{{ route('personnel.qr-code', $personnel) }}">
                        <i class="fas fa-qrcode me-2 text-muted"></i> {{ __('personnel.qr_menu') }}
                    </a>
                </li>
                @endif
                <li>
                    <button type="button" class="dropdown-item" data-livret-btn
                        onclick="window.__downloadLivretPdf && window.__downloadLivretPdf({{ $personnel->P_ID }})">
                        <i class="fas fa-file-pdf me-2 text-danger"></i> {{ __('personnel.export_livret') }}
                    </button>
                </li>
                <li>
                    <a class="dropdown-item" href="{{ route('personnel.card', $personnel) }}">
                        <i class="fas fa-id-card me-2 text-danger" aria-hidden="true"></i> {{ __('personnel.export_carte') }}
                    </a>
                </li>
            </ul>
        </div>
        @if (auth()->id() !== $personnel->P_ID && auth()->user()->hasPermissionInSection(2, (int) $personnel->P_SECTION))
            <a href="{{ route('personnel.data', $personnel->P_ID) }}" class="btn btn-sm btn-outline-secondary noprint" title="{{ __('gdpr.member_data') }}" aria-label="{{ __('gdpr.member_data') }}">
                <i class="fas fa-file-export"></i>
            </a>
        @endif
        @if (app(\App\Services\PersonalDataService::class)->canAnonymise(auth()->user(), (object) $personnel->getAttributes()))
            <form method="POST" action="{{ route('personnel.anonymise', $personnel->P_ID) }}" class="d-inline noprint" data-confirm="{{ __('gdpr.anonymise_confirm') }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-user-slash me-1"></i>{{ __('gdpr.anonymise') }}</button>
            </form>
        @endif
        <a href="{{ route('personnel.index') }}" class="btn btn-sm btn-outline-secondary" title="{{ __('common.back') }}" aria-label="{{ __('common.back') }}">
            <i class="fas fa-arrow-left" aria-hidden="true"></i>
        </a>
</x-ob-pagebar>

<div class="mx-2 mx-sm-3 ob-casefile">
    <aside class="ob-casefile-leaf">
    @include('personnel._casefile-cover', ['participationCount' => $participation->count(), 'editing' => false])
    </aside>
    <div class="ob-casefile-leaf ob-casefile-back">
    <div class="ob-casefile-tab" aria-hidden="true">{{ __('personnel.casefile_tab', ['code' => $personnel->P_CODE]) }}</div>

    <div class="ob-casefile-drawer" data-ob-casefile data-casefile-url data-close-label="{{ __('personnel.casefile_file_back') }}">
    <div class="ob-casefile-index" role="tablist" aria-multiselectable="true">
        <button type="button" class="ob-casefile-divider ob-casefile-divider-all" data-casefile-all role="tab" aria-selected="false">{{ __('personnel.casefile_all') }}</button>
        @foreach ($dossierTabs as $key => $tab)
            <button type="button" class="ob-casefile-divider {{ $loop->first ? 'active' : '' }}" role="tab" data-folder="{{ $key }}"
                    aria-selected="{{ $loop->first ? 'true' : 'false' }}">{{ $tab['label'] }}@if (! empty($tab['count']))<span class="ob-casefile-count">{{ $tab['count'] }}</span>@endif</button>
        @endforeach
    </div>
    <div class="ob-casefile-pages">


            {{-- ▸ Information ─────────────────────────────────────────────── --}}
            <div id="section-info" data-folder-pane="info">
                <x-ob-card class="mb-3" :title="__('personnel.section_coordonnees')" icon="address-book">
                    <dl class="ob-info-grid mb-0">
                        <div class="ob-info-item">
                            <dt>{{ __('personnel.field_email') }}</dt>
                            <dd>
                                @if ($personnel->P_EMAIL)
                                    <a href="mailto:{{ $personnel->P_EMAIL }}">{{ $personnel->P_EMAIL }}</a>
                                @else {{ __('common.empty_value') }}
                                @endif
                            </dd>
                        </div>
                        <div class="ob-info-item">
                            <dt>{{ __('personnel.field_telephone') }}</dt>
                            <dd>{{ $personnel->P_PHONE ?: __('common.empty_value') }}</dd>
                        </div>
                        <div class="ob-info-item">
                            <dt>{{ __('personnel.field_portable') }}</dt>
                            <dd>{{ $personnel->P_PHONE2 ?: __('common.empty_value') }}</dd>
                        </div>
                        <div class="ob-info-item">
                            <dt>{{ __('personnel.field_adresse') }}</dt>
                            <dd>
                                @if ($personnel->P_ADDRESS || $personnel->P_ZIP_CODE || $personnel->P_CITY)
                                    {{ $personnel->P_ADDRESS }}<br>
                                    {{ $personnel->P_ZIP_CODE }} {{ $personnel->P_CITY }}
                                    @if ($personnel->P_PAYS)<br>{{ $personnel->P_PAYS }}@endif
                                @else {{ __('common.empty_value') }}
                                @endif
                            </dd>
                        </div>
                        @if ($personnel->NPAI)
                        <div class="ob-info-item">
                            <dt>{{ __('personnel.field_npai') }}</dt>
                            <dd>
                                <span class="ob-badge ob-badge-bloqued">{{ __('personnel.badge_adresse_invalide') }}</span>
                                @if (!empty($personnel->DATE_NPAI))
                                    <small class="text-muted ms-1">{{ __('personnel.depuis_le', ['date' => \Carbon\Carbon::parse($personnel->DATE_NPAI)->format('d/m/Y')]) }}</small>
                                @endif
                            </dd>
                        </div>
                        @endif
                    </dl>
                </x-ob-card>

                <x-ob-card class="mb-3" :title="__('personnel.section_infos_perso')" icon="id-badge">
                    <dl class="ob-info-grid mb-0">
                        <div class="ob-info-item">
                            <dt>{{ __('personnel.field_date_naissance') }}</dt>
                            <dd>
                                {{ $personnel->P_BIRTHDATE?->format('d/m/Y') ?? __('common.empty_value') }}
                                @if ($personnel->P_BIRTHDATE)
                                    <small class="text-muted">({{ __('personnel.age_ans', ['age' => (int) $personnel->P_BIRTHDATE->diffInYears(now())]) }})</small>
                                @endif
                            </dd>
                        </div>
                        <div class="ob-info-item">
                            <dt>{{ __('personnel.field_lieu_naissance') }}</dt>
                            <dd>
                                {{ $personnel->P_BIRTHPLACE ?: __('common.empty_value') }}
                                @if ($personnel->P_BIRTH_DEP)
                                    <span class="text-muted">({{ $personnel->P_BIRTH_DEP }})</span>
                                @endif
                            </dd>
                        </div>
                        <div class="ob-info-item">
                            <dt>{{ __('personnel.field_nom_naissance') }}</dt>
                            <dd>{{ $personnel->P_NOM_NAISSANCE ?: __('common.empty_value') }}</dd>
                        </div>
                        <div class="ob-info-item">
                            <dt>{{ __('personnel.field_date_fin') }}</dt>
                            <dd>{{ $personnel->P_FIN?->format('d/m/Y') ?? __('common.empty_value') }}</dd>
                        </div>
                        <div class="ob-info-item">
                            <dt>{{ __('personnel.field_profession') }}</dt>
                            <dd>{{ $personnel->P_PROFESSION ?: __('common.empty_value') }}</dd>
                        </div>
                        @if ($personnel->P_LICENCE && app(\App\Services\FeatureService::class)->isEnabled('licences'))
                        <div class="ob-info-item">
                            <dt>{{ __('personnel.field_licence') }}</dt>
                            <dd>
                                {{ $personnel->P_LICENCE }}
                                @if ($personnel->P_LICENCE_DATE)
                                    <small class="text-muted">{{ __('personnel.licence_du', ['date' => $personnel->P_LICENCE_DATE->format('d/m/Y')]) }}</small>
                                @endif
                                @if ($personnel->P_LICENCE_EXPIRY)
                                    <br><small class="{{ $personnel->P_LICENCE_EXPIRY->isPast() ? 'text-danger fw-bold' : 'text-muted' }}">
                                        {{ __('personnel.licence_exp', ['date' => $personnel->P_LICENCE_EXPIRY->format('d/m/Y')]) }}
                                    </small>
                                @endif
                            </dd>
                        </div>
                        @endif
                    </dl>
                </x-ob-card>

                @if ($personnel->P_RELATION_NOM || $personnel->P_RELATION_PRENOM || $personnel->P_RELATION_PHONE)
                <x-ob-card class="mb-3" :title="__('personnel.section_urgence')" icon="phone-alt">
                    <dl class="ob-info-grid mb-0">
                        <div class="ob-info-item">
                            <dt>{{ __('personnel.field_nom') }}</dt>
                            <dd>{{ trim($personnel->P_RELATION_PRENOM . ' ' . $personnel->P_RELATION_NOM) ?: __('common.empty_value') }}</dd>
                        </div>
                        <div class="ob-info-item">
                            <dt>{{ __('personnel.field_telephone') }}</dt>
                            <dd>{{ $personnel->P_RELATION_PHONE ?: __('common.empty_value') }}</dd>
                        </div>
                        @if ($personnel->P_RELATION_MAIL)
                        <div class="ob-info-item">
                            <dt>{{ __('personnel.field_email') }}</dt>
                            <dd><a href="mailto:{{ $personnel->P_RELATION_MAIL }}">{{ $personnel->P_RELATION_MAIL }}</a></dd>
                        </div>
                        @endif
                    </dl>
                </x-ob-card>
                @endif

                @if ($personnel->OBSERVATION)
                <x-ob-card class="mb-3" :title="__('personnel.section_notes')" icon="sticky-note">
                    <p class="mb-0" style="font-size:var(--font-size-sm); white-space:pre-wrap;">{{ $personnel->OBSERVATION }}</p>
                </x-ob-card>
                @endif
            </div>{{-- /section-info --}}

            {{-- ▸ Compétences ─────────────────────────────────────────────── --}}
            @if (isset($dossierTabs['skills']))
            <div id="section-skills" data-folder-pane="skills" hidden>
                <x-ob-card class="mb-3" icon="certificate" body-class="ob-widget-card-body p-0">
                    <x-slot:title>{{ __('personnel.section_competences') }}
                            @if($personnel->qualifications->isNotEmpty())
                                <span class="ob-badge ob-badge-archive ms-1">{{ $personnel->qualifications->count() }}</span>
                            @endif</x-slot:title>
                    @if ($editableCompetences !== [])
                    <x-slot:actions>
                        <button type="button" class="btn btn-sm btn-success noprint"
                                data-bs-toggle="modal" data-bs-target="#qualModal"
                                onclick="openQualModal(null)">
                            <i class="fas fa-plus me-1"></i> {{ __('common.add') }}
                        </button>
                    </x-slot:actions>
                    @endif
                    @if ($personnel->qualifications->isNotEmpty())
                        <table class="table table-sm table-hover align-middle mb-0" style="font-size:var(--font-size-sm);">
                            <thead style="background:var(--ob-header-solid);color:var(--ob-header-text);">
                                <tr>
                                    <th class="ps-3">{{ __('personnel.col_competence') }}</th>
                                    <th>{{ __('personnel.col_valeur') }}</th>
                                    <th>{{ __('personnel.col_expiration') }}</th>
                                    <th class="noprint" style="width:80px;"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($personnel->qualifications->sortBy('poste.TYPE') as $qual)
                                    @php
                                        $exp    = $qual->Q_EXPIRATION?->toDateString();
                                        $status = match(true) {
                                            $exp !== null && $exp < $today   => 'expired',
                                            $exp !== null && $exp <= $warn30 => 'expiring',
                                            default => 'ok',
                                        };
                                    @endphp
                                    <tr>
                                        <td class="ps-3">
                                            {{ $qual->poste?->TYPE ?? '?' }}
                                            @if ($qual->poste?->DESCRIPTION)
                                                <small class="text-muted">- {{ $qual->poste->DESCRIPTION }}</small>
                                            @endif
                                        </td>
                                        <td>{{ $qual->Q_VAL ?: __('common.empty_value') }}</td>
                                        <td>
                                            @if ($qual->Q_EXPIRATION)
                                                @php $cls = match($status) { 'expired' => 'text-danger fw-bold', 'expiring' => 'text-warning fw-bold', default => '' }; @endphp
                                                <span class="{{ $cls }}">
                                                    {{ $qual->Q_EXPIRATION->format('d/m/Y') }}
                                                    @if ($status === 'expired') <i class="fas fa-exclamation-triangle ms-1"></i>
                                                    @elseif ($status === 'expiring') <i class="fas fa-clock ms-1"></i>
                                                    @endif
                                                </span>
                                            @else <span class="text-muted">{{ __('common.empty_value') }}</span>
                                            @endif
                                        </td>
                                        <td class="text-end pe-3 noprint">
                                            @if (in_array((int) $qual->PS_ID, $editableCompetences, true))
                                            <button type="button" class="btn btn-xs btn-light py-0 px-1 me-1"
                                                    data-bs-toggle="modal" data-bs-target="#qualModal"
                                                    onclick="openQualModal({
                                                        ps_id: {{ $qual->PS_ID }},
                                                        q_val: {{ json_encode($qual->Q_VAL ?? '') }},
                                                        q_exp: {{ json_encode($qual->Q_EXPIRATION?->format('Y-m-d') ?? '') }},
                                                        label: {{ json_encode(\App\Support\Typography::join($qual->poste?->TYPE, $qual->poste?->DESCRIPTION)) }}
                                                    })" title="{{ __('common.edit') }}" aria-label="{{ __('common.edit') }}">
                                                <i class="fas fa-pen" aria-hidden="true"></i>
                                            </button>
                                            <form method="POST"
                                                  action="{{ route('personnel.qualification.destroy', [$personnel, $qual->PS_ID]) }}"
                                                  class="d-inline"
                                                  data-confirm="{{ __('personnel.confirm_del_competence') }}">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-xs btn-light py-0 px-1 text-danger" title="{{ __('common.delete') }}" aria-label="{{ __('common.delete') }}">
                                                    <i class="fas fa-trash" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <p class="ob-widget-empty p-3">{{ __('personnel.empty_competences') }}</p>
                    @endif
                </x-ob-card>
            </div>{{-- /section-skills --}}
            @endif

            {{-- ▸ Formations ──────────────────────────────────────────────── --}}
            <div id="section-training" data-folder-pane="training" hidden>
                <x-ob-card class="mb-3" icon="graduation-cap" body-class="ob-widget-card-body p-0">
                    <x-slot:title>{{ __('personnel.section_formations') }}
                            @if($formations->isNotEmpty())
                                <span class="ob-badge ob-badge-archive ms-1">{{ $formations->count() }}</span>
                            @endif</x-slot:title>
                    <x-slot:actions>
                        <div class="d-flex gap-2">
                            @if($formations->isNotEmpty())
                                <a href="{{ route('personnel.export.formations', $personnel) }}"
                                   class="btn btn-sm btn-outline-secondary noprint" title="{{ __('personnel.export_formations_title') }}">
                                    <i class="fas fa-file-excel"></i>
                                </a>
                            @endif
                            @if(auth()->user()->hasPermission(4))
                                <button type="button" class="btn btn-sm btn-success noprint"
                                        data-bs-toggle="modal" data-bs-target="#addTrainingModal">
                                    <i class="fas fa-plus me-1"></i> {{ __('common.add') }}
                                </button>
                            @endif
                        </div>
                    </x-slot:actions>
                    @if($formations->isNotEmpty())
                        <table class="table table-sm table-hover align-middle mb-0" style="font-size:var(--font-size-sm);">
                            <thead style="background:var(--ob-header-solid);color:var(--ob-header-text);">
                                <tr>
                                    <th class="ps-3">{{ __('personnel.col_date') }}</th>
                                    <th>{{ __('personnel.col_competence') }}</th>
                                    <th>{{ __('personnel.col_type') }}</th>
                                    <th>{{ __('personnel.col_diplome') }}</th>
                                    <th>{{ __('personnel.col_lieu') }}</th>
                                    <th>{{ __('personnel.col_delivre_par') }}</th>
                                    <th>{{ __('personnel.col_commentaire') }}</th>
                                    @if(auth()->user()->hasPermission(4))<th class="noprint" style="width:72px;"></th>@endif
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($formations as $pf)
                                    <tr>
                                        <td class="ps-3" style="white-space:nowrap">
                                            {{ $pf->PF_DATE ? \Carbon\Carbon::parse($pf->PF_DATE)->format('d/m/Y') : __('common.empty_value') }}
                                        </td>
                                        <td>
                                            <strong>{{ $pf->PS_TYPE }}</strong>
                                            @if($pf->PS_DESC)
                                                <small class="text-muted">- {{ $pf->PS_DESC }}</small>
                                            @endif
                                            @if($canAttest ?? false)
                                                <button type="button" class="btn btn-xs btn-light py-0 px-1 ms-1 noprint"
                                                        data-attestation-pdf="{{ route('attestation.record', $pf->PF_ID) }}" data-error="{{ __('attestation.error') }}"
                                                        title="{{ __('attestation.button_one') }}" aria-label="{{ __('attestation.button_one') }}">
                                                    <i class="fas fa-file-pdf text-danger"></i>
                                                </button>
                                            @endif
                                            @if($pf->E_CODE && in_array((int) $pf->E_CODE, $duplicatas ?? [], true))
                                                <a class="btn btn-xs btn-light py-0 px-1 ms-1 noprint" href="{{ route('personnel.diploma', [$personnel->P_ID, $pf->E_CODE]) }}"
                                                   title="{{ __('diploma.duplicata_button') }}" aria-label="{{ __('diploma.duplicata_button') }}">
                                                    <i class="fas fa-certificate text-primary" aria-hidden="true"></i>
                                                </a>
                                            @endif
                                        </td>
                                        <td>{{ $pf->TF_LIBELLE }}</td>
                                        <td>{{ $pf->PF_DIPLOME ?: __('common.empty_value') }}</td>
                                        <td>{{ $pf->PF_LIEU ?: __('common.empty_value') }}</td>
                                        <td>{{ $pf->PF_RESPONSABLE ?: __('common.empty_value') }}</td>
                                        <td>{{ $pf->PF_COMMENT ?: __('common.empty_value') }}</td>
                                        @if(auth()->user()->hasPermission(4))
                                            <td class="text-end pe-2 noprint">
                                                <button type="button"
                                                        class="btn btn-xs btn-light py-0 px-1 me-1"
                                                        onclick="openEditTrainingModal({{ json_encode([
                                                            'pf_id'          => $pf->PF_ID,
                                                            'ps_id'          => $pf->PS_ID,
                                                            'tf_code'        => $pf->TF_CODE,
                                                            'pf_date'        => $pf->PF_DATE,
                                                            'pf_lieu'        => $pf->PF_LIEU ?? '',
                                                            'pf_responsable' => $pf->PF_RESPONSABLE ?? '',
                                                            'pf_diplome'     => $pf->PF_DIPLOME ?? '',
                                                            'pf_comment'     => $pf->PF_COMMENT ?? '',
                                                        ]) }})" title="{{ __('common.edit') }}" aria-label="{{ __('common.edit') }}">
                                                    <i class="fas fa-edit"></i>
                                                </button>
                                                <form method="POST"
                                                      action="{{ route('personnel.training.destroy', [$personnel, $pf->PF_ID]) }}"
                                                      class="d-inline"
                                                      data-confirm="{{ __('personnel.confirm_del_formation') }}">
                                                    @csrf @method('DELETE')
                                                    <button type="submit" class="btn btn-xs btn-light py-0 px-1 text-danger" title="{{ __('common.delete') }}" aria-label="{{ __('common.delete') }}">
                                                        <i class="fas fa-trash"></i>
                                                    </button>
                                                </form>
                                            </td>
                                        @endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <p class="ob-widget-empty p-3">{{ __('personnel.empty_formations') }}</p>
                    @endif
                </x-ob-card>
            </div>{{-- /section-training --}}

            {{-- ▸ Cotisations ────────────────────────────────────────────── --}}
            @if (isset($dossierTabs['dues']))
            <div id="section-dues" data-folder-pane="dues" hidden>
                <x-ob-card class="mb-3" icon="euro-sign" body-class="ob-widget-card-body p-0">
                    <x-slot:title>{{ __('personnel.section_cotisations') }}
                            @if($cotisations->isNotEmpty())
                                <span class="ob-badge ob-badge-archive ms-1">{{ $cotisations->count() }}</span>
                            @endif</x-slot:title>
                    <x-slot:actions>
                        @if($fiscalYear ?? null)
                            <button type="button" class="btn btn-sm btn-outline-secondary noprint me-1"
                                    data-attestation-pdf="{{ route('attestation.fiscal', [$personnel->P_ID, 'year' => $fiscalYear]) }}" data-error="{{ __('attestation.error') }}"
                                    title="{{ __('attestation.button_fiscal_hint', ['year' => $fiscalYear]) }}">
                                <i class="fas fa-file-pdf me-1 text-danger"></i>{{ __('attestation.button_fiscal', ['year' => $fiscalYear]) }}
                            </button>
                        @endif
                        @if($duesDocuments ?? false)
                            <a class="btn btn-sm btn-outline-secondary noprint me-1" href="{{ route('attestation.welcome-letter', $personnel->P_ID) }}"
                               title="{{ __('convention.member_letter.button_hint') }}">
                                <i class="fas fa-envelope-open-text me-1" aria-hidden="true"></i>{{ __('convention.member_letter.button') }}
                            </a>
                            <button type="button" class="btn btn-sm btn-outline-secondary noprint me-1"
                                    data-attestation-pdf="{{ route('attestation.membership', $personnel->P_ID) }}" data-error="{{ __('attestation.error') }}"
                                    title="{{ __('attestation.button_membership_hint') }}">
                                <i class="fas fa-file-pdf me-1 text-danger" aria-hidden="true"></i>{{ __('attestation.button_membership') }}
                            </button>
                        @endif
                        <button type="button" class="btn btn-sm btn-success noprint"
                                data-bs-toggle="modal" data-bs-target="#cotisModal"
                                onclick="openCotisModal(null)">
                            <i class="fas fa-plus me-1"></i> {{ __('common.add') }}
                        </button>
                    </x-slot:actions>
                    @if ($cotisations->isNotEmpty())
                        <table class="table table-sm table-hover align-middle mb-0" style="font-size:var(--font-size-sm);">
                            <thead style="background:var(--ob-header-solid);color:var(--ob-header-text);">
                                <tr>
                                    <th class="ps-3">{{ __('personnel.col_annee') }}</th>
                                    <th>{{ __('personnel.col_periode') }}</th>
                                    <th>{{ __('personnel.col_date') }}</th>
                                    <th class="text-end">{{ __('personnel.col_montant') }}</th>
                                    <th>{{ __('personnel.col_mode') }}</th>
                                    <th>{{ __('personnel.col_commentaire') }}</th>
                                    <th class="noprint" style="width:110px;"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($cotisations as $cotis)
                                    <tr>
                                        <td class="ps-3">{{ $cotis->ANNEE }}</td>
                                        <td>{{ $cotis->PERIODE_CODE ?: __('common.empty_value') }}</td>
                                        <td>{{ $cotis->PC_DATE?->format('d/m/Y') ?? __('common.empty_value') }}</td>
                                        <td class="text-end {{ $cotis->REMBOURSEMENT ? 'text-danger' : '' }}">
                                            @if ($cotis->REMBOURSEMENT)
                                                <span class="badge bg-warning text-dark me-1">{{ __('personnel.label_remb') }}</span>
                                            @endif
                                            {{ \App\Support\Money::format($cotis->MONTANT) }}
                                        </td>
                                        <td>{{ $cotis->typePaiement?->TP_DESCRIPTION ?? __('common.empty_value') }}</td>
                                        <td class="text-muted">{{ $cotis->COMMENTAIRE ?: '' }}</td>
                                        <td class="text-end pe-3 noprint">
                                            @if(($duesDocuments ?? false) && ! $cotis->REMBOURSEMENT)
                                                <button type="button" class="btn btn-xs btn-light py-0 px-1 me-1"
                                                        data-attestation-pdf="{{ route('attestation.dues-invoice', [$personnel->P_ID, $cotis->PC_ID]) }}" data-error="{{ __('attestation.error') }}"
                                                        title="{{ __('attestation.button_invoice') }}" aria-label="{{ __('attestation.button_invoice') }}">
                                                    <i class="fas fa-file-pdf text-danger" aria-hidden="true"></i>
                                                </button>
                                            @endif
                                            <button type="button" class="btn btn-xs btn-light py-0 px-1 me-1"
                                                    data-bs-toggle="modal" data-bs-target="#cotisModal"
                                                    onclick="openCotisModal({
                                                        pc_id: {{ $cotis->PC_ID }},
                                                        annee: {{ $cotis->ANNEE }},
                                                        periode: {{ json_encode($cotis->PERIODE_CODE ?? '') }},
                                                        date: {{ json_encode($cotis->PC_DATE?->format('Y-m-d') ?? '') }},
                                                        montant: {{ (float)$cotis->MONTANT }},
                                                        tp_id: {{ $cotis->TP_ID ?: 'null' }},
                                                        remb: {{ $cotis->REMBOURSEMENT ? 'true' : 'false' }},
                                                        comment: {{ json_encode($cotis->COMMENTAIRE ?? '') }}
                                                    })" title="{{ __('common.edit') }}" aria-label="{{ __('common.edit') }}">
                                                <i class="fas fa-pen" aria-hidden="true"></i>
                                            </button>
                                            <form method="POST"
                                                  action="{{ route('personnel.dues.destroy', [$personnel, $cotis->PC_ID]) }}"
                                                  class="d-inline"
                                                  data-confirm="{{ __('personnel.confirm_del_cotisation') }}">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-xs btn-light py-0 px-1 text-danger" title="{{ __('common.delete') }}" aria-label="{{ __('common.delete') }}">
                                                    <i class="fas fa-trash" aria-hidden="true"></i>
                                                </button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot>
                                <tr class="fw-bold">
                                    <td colspan="3" class="text-end ps-3"
                                        style="font-size:var(--font-size-xs);color:var(--ob-muted);">{{ __('personnel.total_net') }}</td>
                                    <td class="text-end {{ $personnel->cotis_net < 0 ? 'text-danger' : '' }}">
                                        {{ \App\Support\Money::format($personnel->cotis_net) }}
                                    </td>
                                    <td colspan="3"></td>
                                </tr>
                            </tfoot>
                        </table>
                    @else
                        <p class="ob-widget-empty p-3">{{ __('personnel.empty_cotisations') }}</p>
                    @endif
                </x-ob-card>

                {{-- Bank details for SEPA debits: permission 53 edits, the member reads their own. --}}
                @feature('bank_accounts')
                @if ($bankAccount !== false)
                @php
                    $mandateRef = app(\App\Services\GeneralSettingService::class)->string('sepa_mandate_prefix') . $personnel->P_ID;
                    $canEditBank = auth()->user()->hasPermission(53);
                @endphp
                <x-ob-card class="mb-3" :title="__('personnel.section_bank')" icon="university" body-class="p-3">
                    <p class="small text-muted mb-2">{{ __('personnel.bank_help', ['mandate' => $mandateRef]) }}</p>
                    @if ($canEditBank)
                        <form method="POST" action="{{ route('personnel.bank-account.update', $personnel) }}">
                            @csrf @method('PATCH')
                            <x-ob-form-errors bag="bank" class="mb-2"/>
                            <div class="row g-2 align-items-end">
                                <div class="col-12 col-md-7">
                                    <label class="form-label form-label-sm" for="bank-iban">{{ __('personnel.bank_iban') }}</label>
                                    <input type="text" id="bank-iban" name="IBAN" maxlength="42" autocomplete="off"
                                           class="form-control form-control-sm font-monospace"
                                           value="{{ old('IBAN', $bankAccount?->IBAN ? trim(chunk_split($bankAccount->IBAN, 4, ' ')) : '') }}"
                                           placeholder="{{ __('personnel.bank_iban_placeholder') }}">
                                </div>
                                <div class="col-7 col-md-3">
                                    <label class="form-label form-label-sm" for="bank-bic">{{ __('personnel.bank_bic') }}</label>
                                    <input type="text" id="bank-bic" name="BIC" maxlength="11" autocomplete="off"
                                           class="form-control form-control-sm font-monospace"
                                           value="{{ old('BIC', $bankAccount?->BIC) }}">
                                </div>
                                <div class="col-5 col-md-2">
                                    <button type="submit" class="btn btn-sm btn-primary w-100">
                                        <i class="fas fa-save me-1"></i>{{ __('common.save') }}
                                    </button>
                                </div>
                            </div>
                        </form>
                    @elseif ($bankAccount?->IBAN)
                        <dl class="ob-info-grid mb-0">
                            <div class="ob-info-item">
                                <dt>{{ __('personnel.bank_iban') }}</dt>
                                <dd class="font-monospace">{{ substr($bankAccount->IBAN, 0, 4) }} •••• {{ substr($bankAccount->IBAN, -4) }}</dd>
                            </div>
                            <div class="ob-info-item">
                                <dt>{{ __('personnel.bank_bic') }}</dt>
                                <dd class="font-monospace">{{ $bankAccount->BIC ?: __('common.empty_value') }}</dd>
                            </div>
                        </dl>
                    @else
                        <p class="ob-widget-empty mb-0">{{ __('personnel.bank_none') }}</p>
                    @endif
                    @if ($bankAccount?->UPDATE_DATE)
                        <div class="form-text">{{ __('personnel.bank_since', ['date' => \Carbon\Carbon::parse($bankAccount->UPDATE_DATE)->format('d/m/Y')]) }}</div>
                    @endif
                </x-ob-card>
                @endif
                @endfeature
            </div>{{-- /section-dues --}}
            @endif

            {{-- ▸ Participation ───────────────────────────────────────────── --}}
            @if (isset($dossierTabs['participation']))
            <div id="section-participation" data-folder-pane="participation" hidden>
                <x-ob-card class="mb-3" icon="calendar-check" body-class="ob-widget-card-body p-0">
                    <x-slot:title>{{ __('personnel.section_participation') }}
                            @if($participation->isNotEmpty())
                                <span class="ob-badge ob-badge-archive ms-1">{{ $participation->count() }}</span>
                            @endif</x-slot:title>
                    <x-slot:actions>
                        <div class="ob-widget-card-actions">
                            <a href="{{ route('personnel.export.meetings', $personnel) }}"
                               class="btn btn-sm btn-light" title="{{ __('personnel.export_meetings_title') }}">
                                <i class="fas fa-file-excel text-success"></i>
                            </a>
                        </div>
                    </x-slot:actions>
                    @if ($participation->isNotEmpty())
                        <table class="table table-sm table-hover align-middle mb-0" style="font-size:var(--font-size-sm);">
                            <thead style="background:var(--ob-header-solid);color:var(--ob-header-text);">
                                <tr>
                                    <th class="ps-3">{{ __('personnel.col_activite') }}</th>
                                    <th>{{ __('personnel.col_date') }}</th>
                                    <th class="text-end">{{ __('personnel.col_duree') }}</th>
                                    <th class="text-end">{{ __('personnel.col_km') }}</th>
                                    <th>{{ __('personnel.col_presence') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($participation as $ep)
                                    @php
                                        $presClass = match(true) {
                                            (bool) $ep->EP_ABSENT && !(bool) $ep->EP_EXCUSE => 'ob-badge-bloqued',
                                            (bool) $ep->EP_ABSENT && (bool) $ep->EP_EXCUSE  => 'ob-badge-ben',
                                            default => 'ob-badge-actif',
                                        };
                                        $presLbl = match(true) {
                                            (bool) $ep->EP_ABSENT && !(bool) $ep->EP_EXCUSE => __('personnel.presence_absent'),
                                            (bool) $ep->EP_ABSENT && (bool) $ep->EP_EXCUSE  => __('personnel.presence_excuse'),
                                            default => __('personnel.presence_present'),
                                        };
                                    @endphp
                                    <tr>
                                        <td class="ps-3">
                                            <a href="{{ route('event.show', $ep->E_CODE) }}" class="text-decoration-none">
                                                {{ $ep->E_LIBELLE ?: $ep->E_CODE }}
                                            </a>
                                        </td>
                                        <td style="color:var(--ob-muted)">
                                            {{ $ep->E_DATE_DEBUT ? \Carbon\Carbon::parse($ep->E_DATE_DEBUT)->format('d/m/Y') : __('common.empty_value') }}
                                        </td>
                                        <td class="text-end" style="color:var(--ob-muted)">
                                            {{ $ep->EP_DUREE ? number_format((float) $ep->EP_DUREE, 1) . ' h' : __('common.empty_value') }}
                                        </td>
                                        <td class="text-end" style="color:var(--ob-muted)">
                                            {{ $ep->EP_KM ? $ep->EP_KM . ' km' : __('common.empty_value') }}
                                        </td>
                                        <td><span class="ob-badge {{ $presClass }}">{{ $presLbl }}</span></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        @if ($participation->count() >= 50)
                            <p class="p-3 mb-0 text-muted" style="font-size:var(--font-size-xs);">
                                {{ __('personnel.participation_limit') }}
                            </p>
                        @endif
                    @else
                        <p class="ob-widget-empty p-3">{{ __('personnel.empty_participation') }}</p>
                    @endif
                </x-ob-card>
            </div>{{-- /section-participation --}}
            @endif

            {{-- ▸ Dotation ───────────────────────────────────────────────── --}}
            @if (isset($dossierTabs['issued-items']))
            <div id="section-issued-items" data-folder-pane="issued-items" hidden>
                <x-ob-card class="mb-3" :title="__('personnel.section_dotation')" icon="box" body-class="ob-widget-card-body p-0">
                    <x-slot:actions>
                        <div class="ob-widget-card-actions">
                            @if(auth()->user()->hasPermission(70) || auth()->id() == $personnel->P_ID)
                            <a href="{{ route('personnel.uniforms', $personnel) }}" class="btn btn-sm btn-outline-primary noprint">
                                <i class="fas fa-edit me-1"></i> {{ __('personnel.btn_gerer') }}
                            </a>
                            @endif
                        </div>
                    </x-slot:actions>
                    @if($tenues->isEmpty())
                        <p class="ob-widget-empty mb-0">{{ __('personnel.empty_dotation') }}</p>
                    @else
                        <table class="ob-table ob-table-sm w-100 mb-0">
                            <thead>
                                <tr>
                                    <th>{{ __('personnel.col_type_hab') }}</th>
                                    <th>{{ __('personnel.col_modele') }}</th>
                                    <th>{{ __('personnel.col_annee') }}</th>
                                    <th>{{ __('personnel.col_taille') }}</th>
                                    <th class="text-end">{{ __('personnel.col_nb') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($tenues as $t)
                                <tr>
                                    <td>{{ $t->TM_CODE }}</td>
                                    <td>{{ $t->MA_MODELE }}</td>
                                    <td>{{ $t->MA_ANNEE }}</td>
                                    <td>{{ $t->TV_NAME ?? __('common.empty_value') }}</td>
                                    <td class="text-end">{{ $t->MA_NB }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </x-ob-card>
            </div>{{-- /section-issued-items --}}
            @endif

            {{-- ▸ Documents ──────────────────────────────────────────────── --}}
            <div id="section-documents" data-folder-pane="documents" hidden>
                @if (! empty($attachments))
                    @include('attachments._panel', ['attachments' => $attachments])
                @endif
            </div>{{-- /section-documents --}}

            {{-- ▸ Notes de frais ─────────────────────────────────────────── --}}
            @if (isset($dossierTabs['expenses']))
            <div id="section-expenses" data-folder-pane="expenses" hidden>
                <x-ob-card class="mb-3" :title="__('personnel.section_notes_frais')" icon="receipt" body-class="ob-widget-card-body p-0">
                    @if ($memberExpenses['canCreate'])
                        <x-slot:actions>
                            <a href="{{ route('expense.index', ['modal' => 'add', 'person' => $personnel->P_ID]) }}" class="btn btn-sm btn-success noprint">
                                <i class="fas fa-plus me-1" aria-hidden="true"></i>{{ __('expense.new') }}
                            </a>
                        </x-slot:actions>
                    @endif
                    @if ($memberExpenses['notes']->isEmpty())
                        <p class="ob-widget-empty p-3 mb-0">{{ __('personnel.empty_notes_frais') }}</p>
                    @else
                        <table class="ob-table ob-table-sm w-100 mb-0">
                            <thead>
                                <tr>
                                    <th>{{ __('expense.col_number') }}</th>
                                    <th>{{ __('expense.col_date') }}</th>
                                    <th>{{ __('expense.col_status') }}</th>
                                    <th class="text-end">{{ __('expense.col_amount') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($memberExpenses['notes'] as $note)
                                    <tr>
                                        <td><a href="{{ route('expense.show', $note->NF_ID) }}" class="fw-semibold text-decoration-none">{{ app(\App\Services\ExpenseNoteService::class)->number($note) }}</a></td>
                                        <td>{{ \Carbon\Carbon::parse($note->NF_CREATE_DATE)->format('d/m/Y') }}</td>
                                        <td><x-ob-stamp :tone="['REMB' => 'ok', 'REJ' => 'red', 'ANN' => 'red'][$note->FS_CODE] ?? 'ink'">{{ __('expense.status.'.$note->FS_CODE) }}</x-ob-stamp></td>
                                        <td class="text-end">{{ number_format((float) $note->TOTAL_AMOUNT, 2, ',', "\u{202f}") }}&nbsp;€</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        <p class="p-3 mb-0 text-end">
                            <a href="{{ route('expense.index', ['person' => $personnel->P_ID]) }}" class="text-decoration-none">{{ __('personnel.see_all_expenses') }}</a>
                        </p>
                    @endif
                </x-ob-card>
            </div>{{-- /section-expenses --}}
            @endif

            {{-- ▸ Disponibilité ──────────────────────────────────────────── --}}
            @if (isset($dossierTabs['availability']))
            @php
                $av = $memberAvailability;
            @endphp
            <div id="section-availability" data-folder-pane="availability" hidden>
                <x-ob-card class="mb-3" :title="__('personnel.section_disponibilite')" icon="calendar-day">
                    <x-slot:actions>
                        <div class="btn-group btn-group-sm noprint" role="group" aria-label="{{ __('personnel.section_disponibilite') }}">
                            <a href="{{ route('personnel.show', [$personnel->P_ID, 'tab' => 'availability', 'month' => $av['month'] - 1]) }}" class="btn btn-light"
                               title="{{ __('common.previous') }}" aria-label="{{ __('common.previous') }}"><i class="fas fa-chevron-left" aria-hidden="true"></i></a>
                            <a href="{{ route('personnel.show', [$personnel->P_ID, 'tab' => 'availability']) }}" class="btn btn-light"
                               title="{{ __('availability.this_month') }}">{{ ucfirst($av['first']->locale('fr')->isoFormat('MMMM YYYY')) }}</a>
                            <a href="{{ route('personnel.show', [$personnel->P_ID, 'tab' => 'availability', 'month' => $av['month'] + 1]) }}" class="btn btn-light"
                               title="{{ __('common.next') }}" aria-label="{{ __('common.next') }}"><i class="fas fa-chevron-right" aria-hidden="true"></i></a>
                        </div>
                    </x-slot:actions>
                    <div class="d-flex flex-wrap gap-3 mb-2">
                        @foreach ($av['periods'] as $per)
                            <span class="ob-sp-legend-row" style="--slot-color:{{ $av['periodColor'][$per->DP_ID] }}"><x-ob-period-icon :code="$per->DP_CODE" /> {{ $per->DP_NAME }}</span>
                        @endforeach
                    </div>
                    @if ($av['canEdit'])
                        <p class="text-muted mb-2" style="font-size:var(--font-size-xs);">{{ __('personnel.availability_hint') }}</p>
                    @endif
                    <div class="ob-wallcal" id="av-grid" @if ($av['canEdit']) data-toggle-url="{{ route('availability.toggle') }}" data-person="{{ $personnel->P_ID }}" @endif>
                        @include('components.partials.ob-self-month', ['days' => $av['days'], 'first' => $av['first'], 'cellView' => 'availability._self-cell',
                            'data' => ['pid' => $av['pid'], 'periods' => $av['periods'], 'byPersonDate' => $av['byPersonDate'], 'blocked' => $av['blocked'],
                                'periodColor' => $av['periodColor'], 'readonly' => ! $av['canEdit']]])
                    </div>
                </x-ob-card>
            </div>{{-- /section-availability --}}
            @endif

            {{-- ▸ Calendrier ─────────────────────────────────────────────── --}}
            @if (isset($dossierTabs['calendar']))
            <div id="section-calendar" data-folder-pane="calendar" hidden>
                <x-ob-card class="mb-3" :title="__('personnel.section_calendrier')" icon="calendar">
                    <div id="member-calendar-people" class="d-none">
                        <input type="checkbox" data-sp-person value="{{ $personnel->P_ID }}" checked aria-hidden="true" tabindex="-1">
                    </div>
                    <div class="ob-wallcal">
                        <div data-ob-section-planning data-events-url="{{ route('planning.events') }}" data-filter="#member-calendar-people"></div>
                    </div>
                </x-ob-card>
            </div>{{-- /section-calendar --}}
            @endif

            {{-- ▸ Absences ───────────────────────────────────────────────── --}}
            @if (isset($dossierTabs['absences']))
            <div id="section-absences" data-folder-pane="absences" hidden>
                <x-ob-card class="mb-3" :title="__('personnel.section_absences')" icon="user-times" body-class="ob-widget-card-body p-0">
                    @if ($memberAbsences['canDeclare'])
                        <x-slot:actions>
                            <a href="{{ route('unavailability.index', ['modal' => 'add', 'person' => $personnel->P_ID, 'return' => 'member']) }}" class="btn btn-sm btn-success noprint">
                                <i class="fas fa-plus me-1" aria-hidden="true"></i>{{ __('unavailability.declare_absence') }}
                            </a>
                        </x-slot:actions>
                    @endif
                    @if ($memberAbsences['absences']->isEmpty())
                        <p class="ob-widget-empty p-3 mb-0">{{ __('personnel.empty_absences') }}</p>
                    @else
                        <table class="ob-table ob-table-sm w-100 mb-0">
                            <thead>
                                <tr>
                                    <th>{{ __('unavailability.col_type') }}</th>
                                    <th>{{ __('unavailability.col_start') }}</th>
                                    <th>{{ __('unavailability.col_end') }}</th>
                                    <th>{{ __('unavailability.col_status') }}</th>
                                    @if ($memberAbsences['isSelf'] || $memberAbsences['canManage'])
                                        <th>{{ __('unavailability.col_comment') }}</th>
                                    @endif
                                    <th><span class="visually-hidden">{{ __('common.actions') }}</span></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($memberAbsences['absences'] as $abs)
                                    @php
                                        $state = ['VAL' => ['state_accepted', 'ok'], 'REF' => ['state_rejected', 'red'], 'ANN' => ['state_cancelled', 'ink']][$abs->I_STATUS] ?? ['state_pending', 'ink'];
                                    @endphp
                                    <tr>
                                        <td>{{ $abs->TI_LIBELLE ?? __('common.empty_value') }}</td>
                                        <td>{{ \Carbon\Carbon::parse($abs->I_DEBUT)->format('d/m/Y') }}</td>
                                        <td>{{ $abs->I_FIN ? \Carbon\Carbon::parse($abs->I_FIN)->format('d/m/Y') : __('common.empty_value') }}</td>
                                        <td><x-ob-stamp :tone="$state[1]">{{ __('unavailability.'.$state[0]) }}</x-ob-stamp></td>
                                        @if ($memberAbsences['isSelf'] || $memberAbsences['canManage'])
                                            <td>{{ $abs->I_COMMENT }}</td>
                                        @endif
                                        <td>@include('unavailability._actions', ['i' => $abs, 'canManage' => $memberAbsences['canManage'], 'isSelf' => $memberAbsences['isSelf']])</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                </x-ob-card>
            </div>{{-- /section-absences --}}
            @endif

            {{-- ▸ Géolocalisation ────────────────────────────────────────── --}}
            @if (isset($dossierTabs['geo']))
            <div id="section-geo" data-folder-pane="geo" hidden>
                <x-ob-card class="mb-3" :title="__('personnel.section_geo')" icon="map-marker-alt">
                    <x-slot:actions>
                        @if ($canLocate)
                            <button type="button" class="btn btn-sm btn-outline-primary noprint" data-bs-toggle="modal" data-bs-target="#locateModal">
                                <i class="fas fa-satellite-dish me-1" aria-hidden="true"></i>{{ __('locate.ask') }}
                            </button>
                        @endif
                        <a href="{{ route('geolocation.members') }}" class="btn btn-sm btn-light noprint">
                            <i class="fas fa-map-marked-alt me-1"></i> {{ __('personnel.btn_carte_globale') }}
                        </a>
                    </x-slot:actions>
                    @if ($gps && $gps->LAT && $gps->LNG)
                        <dl class="ob-info-grid mb-0">
                            <div class="ob-info-item">
                                <dt>{{ __('personnel.field_coordonnees') }}</dt>
                                <dd>{{ number_format((float)$gps->LAT, 5) }}, {{ number_format((float)$gps->LNG, 5) }}</dd>
                            </div>
                            <div class="ob-info-item">
                                <dt>{{ __('personnel.field_adresse') }}</dt>
                                <dd>{{ $gps->ADDRESS ?: __('common.empty_value') }}</dd>
                            </div>
                            <div class="ob-info-item">
                                <dt>{{ __('personnel.field_derniere_maj') }}</dt>
                                <dd>{{ $gps->DATE_LOC ? date('d/m/Y H:i', strtotime($gps->DATE_LOC)) : __('common.empty_value') }}</dd>
                            </div>
                        </dl>
                    @else
                        <p class="ob-widget-empty mb-0">{{ __('personnel.empty_gps') }}</p>
                    @endif
                </x-ob-card>
            </div>{{-- /section-geo --}}
            @endif

            {{-- ▸ Accès ─────────────────────────────────────────────────── --}}
            <div id="section-access" data-folder-pane="access" hidden>
                <div class="ob-widget-card mb-3">
                    <div class="ob-widget-card-header">
                        <div class="ob-widget-card-title"><i class="fas fa-shield-alt"></i> {{ __('personnel.section_acces') }}</div>
                        <div class="ob-widget-card-actions d-flex gap-2">
                            @if (auth()->user()->hasPermission(9) || auth()->user()->hasPermission(25))
                                <a href="{{ route('personnel.send-credentials.show', $personnel->P_ID) }}"
                                   class="btn btn-sm btn-outline-secondary">
                                    <i class="fas fa-key me-1"></i>{{ __('personnel.btn_identifiants') }}
                                </a>
                            @endif
                            @if (auth()->user()->hasPermission(9))
                                <a href="{{ route('personnel.show', [$personnel->P_ID, 'modal' => 'edit']) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="fas fa-pen me-1"></i>{{ __('personnel.btn_gerer_acces') }}
                                </a>
                            @endif
                        </div>
                    </div>
                    <div class="ob-widget-card-body">
                        <dl class="ob-info-grid mb-0">
                            <div class="ob-info-item">
                                <dt>{{ __('personnel.field_groupes_acces') }}</dt>
                                <dd>
                                    @forelse ($personnelGroups as $gname)
                                        <span class="ob-badge ob-badge-ext me-1">{{ $gname }}</span>
                                    @empty
                                        <span class="text-muted">{{ __('common.empty_value') }}</span>
                                    @endforelse
                                </dd>
                            </div>
                            <div class="ob-info-item">
                                <dt>{{ __('personnel.field_derniere_connexion') }}</dt>
                                <dd>{{ $personnel->P_LAST_CONNECT?->format('d/m/Y H:i') ?? __('personnel.stat_never') }}</dd>
                            </div>
                            <div class="ob-info-item">
                                <dt>{{ __('personnel.field_connexions') }}</dt>
                                <dd>{{ $personnel->P_NB_CONNECT ?? '0' }}</dd>
                            </div>
                            @if ($personnel->P_ACCEPT_DATE)
                            <div class="ob-info-item">
                                <dt>{{ __('personnel.field_charte_acceptee') }}</dt>
                                <dd>{{ $personnel->P_ACCEPT_DATE->format('d/m/Y H:i') }}</dd>
                            </div>
                            @endif
                            @if ($personnel->P_ACCEPT_DATE2)
                            <div class="ob-info-item">
                                <dt>{{ __('personnel.field_charte2_acceptee') }}</dt>
                                <dd>{{ $personnel->P_ACCEPT_DATE2->format('d/m/Y H:i') }}</dd>
                            </div>
                            @endif
                            <div class="ob-info-item">
                                <dt>{{ __('personnel.field_indicateurs') }}</dt>
                                <dd>
                                    @if ($personnel->P_HIDE)   <span class="ob-badge ob-badge-archive me-1">{{ __('personnel.badge_masque') }}</span> @endif
                                    @if ($personnel->P_NOSPAM) <span class="ob-badge ob-badge-archive me-1">{{ __('personnel.badge_nospam') }}</span> @endif
                                    @if ($personnel->NPAI)     <span class="ob-badge ob-badge-ben me-1">{{ __('personnel.field_npai') }}</span> @endif
                                    @if ($personnel->SUSPENDU) <span class="ob-badge ob-badge-bloqued me-1">{{ __('personnel.badge_suspendu') }}</span> @endif
                                    @if (!$personnel->P_HIDE && !$personnel->P_NOSPAM && !$personnel->NPAI && !$personnel->SUSPENDU)
                                        <span class="text-muted">{{ __('common.empty_value') }}</span>
                                    @endif
                                </dd>
                            </div>
                        </dl>
                    </div>

                    {{-- Section memberships (ob_personnel_section) --}}
                    @feature('multi_site')
                    <div class="ob-widget-card-subheader">
                        <div>
                            <i class="fas fa-sitemap me-1"></i> {{ __('personnel.section_sections') }}
                            @if ($personnel->section)
                                <span class="text-muted fw-normal ms-2" style="font-size:var(--font-size-sm);">
                                    {{ __('personnel.section_principale_label') }} <strong>{{ $personnel->section->S_CODE }}</strong>
                                    @if ($personnel->section->S_DESCRIPTION)
                                        <span class="fw-normal">{{ $personnel->section->S_DESCRIPTION }}</span>
                                    @endif
                                </span>
                            @endif
                        </div>
                    </div>
                    <div class="ob-widget-card-body">
                        @forelse ($personnelSections as $s)
                            <span class="ob-badge ob-badge-int me-1 mb-1">{{ $s->S_CODE }}{{ $s->S_DESCRIPTION ? \App\Support\Typography::dash() . $s->S_DESCRIPTION : '' }}</span>
                        @empty
                            <span class="text-muted" style="font-size:var(--font-size-sm);">{{ __('personnel.no_section_attribuee') }}</span>
                        @endforelse
                    </div>
                    @endfeature

                    {{-- Section-scoped organisational roles (ob_user_assignment), read-only;
                         edited from the member's CRUD form, "Accès" tab. --}}
                    <div class="ob-widget-card-subheader">
                        <div><i class="fas fa-user-tie me-1"></i> @feature('multi_site'){{ __('personnel.roles_par_section') }} @else {{ __('personnel.roles_organisationnels') }} @endfeature</div>
                    </div>
                    <div class="ob-widget-card-body p-0">
                        @if ($roleAssignments->isEmpty())
                            <div class="ob-widget-empty p-3">{{ __('personnel.empty_roles') }}</div>
                        @else
                            <table class="table table-sm mb-0">
                                <thead class="table-light">
                                    <tr>@feature('multi_site')<th>{{ __('personnel.col_section') }}</th>@endfeature<th>{{ __('personnel.col_role') }}</th></tr>
                                </thead>
                                <tbody>
                                @foreach ($roleAssignments as $a)
                                    <tr>
                                        @feature('multi_site')
                                        <td class="align-middle" style="font-size:var(--font-size-sm);">{{ $a->section_name }}</td>
                                        @endfeature
                                        <td class="align-middle" style="font-size:var(--font-size-sm);">{{ $a->role_name }}</td>
                                    </tr>
                                @endforeach
                                </tbody>
                            </table>
                        @endif
                    </div>
                </div>
            </div>{{-- /section-access --}}

            {{-- ▸ Identifiants de contact ────────────────────────────────── --}}
            @if(isset($contactHandles) && $contactHandles->isNotEmpty())
            <div id="section-contacts" data-folder-pane="contacts" hidden>
                <x-ob-card class="mb-3" :title="__('personnel.section_identifiants')" icon="address-card">
                    <form method="POST" action="{{ route('personnel.contacts.update', $personnel) }}">
                        @csrf
                        <div class="row g-2">
                            @foreach($contactHandles as $ct)
                            <div class="col-md-6">
                                <label class="form-label form-label-sm">
                                    <i class="{{ $ct->CT_ICON ?? 'fas fa-link' }} me-1"></i>
                                    {{ $ct->CONTACT_TYPE }}
                                </label>
                                <input type="text" name="c{{ $ct->CT_ID }}"
                                       value="{{ $ct->CONTACT_VALUE ?? '' }}"
                                       class="form-control form-control-sm"
                                       placeholder="{{ __('personnel.contact_placeholder', ['type' => $ct->CONTACT_TYPE]) }}">
                            </div>
                            @endforeach
                        </div>
                        <div class="mt-3">
                            <button type="submit" class="btn btn-sm btn-primary">
                                <i class="fas fa-save me-1"></i> {{ __('common.save') }}
                            </button>
                        </div>
                    </form>
                </x-ob-card>
            </div>{{-- /section-contacts --}}
            @endif

            {{-- ▸ Champs personnalisés (custom_field, defined in Admin > Paramétrage) --}}
            @if (isset($customFields) && $customFields->isNotEmpty())
            @php
                $cfEditable = $customFields->contains('editable', true);
            @endphp
            <div id="section-custom-fields" data-folder-pane="custom-fields" hidden>
                <x-ob-card class="mb-3" :title="__('personnel.section_custom_fields')" icon="list-alt">
                    <form method="POST" action="{{ route('personnel.custom-fields.update', $personnel) }}">
                        @csrf
                        <x-ob-form-errors bag="customFields" class="mb-3"/>
                        <div class="row g-3">
                            @foreach ($customFields as $cf)
                            @php
                                $name = 'cf'.$cf->CF_ID;
                            @endphp
                            <div class="{{ $cf->CF_TYPE === 'textarea' ? 'col-12' : 'col-md-6' }}">
                                @if ($cf->CF_TYPE === 'checkbox')
                                    <div class="form-check">
                                        @if ($cf->editable)
                                            <input type="hidden" name="{{ $name }}" value="0">
                                        @endif
                                        <input type="checkbox" class="form-check-input" id="{{ $name }}" name="{{ $name }}" value="1"
                                               @checked(old($name, $cf->value) == '1') @disabled(! $cf->editable)>
                                        <label class="form-check-label small fw-semibold" for="{{ $name }}" title="{{ $cf->CF_COMMENT }}">
                                            {{ $cf->CF_TITLE }}
                                        </label>
                                        @if ($cf->CF_COMMENT)
                                            <div class="form-text mt-0">{{ $cf->CF_COMMENT }}</div>
                                        @endif
                                    </div>
                                @else
                                    <label class="form-label form-label-sm" for="{{ $name }}" title="{{ $cf->CF_COMMENT }}">{{ $cf->CF_TITLE }}</label>
                                    @if ($cf->editable)
                                        @if ($cf->CF_TYPE === 'textarea')
                                            <textarea id="{{ $name }}" name="{{ $name }}" rows="3" class="form-control form-control-sm"
                                                      @if ($cf->CF_MAXLENGTH > 0) maxlength="{{ $cf->CF_MAXLENGTH }}" @endif>{{ old($name, $cf->value) }}</textarea>
                                        @else
                                            <input type="text" id="{{ $name }}" name="{{ $name }}" value="{{ old($name, $cf->value) }}"
                                                   class="form-control form-control-sm"
                                                   @if ($cf->CF_MAXLENGTH > 0) maxlength="{{ $cf->CF_MAXLENGTH }}" @endif
                                                   @if ($cf->CF_NUMERIC) inputmode="decimal" @endif>
                                        @endif
                                    @else
                                        <div class="small">{!! $cf->value !== null ? nl2br(e($cf->value)) : e(__('common.empty_value')) !!}</div>
                                    @endif
                                    @if ($cf->CF_COMMENT)
                                        <div class="form-text">{{ $cf->CF_COMMENT }}</div>
                                    @endif
                                @endif
                                @if (! $cf->CF_USER_VISIBLE)
                                    <div class="form-text"><i class="fas fa-eye-slash me-1"></i>{{ __('personnel.custom_field_hidden') }}</div>
                                @endif
                            </div>
                            @endforeach
                        </div>
                        @if ($cfEditable)
                            <div class="mt-3">
                                <button type="submit" class="btn btn-sm btn-primary">
                                    <i class="fas fa-save me-1"></i> {{ __('common.save') }}
                                </button>
                            </div>
                        @endif
                    </form>
                </x-ob-card>
            </div>{{-- /section-custom-fields --}}
            @endif

            {{-- ▸ Salarié ────────────────────────────────────────────────── --}}
            @if (auth()->user()->hasPermission(2) && $personnel->P_STATUT === 'SAL')
            <div id="section-employment" data-folder-pane="employment" hidden>
                <x-ob-card class="mb-3" :title="__('personnel.section_salarie')" icon="briefcase">
                    <form method="POST" action="{{ route('personnel.salarie.update', $personnel) }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <label class="form-label" style="font-size:var(--font-size-sm);">{{ __('personnel.label_heures_semaine') }}</label>
                                <input type="number" step="0.01" name="TS_HEURES" class="form-control form-control-sm"
                                       value="{{ old('TS_HEURES', $personnel->TS_HEURES) }}" min="0" max="999">
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" style="font-size:var(--font-size-sm);">{{ __('personnel.label_heures_jour') }}</label>
                                <input type="number" step="0.01" name="TS_HEURES_PAR_JOUR" class="form-control form-control-sm"
                                       value="{{ old('TS_HEURES_PAR_JOUR', $personnel->TS_HEURES_PAR_JOUR) }}" min="0" max="99">
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" style="font-size:var(--font-size-sm);">{{ __('personnel.label_jours_cp') }}</label>
                                <input type="number" step="0.01" name="TS_JOURS_CP_PAR_AN" class="form-control form-control-sm"
                                       value="{{ old('TS_JOURS_CP_PAR_AN', $personnel->TS_JOURS_CP_PAR_AN) }}" min="0" max="999">
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" style="font-size:var(--font-size-sm);">{{ __('personnel.label_heures_an') }}</label>
                                <input type="number" step="0.01" name="TS_HEURES_PAR_AN" class="form-control form-control-sm"
                                       value="{{ old('TS_HEURES_PAR_AN', $personnel->TS_HEURES_PAR_AN) }}" min="0" max="9999">
                            </div>
                            <div class="col-sm-4">
                                <label class="form-label" style="font-size:var(--font-size-sm);">{{ __('personnel.label_heures_recuperer') }}</label>
                                <input type="number" step="0.01" name="TS_HEURES_A_RECUPERER" class="form-control form-control-sm"
                                       value="{{ old('TS_HEURES_A_RECUPERER', $personnel->TS_HEURES_A_RECUPERER) }}">
                            </div>
                            <div class="col-sm-4">
                                <label class="form-label" style="font-size:var(--font-size-sm);">{{ __('personnel.label_reliquat_cp') }}</label>
                                <input type="number" step="0.01" name="TS_RELIQUAT_CP" class="form-control form-control-sm"
                                       value="{{ old('TS_RELIQUAT_CP', $personnel->TS_RELIQUAT_CP) }}">
                            </div>
                            <div class="col-sm-4">
                                <label class="form-label" style="font-size:var(--font-size-sm);">{{ __('personnel.label_reliquat_rtt') }}</label>
                                <input type="number" step="0.01" name="TS_RELIQUAT_RTT" class="form-control form-control-sm"
                                       value="{{ old('TS_RELIQUAT_RTT', $personnel->TS_RELIQUAT_RTT) }}">
                            </div>
                        </div>
                        <div class="mt-3">
                            <button type="submit" class="btn btn-sm btn-primary">
                                <i class="fas fa-save me-1"></i> {{ __('common.save') }}
                            </button>
                        </div>
                    </form>
                </x-ob-card>
            </div>{{-- /section-employment --}}
            @endif

            @if ($homonyms->isNotEmpty())
            <div id="section-namesakes" data-folder-pane="namesakes" hidden>
                <x-ob-card class="mb-3 border-warning">
                    <x-slot:title><i class="fas fa-user-friends text-warning"></i> {{ __('personnel.section_homonymes') }}</x-slot:title>
                    <p class="text-muted mb-3" style="font-size:var(--font-size-sm);">
                        {{ __('personnel.homonymes_intro') }}
                    </p>
                    <table class="table table-sm table-hover mb-0">
                        <thead>
                            <tr>
                                <th>{{ __('personnel.col_numero') }}</th>
                                <th>{{ __('personnel.field_nom') }}</th>
                                <th>{{ __('personnel.field_date_naissance') }}</th>
                                <th>{{ __('personnel.col_statut') }}</th>
                                <th>{{ __('personnel.col_section') }}</th>
                                @if (auth()->user()->hasPermission(2))
                                <th></th>
                                @endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($homonyms as $h)
                            @php
                                $sameBirthdate = $personnel->P_BIRTHDATE && $h->P_BIRTHDATE
                                    && $personnel->P_BIRTHDATE === $h->P_BIRTHDATE;
                                $differentBirthdate = $personnel->P_BIRTHDATE && $h->P_BIRTHDATE
                                    && $personnel->P_BIRTHDATE !== $h->P_BIRTHDATE;
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('personnel.show', $h->P_ID) }}">{{ $h->P_ID }}</a>
                                </td>
                                <td>{{ Str::ucfirst(mb_strtolower($h->P_PRENOM)) }} {{ mb_strtoupper($h->P_NOM) }}
                                    @if ($h->P_OLD_MEMBER) <span class="badge bg-secondary ms-1">{{ __('personnel.badge_ancien') }}</span> @endif
                                </td>
                                <td>
                                    @if ($h->P_BIRTHDATE)
                                        {{ \Carbon\Carbon::parse($h->P_BIRTHDATE)->format('d/m/Y') }}
                                        @if ($sameBirthdate)
                                            <span class="badge bg-warning text-dark ms-1" title="{{ __('personnel.badge_doublon_title') }}">{{ __('personnel.badge_doublon_probable') }}</span>
                                        @elseif ($differentBirthdate)
                                            <span class="badge bg-secondary ms-1" title="{{ __('personnel.badge_homonyme_title') }}">{{ __('personnel.badge_homonyme') }}</span>
                                        @endif
                                    @else
                                        <span class="text-muted">{{ __('common.empty_value') }}</span>
                                    @endif
                                </td>
                                <td>{{ $h->P_STATUT }}</td>
                                <td>{{ $h->S_CODE }}</td>
                                @if (auth()->user()->hasPermission(2))
                                <td>
                                    @if (!$differentBirthdate)
                                    <a href="{{ route('personnel.merge.show', [$personnel, $h->P_ID]) }}"
                                       class="btn btn-xs btn-outline-warning"
                                       title="{{ __('personnel.badge_doublon_title_manage') }}">
                                        <i class="fas fa-code-merge me-1"></i> {{ __('personnel.btn_fusionner') }}
                                    </a>
                                    @else
                                    <span class="text-muted small">{{ __('personnel.homonyme_non_applicable') }}</span>
                                    @endif
                                </td>
                                @endif
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </x-ob-card>
            </div>{{-- /section-namesakes --}}
            @endif

            {{-- ▸ Historique ─────────────────────────────────────────────── --}}
            <div id="section-history" data-folder-pane="history" hidden>
                <x-ob-card class="mb-3" :title="__('personnel.section_historique')" icon="history">
                    <p class="ob-widget-empty mb-0">{{ __('personnel.empty_historique') }}</p>
                </x-ob-card>
            </div>{{-- /section-history --}}

    </div>{{-- /pages --}}
    </div>{{-- /drawer --}}
    </div>{{-- /back leaf --}}

</div>

{{-- ── Qualification modal ─────────────────────────────────────────────────── --}}
{{-- ── Locate on request: the dialog of the Géolocalisation folder ─── --}}
@if ($canLocate)
    @include('locate._ask-modal', ['member' => $personnel, 'action' => route('personnel.location-requests.store', $personnel)])
@endif

<div class="modal fade" id="qualModal" tabindex="-1" aria-hidden="true" data-ob-url="modal=add-qualification">
    <div class="modal-dialog modal-sm">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="qualModalLabel" style="font-size:var(--font-size-base);">{{ __('personnel.modal_competence_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="qualForm" method="POST">
                @csrf
                <span id="qualMethodField"></span>
                <div class="modal-body">
                    <div class="mb-2" id="qualPosteWrap">
                        <label class="form-label" style="font-size:var(--font-size-sm);">
                            {{ __('personnel.modal_competence_label') }} <span class="text-danger">*</span>
                        </label>
                        <select id="qualPosteSelect" name="PS_ID" class="form-select form-select-sm" required>
                            <option value="">{{ __('personnel.modal_choisir') }}</option>
                            @foreach ($postes->whereIn('PS_ID', $editableCompetences) as $poste)
                                <option value="{{ $poste->PS_ID }}">
                                    {{ $poste->TYPE }}{{ $poste->DESCRIPTION ? \App\Support\Typography::dash() . $poste->DESCRIPTION : '' }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div id="qualPosteLabel" class="mb-2" style="display:none;">
                        <label class="form-label" style="font-size:var(--font-size-sm);">{{ __('personnel.modal_competence_label') }}</label>
                        <p class="mb-0" id="qualPosteLabelText" style="font-size:var(--font-size-sm);"></p>
                    </div>
                    <div class="mb-2">
                        <label class="form-label" style="font-size:var(--font-size-sm);">{{ __('personnel.modal_val_label') }}</label>
                        <input id="qualVal" name="Q_VAL" type="text" class="form-control form-control-sm"
                               placeholder="{{ __('personnel.modal_val_placeholder') }}">
                    </div>
                    <div>
                        <label class="form-label" style="font-size:var(--font-size-sm);">{{ __('personnel.modal_exp_label') }}</label>
                        <input id="qualExp" name="Q_EXPIRATION" type="date" class="form-control form-control-sm">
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

{{-- ── Cotisation modal ─────────────────────────────────────────────────────── --}}
<div class="modal fade" id="cotisModal" tabindex="-1" aria-hidden="true" data-ob-url="modal=add-payment">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="cotisModalLabel" style="font-size:var(--font-size-base);">{{ __('personnel.modal_cotisation_title') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form id="cotisForm" method="POST">
                @csrf
                <span id="cotisMethodField"></span>
                <div class="modal-body">
                    <div class="row g-2">
                        <div class="col-6 col-sm-3">
                            <label class="form-label" style="font-size:var(--font-size-sm);">{{ __('personnel.modal_annee_label') }}</label>
                            <input name="ANNEE" id="cotisAnnee" type="number" class="form-control form-control-sm"
                                   min="1990" max="2100" value="{{ date('Y') }}" required>
                        </div>
                        <div class="col-6 col-sm-3">
                            <label class="form-label" style="font-size:var(--font-size-sm);">{{ __('personnel.modal_periode_label') }}</label>
                            <select name="PERIODE_CODE" id="cotisPeriode" class="form-select form-select-sm">
                                @foreach ($periodes as $p)
                                    <option value="{{ $p->P_CODE }}" {{ $p->P_CODE === 'A' ? 'selected' : '' }}>
                                        {{ ucfirst($p->P_DESCRIPTION) }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-sm-3">
                            <label class="form-label" style="font-size:var(--font-size-sm);">{{ __('personnel.modal_date_label') }}</label>
                            <input name="PC_DATE" id="cotisDate" type="date" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6 col-sm-3">
                            <label class="form-label" style="font-size:var(--font-size-sm);">{{ __('personnel.modal_montant_label', ['symbol' => \App\Support\Money::symbol()]) }}</label>
                            <input name="MONTANT" id="cotisMontant" type="number" class="form-control form-control-sm"
                                   min="0" step="0.01" placeholder="0.00" required>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label" style="font-size:var(--font-size-sm);">{{ __('personnel.modal_mode_paiement') }}</label>
                            <select name="TP_ID" id="cotisMode" class="form-select form-select-sm">
                                <option value="">{{ __('common.empty_value') }}</option>
                                @foreach ($typesPaiement as $tp)
                                    <option value="{{ $tp->TP_ID }}">{{ $tp->TP_DESCRIPTION }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-sm-6 d-flex align-items-end">
                            <div class="form-check mb-1">
                                <input type="checkbox" name="REMBOURSEMENT" id="cotisRemb" value="1" class="form-check-input">
                                <label class="form-check-label" for="cotisRemb" style="font-size:var(--font-size-sm);">{{ __('personnel.modal_remboursement') }}</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label" style="font-size:var(--font-size-sm);">{{ __('personnel.modal_commentaire_label') }}</label>
                            <input name="COMMENTAIRE" id="cotisComment" type="text" class="form-control form-control-sm">
                        </div>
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

{{-- ── Add training modal ──────────────────────────────────────────────── --}}
<div class="modal fade" id="addTrainingModal" tabindex="-1" data-ob-url="modal=add-training">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" action="{{ route('personnel.training.store', $personnel) }}">
                @csrf
                <div class="modal-header py-2">
                    <h6 class="modal-title">{{ __('personnel.modal_add_formation') }}</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2">
                        <div class="col-12 col-md-6">
                            <label class="form-label" style="font-size:var(--font-size-sm);">{{ __('personnel.modal_competence_label') }} <span class="text-danger">*</span></label>
                            <select name="PS_ID" class="form-select form-select-sm" required>
                                <option value="">{{ __('personnel.modal_choisir') }}</option>
                                @foreach($postes->filter(fn($p) => $p->PS_DIPLOMA || $p->PS_RECYCLE) as $p)
                                    <option value="{{ $p->PS_ID }}">{{ $p->TYPE }}{{ $p->DESCRIPTION ? \App\Support\Typography::dash() . $p->DESCRIPTION : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" style="font-size:var(--font-size-sm);">{{ __('personnel.modal_type_formation') }} <span class="text-danger">*</span></label>
                            <select name="TF_CODE" class="form-select form-select-sm" required>
                                @foreach($formationTypes as $ft)
                                    <option value="{{ $ft->TF_CODE }}">{{ $ft->TF_LIBELLE }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label" style="font-size:var(--font-size-sm);">{{ __('personnel.col_date') }} <span class="text-danger">*</span></label>
                            <input type="date" name="PF_DATE" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label" style="font-size:var(--font-size-sm);">{{ __('personnel.modal_diplome_label') }}</label>
                            <input type="text" name="PF_DIPLOME" class="form-control form-control-sm" maxlength="50">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" style="font-size:var(--font-size-sm);">{{ __('personnel.modal_lieu_label') }}</label>
                            <input type="text" name="PF_LIEU" class="form-control form-control-sm" maxlength="100">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" style="font-size:var(--font-size-sm);">{{ __('personnel.modal_delivre_par') }}</label>
                            <input type="text" name="PF_RESPONSABLE" class="form-control form-control-sm" maxlength="100">
                        </div>
                        <div class="col-12">
                            <label class="form-label" style="font-size:var(--font-size-sm);">{{ __('personnel.modal_commentaire_label') }}</label>
                            <input type="text" name="PF_COMMENT" class="form-control form-control-sm" maxlength="255">
                        </div>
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

{{-- ── Edit training modal ─────────────────────────────────────────────── --}}
<div class="modal fade" id="editTrainingModal" tabindex="-1" data-ob-url="modal=edit-training">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="POST" id="editTrainingForm">
                @csrf @method('PATCH')
                <div class="modal-header py-2">
                    <h6 class="modal-title">{{ __('personnel.modal_edit_formation') }}</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-2">
                        <div class="col-12 col-md-6">
                            <label class="form-label" style="font-size:var(--font-size-sm);">{{ __('personnel.modal_type_formation') }} <span class="text-danger">*</span></label>
                            <select name="TF_CODE" id="editTfCode" class="form-select form-select-sm" required>
                                @foreach($formationTypes as $ft)
                                    <option value="{{ $ft->TF_CODE }}">{{ $ft->TF_LIBELLE }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label" style="font-size:var(--font-size-sm);">{{ __('personnel.col_date') }} <span class="text-danger">*</span></label>
                            <input type="date" name="PF_DATE" id="editPfDate" class="form-control form-control-sm" required>
                        </div>
                        <div class="col-6 col-md-3">
                            <label class="form-label" style="font-size:var(--font-size-sm);">{{ __('personnel.modal_diplome_label') }}</label>
                            <input type="text" name="PF_DIPLOME" id="editPfDiplome" class="form-control form-control-sm" maxlength="50">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" style="font-size:var(--font-size-sm);">{{ __('personnel.modal_lieu_label') }}</label>
                            <input type="text" name="PF_LIEU" id="editPfLieu" class="form-control form-control-sm" maxlength="100">
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" style="font-size:var(--font-size-sm);">{{ __('personnel.modal_delivre_par') }}</label>
                            <input type="text" name="PF_RESPONSABLE" id="editPfResp" class="form-control form-control-sm" maxlength="100">
                        </div>
                        <div class="col-12">
                            <label class="form-label" style="font-size:var(--font-size-sm);">{{ __('personnel.modal_commentaire_label') }}</label>
                            <input type="text" name="PF_COMMENT" id="editPfComment" class="form-control form-control-sm" maxlength="255">
                        </div>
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

<script>
function openEditTrainingModal(data) {
    const base = '{{ route('personnel.training.update', [$personnel, '__ID__']) }}';
    document.getElementById('editTrainingForm').action = base.replace('__ID__', data.pf_id);
    document.getElementById('editTfCode').value    = data.tf_code;
    document.getElementById('editPfDate').value    = data.pf_date ? data.pf_date.substring(0, 10) : '';
    document.getElementById('editPfDiplome').value = data.pf_diplome;
    document.getElementById('editPfLieu').value    = data.pf_lieu;
    document.getElementById('editPfResp').value    = data.pf_responsable;
    document.getElementById('editPfComment').value = data.pf_comment;
    new bootstrap.Modal(document.getElementById('editTrainingModal')).show();
}
</script>

@endsection

@push('scripts')
<script>window.PERS_SHOW_CONFIG = { cotisUrl: '{{ url('personnel/' . $personnel->P_ID . '/personnel/dues') }}', qualUrl: '{{ url('personnel/' . $personnel->P_ID . '/personnel/qualifications') }}' };</script>
@vite(['resources/js/ob-personnel-show.js', 'resources/js/ob-pdf-personnel.js', 'resources/js/ob-pdf-attestation.js', 'resources/js/ob-availability.js', 'resources/js/ob-section-planning.js'])
@endpush
