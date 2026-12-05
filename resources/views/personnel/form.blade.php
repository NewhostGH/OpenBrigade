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
@extends($obLayout ?? 'layout.app')

@section('title', ($personnel ? __('personnel.form_edit_title', ['name' => $personnel->P_NOM . ' ' . $personnel->P_PRENOM]) : __('personnel.form_new_title')) . ' | ' . config('app.name'))

@section('content')

@php
    $isEdit = $personnel !== null;

    // Safe field reader: returns old() input, then model value for edit, then default for create.
    $val     = fn(string $f, $default = null) => old($f, $isEdit ? ($personnel->$f ?? $default) : $default);
    // Date fields return Carbon objects on the model; need Y-m-d string for HTML input.
    $dateVal = fn(string $f) => old($f, $isEdit ? ($personnel->$f?->format('Y-m-d') ?? null) : null);

    $breadcrumb = [['label' => __('personnel.title'), 'url' => route('personnel.index')]];
    if ($isEdit) {
        $breadcrumb[] = ['label' => $personnel->P_NOM . ' ' . $personnel->P_PRENOM,
                         'url'   => route('personnel.show', $personnel)];
        $breadcrumb[] = ['label' => __('personnel.breadcrumb_modifier')];
    } else {
        $breadcrumb[] = ['label' => __('personnel.form_new_title')];
    }
@endphp

<x-ob-pagebar :items="$breadcrumb">
    @if ($isEdit)
        <a href="{{ route('personnel.show', $personnel) }}" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-eye me-1" aria-hidden="true"></i>{{ __('personnel.btn_voir_fiche') }}
        </a>
    @endif
</x-ob-pagebar>

<div class="mx-2 mx-sm-3">
    <form method="POST"
          action="{{ $isEdit ? route('personnel.update', $personnel) : route('personnel.store') }}"
          enctype="multipart/form-data" id="editForm" class="ob-casefile">
        @csrf
        @if ($isEdit) @method('PATCH') @endif

        <aside class="ob-casefile-leaf">
            @include('personnel._casefile-cover', ['editing' => true])
        </aside>

        <div class="ob-casefile-leaf ob-casefile-back">
        <div class="ob-casefile-tab" aria-hidden="true">{{ $isEdit ? __('personnel.casefile_tab', ['code' => $personnel->P_CODE]) : __('personnel.casefile_new') }}</div>
        <div class="ob-casefile-drawer" data-ob-casefile data-close-label="{{ __('personnel.casefile_file_back') }}">

        <nav class="ob-casefile-index" role="tablist" aria-multiselectable="true">
            <button type="button" class="ob-casefile-divider ob-casefile-divider-all" data-casefile-all role="tab" aria-selected="false">{{ __('personnel.casefile_all') }}</button>
            @foreach (['identity' => 'identite', 'contact' => 'contact', 'emergency' => 'urgence', 'other' => 'autres', 'access' => 'acces'] as $tabKey => $labelKey)
                <button class="ob-casefile-divider {{ $loop->first ? 'active' : '' }}" data-folder="{{ $tabKey }}"
                        aria-selected="{{ $loop->first ? 'true' : 'false' }}" type="button" role="tab">
                    {{ __('personnel.tab_'.$labelKey) }}
                </button>
            @endforeach
        </nav>

        <div class="ob-casefile-pages ob-casefile-edit">
            <div>

                <div class="ob-casefile-stack">

                    {{-- ── Tab: Identité ─────────────────────────── --}}
                    <div id="tab-identite" data-folder-pane="identity">
                        <div class="row g-3">

                            <div class="col-md-2">
                                <label class="form-label form-label-sm" for="P_CIVILITE">{{ __('personnel.label_civilite') }}</label>
                                <select id="P_CIVILITE" name="P_CIVILITE"
                                        class="form-select form-select-sm @error('P_CIVILITE') is-invalid @enderror">
                                    <option value="">{{ __('common.empty_value') }}</option>
                                    @foreach (config('personnel.civilites') as $code => $label)
                                        <option value="{{ $code }}" @selected((string)$val('P_CIVILITE')===(string)$code)>{{ $label }}</option>
                                    @endforeach
                                </select>
                                @error('P_CIVILITE')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-5">
                                <label class="form-label form-label-sm" for="P_NOM">{{ __('personnel.label_nom') }} <span class="text-danger">*</span></label>
                                <input id="P_NOM" name="P_NOM" type="text"
                                       class="form-control form-control-sm @error('P_NOM') is-invalid @enderror"
                                       value="{{ $val('P_NOM') }}" required>
                                @error('P_NOM')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-5">
                                <label class="form-label form-label-sm" for="P_NOM_NAISSANCE">{{ __('personnel.label_nom_naissance') }}</label>
                                <input id="P_NOM_NAISSANCE" name="P_NOM_NAISSANCE" type="text"
                                       class="form-control form-control-sm @error('P_NOM_NAISSANCE') is-invalid @enderror"
                                       value="{{ $val('P_NOM_NAISSANCE') }}">
                                @error('P_NOM_NAISSANCE')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label form-label-sm" for="P_PRENOM">{{ __('personnel.label_prenom') }} <span class="text-danger">*</span></label>
                                <input id="P_PRENOM" name="P_PRENOM" type="text"
                                       class="form-control form-control-sm @error('P_PRENOM') is-invalid @enderror"
                                       value="{{ $val('P_PRENOM') }}" required>
                                @error('P_PRENOM')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-6">
                                <label class="form-label form-label-sm" for="P_PRENOM2">{{ __('personnel.label_prenom2') }}</label>
                                <input id="P_PRENOM2" name="P_PRENOM2" type="text"
                                       class="form-control form-control-sm @error('P_PRENOM2') is-invalid @enderror"
                                       value="{{ $val('P_PRENOM2') }}">
                                @error('P_PRENOM2')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label form-label-sm" for="P_SEXE">{{ __('personnel.label_sexe') }}</label>
                                <select id="P_SEXE" name="P_SEXE"
                                        class="form-select form-select-sm @error('P_SEXE') is-invalid @enderror">
                                    <option value="">{{ __('common.empty_value') }}</option>
                                    <option value="M" @selected($val('P_SEXE')==='M')>{{ __('personnel.sexe_masculin') }}</option>
                                    <option value="F" @selected($val('P_SEXE')==='F')>{{ __('personnel.sexe_feminin') }}</option>
                                </select>
                                @error('P_SEXE')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label form-label-sm" for="P_CODE">{{ __('personnel.label_matricule') }} <span class="text-danger">*</span></label>
                                <input id="P_CODE" name="P_CODE" type="text"
                                       class="form-control form-control-sm @error('P_CODE') is-invalid @enderror"
                                       value="{{ $val('P_CODE') }}" required>
                                @error('P_CODE')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label form-label-sm" for="P_ABBREGE">
                                    {{ __('personnel.label_abrege') }}
                                    <span class="text-muted fw-normal" style="font-size:0.7rem;">{{ __('personnel.label_abrege_hint') }}</span>
                                </label>
                                <input id="P_ABBREGE" name="P_ABBREGE" type="text"
                                       class="form-control form-control-sm @error('P_ABBREGE') is-invalid @enderror"
                                       maxlength="20" placeholder="{{ __('personnel.placeholder_abrege') }}"
                                       value="{{ $val('P_ABBREGE') }}">
                                @error('P_ABBREGE')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            @feature('grades')
                            <div class="col-md-4">
                                <label class="form-label form-label-sm" for="P_GRADE">{{ __('personnel.label_grade') }}</label>
                                @php $curGrade = $val('P_GRADE'); @endphp
                                <div class="d-flex align-items-center gap-2">
                                    <select id="P_GRADE" name="P_GRADE"
                                            class="form-select form-select-sm flex-grow-1 @error('P_GRADE') is-invalid @enderror"
                                            onchange="updateGradePreview(this.value)">
                                        <option value="">{{ __('personnel.grade_none') }}</option>
                                        @php $found = false; @endphp
                                        @foreach ($gradeOptions as $catLabel => $catGrades)
                                            <optgroup label="{{ $catLabel }}">
                                                @foreach ($catGrades as $g)
                                                    @php if ($curGrade === $g->G_GRADE) $found = true; @endphp
                                                    <option value="{{ $g->G_GRADE }}" @selected($curGrade === $g->G_GRADE)>{{ $g->G_GRADE }} - {{ $g->G_DESCRIPTION }}</option>
                                                @endforeach
                                            </optgroup>
                                        @endforeach
                                        @if ($curGrade && ! $found)
                                            {{-- Keep an unknown/legacy value assigned to this member. --}}
                                            <option value="{{ $curGrade }}" selected>{{ $curGrade }}</option>
                                        @endif
                                    </select>
                                    <img id="gradePreview"
                                         src="{{ $curGrade ? route('personnel.grade-image', ['grade' => $curGrade]) : '' }}"
                                         alt="" style="height:28px; {{ $curGrade ? '' : 'display:none;' }}"
                                         onerror="this.style.display='none'">
                                </div>
                                @error('P_GRADE')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            @endfeature

                            <div class="col-md-4">
                                <label class="form-label form-label-sm" for="P_STATUT">{{ __('personnel.label_statut') }} <span class="text-danger">*</span></label>
                                <select id="P_STATUT" name="P_STATUT"
                                        class="form-select form-select-sm @error('P_STATUT') is-invalid @enderror" required>
                                    @foreach (config('personnel.statuts_assignable') as $statut)
                                        <option value="{{ $statut }}" @selected($val('P_STATUT', 'INT')===$statut)>{{ config('personnel.statuts')[$statut] }}</option>
                                    @endforeach
                                </select>
                                @error('P_STATUT')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-4">
                                <label class="form-label form-label-sm" for="P_PROFESSION">{{ __('personnel.label_profession') }}</label>
                                <input id="P_PROFESSION" name="P_PROFESSION" type="text"
                                       class="form-control form-control-sm @error('P_PROFESSION') is-invalid @enderror"
                                       value="{{ $val('P_PROFESSION') }}">
                                @error('P_PROFESSION')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            @feature('multi_site')
                            <div class="col-md-6">
                                <label class="form-label form-label-sm" for="P_SECTION"
                                       title="{{ __('personnel.field_section_title') }}">{{ __('personnel.label_section_principale') }} <span class="text-danger">*</span></label>
                                {{-- @error n'est pas compilé dans les attributs de composant: expression liée obligatoire. --}}
                                <x-ob-section-select id="P_SECTION" name="P_SECTION" required
                                                     :selected="$val('P_SECTION', auth()->user()->P_SECTION)"
                                                     :class="$errors->has('P_SECTION') ? 'is-invalid' : ''" />
                                @error('P_SECTION')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            @else
                                {{-- Multi sites désactivé : préserve la section existante ou défaut à celle du créateur. --}}
                                <input type="hidden" name="P_SECTION" value="{{ $val('P_SECTION', auth()->user()->P_SECTION) }}">
                            @endfeature

                            <div class="col-md-3">
                                <label class="form-label form-label-sm" for="P_DATE_ENGAGEMENT">{{ __('personnel.label_date_entree') }}</label>
                                <input id="P_DATE_ENGAGEMENT" name="P_DATE_ENGAGEMENT" type="date"
                                       class="form-control form-control-sm @error('P_DATE_ENGAGEMENT') is-invalid @enderror"
                                       value="{{ $dateVal('P_DATE_ENGAGEMENT') }}">
                                @error('P_DATE_ENGAGEMENT')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-3">
                                <label class="form-label form-label-sm" for="P_FIN">{{ __('personnel.label_date_fin') }}</label>
                                <input id="P_FIN" name="P_FIN" type="date"
                                       class="form-control form-control-sm @error('P_FIN') is-invalid @enderror"
                                       value="{{ $dateVal('P_FIN') }}">
                                @error('P_FIN')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>


                        </div>
                    </div>

                    {{-- ── Tab: Contact ───────────────────────────── --}}
                    <div id="tab-contact" data-folder-pane="contact" hidden>
                        <div class="row g-2">

                            <div class="col-md-6">
                                <label class="form-label form-label-sm" for="P_EMAIL">{{ __('personnel.label_email') }}</label>
                                <input id="P_EMAIL" name="P_EMAIL" type="email"
                                       class="form-control form-control-sm @error('P_EMAIL') is-invalid @enderror"
                                       value="{{ $val('P_EMAIL') }}">
                                @error('P_EMAIL')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-3">
                                <label class="form-label form-label-sm" for="P_PHONE">{{ __('personnel.label_telephone') }}</label>
                                <input id="P_PHONE" name="P_PHONE" type="text"
                                       class="form-control form-control-sm @error('P_PHONE') is-invalid @enderror"
                                       value="{{ $val('P_PHONE') }}">
                                @error('P_PHONE')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-3">
                                <label class="form-label form-label-sm" for="P_PHONE2">{{ __('personnel.label_portable') }}</label>
                                <input id="P_PHONE2" name="P_PHONE2" type="text"
                                       class="form-control form-control-sm @error('P_PHONE2') is-invalid @enderror"
                                       value="{{ $val('P_PHONE2') }}">
                                @error('P_PHONE2')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12">
                                <label class="form-label form-label-sm" for="P_ADDRESS">{{ __('personnel.label_adresse') }}</label>
                                <input id="P_ADDRESS" name="P_ADDRESS" type="text"
                                       class="form-control form-control-sm @error('P_ADDRESS') is-invalid @enderror"
                                       value="{{ $val('P_ADDRESS') }}">
                                @error('P_ADDRESS')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-2">
                                <label class="form-label form-label-sm" for="P_ZIP_CODE">{{ __('personnel.label_code_postal') }}</label>
                                <input id="P_ZIP_CODE" name="P_ZIP_CODE" data-postal-code data-postal-city="#P_CITY" autocomplete="off" type="text"
                                       class="form-control form-control-sm @error('P_ZIP_CODE') is-invalid @enderror"
                                       value="{{ $val('P_ZIP_CODE') }}">
                                @error('P_ZIP_CODE')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-5">
                                <label class="form-label form-label-sm" for="P_CITY">{{ __('personnel.label_ville') }}</label>
                                <input id="P_CITY" name="P_CITY" type="text"
                                       class="form-control form-control-sm @error('P_CITY') is-invalid @enderror"
                                       value="{{ $val('P_CITY') }}">
                                @error('P_CITY')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-5">
                                <label class="form-label form-label-sm" for="P_PAYS">{{ __('personnel.label_pays') }}</label>
                                <input id="P_PAYS" name="P_PAYS" type="text"
                                       class="form-control form-control-sm @error('P_PAYS') is-invalid @enderror"
                                       placeholder="{{ __('personnel.placeholder_pays') }}"
                                       value="{{ $val('P_PAYS') }}">
                                @error('P_PAYS')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                        </div>
                    </div>

                    {{-- ── Tab: Urgence ────────────────────────────── --}}
                    <div id="tab-urgence" data-folder-pane="emergency" hidden>
                        <p class="text-muted small mb-3">
                            <i class="fas fa-info-circle me-1"></i>
                            {{ __('personnel.urgence_intro') }}
                        </p>
                        <div class="mb-3">
                            <label class="form-label form-label-sm" for="P_URGENCE_PERSON_ID">
                                {{ __('personnel.label_lier_membre') }}
                                <span class="text-muted fw-normal" style="font-size:0.7rem;">{{ __('personnel.lier_membre_hint') }}</span>
                            </label>
                            <select id="P_URGENCE_PERSON_ID" name="P_URGENCE_PERSON_ID"
                                    class="form-select form-select-sm @error('P_URGENCE_PERSON_ID') is-invalid @enderror">
                                <option value="">{{ __('personnel.option_saisie_manuelle') }}</option>
                                @foreach ($allPersonnel as $p)
                                    <option value="{{ $p->P_ID }}"
                                            data-prenom="{{ $p->P_PRENOM }}"
                                            data-nom="{{ $p->P_NOM }}"
                                            data-phone="{{ $p->P_PHONE }}"
                                            data-email="{{ $p->P_EMAIL }}"
                                            @selected((string)$val('P_URGENCE_PERSON_ID')===(string)$p->P_ID)>
                                        {{ mb_strtoupper($p->P_NOM) }} {{ $p->P_PRENOM }}
                                    </option>
                                @endforeach
                            </select>
                            @error('P_URGENCE_PERSON_ID')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                        <div class="row g-2">
                            <div class="col-md-4">
                                <label class="form-label form-label-sm" for="P_RELATION_PRENOM">{{ __('personnel.label_relation_prenom') }}</label>
                                <input id="P_RELATION_PRENOM" name="P_RELATION_PRENOM" type="text"
                                       class="form-control form-control-sm @error('P_RELATION_PRENOM') is-invalid @enderror"
                                       value="{{ $val('P_RELATION_PRENOM') }}">
                                @error('P_RELATION_PRENOM')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label form-label-sm" for="P_RELATION_NOM">{{ __('personnel.label_relation_nom') }}</label>
                                <input id="P_RELATION_NOM" name="P_RELATION_NOM" type="text"
                                       class="form-control form-control-sm @error('P_RELATION_NOM') is-invalid @enderror"
                                       value="{{ $val('P_RELATION_NOM') }}">
                                @error('P_RELATION_NOM')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label form-label-sm" for="P_RELATION_PHONE">{{ __('personnel.label_relation_phone') }}</label>
                                <input id="P_RELATION_PHONE" name="P_RELATION_PHONE" type="text"
                                       class="form-control form-control-sm @error('P_RELATION_PHONE') is-invalid @enderror"
                                       value="{{ $val('P_RELATION_PHONE') }}">
                                @error('P_RELATION_PHONE')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <label class="form-label form-label-sm" for="P_RELATION_MAIL">{{ __('personnel.label_relation_mail') }}</label>
                                <input id="P_RELATION_MAIL" name="P_RELATION_MAIL" type="email"
                                       class="form-control form-control-sm @error('P_RELATION_MAIL') is-invalid @enderror"
                                       value="{{ $val('P_RELATION_MAIL') }}">
                                @error('P_RELATION_MAIL')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>

                    {{-- ── Tab: Autres ─────────────────────────────── --}}
                    <div id="tab-autres" data-folder-pane="other" hidden>
                        <div class="row g-2">

                            <div class="col-md-4">
                                <label class="form-label form-label-sm" for="P_BIRTHDATE">{{ __('personnel.label_date_naissance') }}</label>
                                <input id="P_BIRTHDATE" name="P_BIRTHDATE" type="date"
                                       class="form-control form-control-sm @error('P_BIRTHDATE') is-invalid @enderror"
                                       value="{{ $dateVal('P_BIRTHDATE') }}">
                                @error('P_BIRTHDATE')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-5">
                                <label class="form-label form-label-sm" for="P_BIRTHPLACE">{{ __('personnel.label_lieu_naissance') }}</label>
                                <input id="P_BIRTHPLACE" name="P_BIRTHPLACE" type="text"
                                       class="form-control form-control-sm @error('P_BIRTHPLACE') is-invalid @enderror"
                                       value="{{ $val('P_BIRTHPLACE') }}">
                                @error('P_BIRTHPLACE')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-md-3">
                                <label class="form-label form-label-sm" for="P_BIRTH_DEP">{{ __('personnel.label_departement') }}</label>
                                <input id="P_BIRTH_DEP" name="P_BIRTH_DEP" type="text"
                                       class="form-control form-control-sm @error('P_BIRTH_DEP') is-invalid @enderror"
                                       maxlength="3" placeholder="67"
                                       value="{{ $val('P_BIRTH_DEP') }}">
                                @error('P_BIRTH_DEP')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            @if (app(\App\Services\FeatureService::class)->isEnabled('licences'))
                            <div class="col-12">
                                <p class="ob-form-label">{{ __('personnel.section_label_licence') }}</p>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label form-label-sm" for="P_LICENCE">{{ __('personnel.label_num_licence') }}</label>
                                <input id="P_LICENCE" name="P_LICENCE" type="text"
                                       class="form-control form-control-sm @error('P_LICENCE') is-invalid @enderror"
                                       value="{{ $val('P_LICENCE') }}">
                                @error('P_LICENCE')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label form-label-sm" for="P_LICENCE_DATE">{{ __('personnel.label_date_debut') }}</label>
                                <input id="P_LICENCE_DATE" name="P_LICENCE_DATE" type="date"
                                       class="form-control form-control-sm @error('P_LICENCE_DATE') is-invalid @enderror"
                                       value="{{ $dateVal('P_LICENCE_DATE') }}">
                                @error('P_LICENCE_DATE')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-4">
                                <label class="form-label form-label-sm" for="P_LICENCE_EXPIRY">{{ __('personnel.label_date_expiration') }}</label>
                                <input id="P_LICENCE_EXPIRY" name="P_LICENCE_EXPIRY" type="date"
                                       class="form-control form-control-sm @error('P_LICENCE_EXPIRY') is-invalid @enderror"
                                       value="{{ $dateVal('P_LICENCE_EXPIRY') }}">
                                @error('P_LICENCE_EXPIRY')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            @endif

                            <div class="col-12">
                                <p class="ob-form-label">{{ __('personnel.section_label_notes') }}</p>
                            </div>

                            <div class="col-12">
                                <label class="form-label form-label-sm" for="OBSERVATION">{{ __('personnel.label_observations') }}</label>
                                <textarea id="OBSERVATION" name="OBSERVATION" rows="3"
                                          class="form-control form-control-sm @error('OBSERVATION') is-invalid @enderror"
                                          >{{ $val('OBSERVATION') }}</textarea>
                                @error('OBSERVATION')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>

                            <div class="col-12">
                                <p class="ob-form-label">{{ __('personnel.section_label_parametres') }}</p>
                            </div>

                            <div class="col-6 col-md-3">
                                <div class="form-check">
                                    <input id="P_HIDE" name="P_HIDE" type="checkbox" value="1"
                                           class="form-check-input"
                                           @checked((bool)$val('P_HIDE', false))>
                                    <label class="form-check-label form-label-sm" for="P_HIDE">{{ __('personnel.label_masque') }}</label>
                                </div>
                                <small class="text-muted d-block ps-4" style="font-size:0.7rem;">{{ __('personnel.hint_masque') }}</small>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="form-check">
                                    <input id="P_NOSPAM" name="P_NOSPAM" type="checkbox" value="1"
                                           class="form-check-input"
                                           @checked((bool)$val('P_NOSPAM', false))>
                                    <label class="form-check-label form-label-sm" for="P_NOSPAM">{{ __('personnel.label_nospam') }}</label>
                                </div>
                                <small class="text-muted d-block ps-4" style="font-size:0.7rem;">{{ __('personnel.hint_nospam') }}</small>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="form-check">
                                    <input id="NPAI" name="NPAI" type="checkbox" value="1"
                                           class="form-check-input"
                                           @checked((bool)$val('NPAI', false))
                                           onchange="document.getElementById('npaiDateWrap').style.display=this.checked?'':'none'">
                                    <label class="form-check-label form-label-sm" for="NPAI">
                                        {{ __('personnel.label_npai') }} <small class="text-muted">{{ __('personnel.hint_npai_short') }}</small>
                                    </label>
                                </div>
                                <small class="text-muted d-block ps-4" style="font-size:0.7rem;">{{ __('personnel.hint_npai') }}</small>
                            </div>
                            <div class="col-6 col-md-3">
                                <div class="form-check">
                                    <input id="SUSPENDU" name="SUSPENDU" type="checkbox" value="1"
                                           class="form-check-input"
                                           @checked((bool)$val('SUSPENDU', false))>
                                    <label class="form-check-label form-label-sm" for="SUSPENDU">{{ __('personnel.label_suspendu') }}</label>
                                </div>
                                <small class="text-muted d-block ps-4" style="font-size:0.7rem;">{{ __('personnel.hint_suspendu') }}</small>
                            </div>
                            <div class="col-12" id="npaiDateWrap" style="{{ (bool)$val('NPAI', false) ? '' : 'display:none;' }}">
                                <div style="max-width:200px;">
                                    <label class="form-label form-label-sm" for="DATE_NPAI">{{ __('personnel.label_date_npai') }}</label>
                                    <input id="DATE_NPAI" name="DATE_NPAI" type="date"
                                           class="form-control form-control-sm @error('DATE_NPAI') is-invalid @enderror"
                                           value="{{ old('DATE_NPAI', $isEdit && isset($personnel->DATE_NPAI) ? \Carbon\Carbon::parse($personnel->DATE_NPAI)->format('Y-m-d') : '') }}">
                                    @error('DATE_NPAI')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            </div>

                        </div>
                    </div>

                    {{-- ── Tab: Accès ──────────────────────────────── --}}
                    <div id="tab-acces" data-folder-pane="access" hidden>
                        <p class="text-muted small mb-3">
                            <i class="fas fa-shield-alt me-1"></i>
                            {{ __('personnel.acces_intro') }}
                        </p>
                        <div class="row g-3">

                            @if (auth()->user()->hasPermission(9))

                                {{-- ── Sections ───────────────────────────── --}}
                                @feature('multi_site')
                                <div class="col-12">
                                    <label class="form-label form-label-sm">{{ __('personnel.label_sections') }}</label>
                                    <p class="text-muted mb-2" style="font-size:var(--font-size-xs);">
                                        {{ __('personnel.hint_sections') }}
                                    </p>
                                    <input type="text" class="form-control form-control-sm mb-2 ob-multiselect-search"
                                           data-ob-target="sections-wrap"
                                           placeholder="{{ __('personnel.placeholder_search_section') }}"
                                           autocomplete="off">
                                    <div class="ob-multiselect-wrap" id="sections-wrap" data-ob-multiselect>
                                        @foreach ($sections as $s)
                                            @php $sid = (int) $s->S_ID; @endphp
                                            <label class="ob-multiselect-item @if(in_array($sid, $currentSectionIds)) ob-selected @endif">
                                                <input type="checkbox" name="sections[]" value="{{ $sid }}"
                                                       @checked(in_array($sid, $currentSectionIds))
                                                       class="ob-multiselect-cb">
                                                <span class="ob-multiselect-label">
                                                    <span class="fw-semibold">{{ $s->S_CODE }}</span>
                                                    @if($s->S_DESCRIPTION)
                                                        <span class="text-muted ms-1">- {{ $s->S_DESCRIPTION }}</span>
                                                    @endif
                                                </span>
                                                <i class="fas fa-check ob-multiselect-check"></i>
                                            </label>
                                        @endforeach
                                        @if ($sections->isEmpty())
                                            <span class="text-muted" style="font-size:var(--font-size-xs);">{{ __('personnel.no_section_disponible') }}</span>
                                        @endif
                                    </div>
                                </div>
                                @else
                                    {{-- Multi sites désactivé : syncSections() recrée les lignes
                                         depuis sections[], on rejoue donc l'existant tel quel. --}}
                                    @foreach ($currentSectionIds as $sid)
                                        <input type="hidden" name="sections[]" value="{{ $sid }}">
                                    @endforeach
                                @endfeature

                                {{-- ── Rôles ──────────────────────────────── --}}
                                <div class="col-12">
                                    <label class="form-label form-label-sm">{{ __('personnel.label_roles') }}</label>
                                    <p class="text-muted mb-2" style="font-size:var(--font-size-xs);">
                                        {{ __('personnel.hint_roles') }}@feature('multi_site') {{ __('personnel.hint_roles_multi') }}@endfeature
                                    </p>

                                    @if ($allRoles->isEmpty())
                                        <p class="text-muted" style="font-size:var(--font-size-xs);">{{ __('personnel.no_role_defini') }}</p>
                                    @else
                                        <div id="ob-role-assignments-wrap">
                                            @foreach ($currentRoleAssignments as $i => $ra)
                                            <div class="ob-role-assignment-row d-flex gap-2 align-items-center mb-2 flex-wrap">
                                                <select name="role_assignments[{{ $i }}][group_id]"
                                                        class="form-select form-select-sm" style="flex:1 1 180px; max-width:220px;" required>
                                                    @foreach ($allRoles as $r)
                                                        <option value="{{ $r->id }}" @selected($r->id === $ra['group_id'])>{{ $r->name }}</option>
                                                    @endforeach
                                                </select>
                                                @feature('multi_site')
                                                <select name="role_assignments[{{ $i }}][section_id]"
                                                        class="form-select form-select-sm" style="flex:1 1 180px; max-width:240px;">
                                                    <option value="-1" @selected($ra['section_id'] < 0)>{{ __('personnel.option_global') }}</option>
                                                    @foreach ($sections as $s)
                                                        <option value="{{ $s->S_ID }}"
                                                                @selected($ra['section_id'] === (int)$s->S_ID)>
                                                            {{ $s->S_CODE }}{{ $s->S_DESCRIPTION ? \App\Support\Typography::dash() . $s->S_DESCRIPTION : '' }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                @else
                                                    <input type="hidden" name="role_assignments[{{ $i }}][section_id]"
                                                           value="{{ $ra['section_id'] < 0 ? -1 : $ra['section_id'] }}">
                                                @endfeature
                                                <button type="button"
                                                        class="btn btn-sm btn-outline-danger ob-role-remove"
                                                        title="{{ __('personnel.role_remove_title') }}">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                            @endforeach
                                        </div>

                                        <button type="button" class="btn btn-sm btn-outline-secondary mt-1"
                                                id="ob-add-role-btn">
                                            <i class="fas fa-plus me-1"></i> {{ __('personnel.btn_add_role') }}
                                        </button>

                                        {{-- Template for new rows (rendered server-side, cloned by JS) --}}
                                        <template id="ob-role-row-tpl">
                                            <div class="ob-role-assignment-row d-flex gap-2 align-items-center mb-2 flex-wrap">
                                                <select name="role_assignments[__OB_IDX__][group_id]"
                                                        class="form-select form-select-sm" style="flex:1 1 180px; max-width:220px;" required>
                                                    @foreach ($allRoles as $r)
                                                        <option value="{{ $r->id }}">{{ $r->name }}</option>
                                                    @endforeach
                                                </select>
                                                @feature('multi_site')
                                                <select name="role_assignments[__OB_IDX__][section_id]"
                                                        class="form-select form-select-sm" style="flex:1 1 180px; max-width:240px;">
                                                    <option value="-1">{{ __('personnel.option_global') }}</option>
                                                    @foreach ($sections as $s)
                                                        <option value="{{ $s->S_ID }}">
                                                            {{ $s->S_CODE }}{{ $s->S_DESCRIPTION ? \App\Support\Typography::dash() . $s->S_DESCRIPTION : '' }}
                                                        </option>
                                                    @endforeach
                                                </select>
                                                @else
                                                    {{-- -1 = portée globale --}}
                                                    <input type="hidden" name="role_assignments[__OB_IDX__][section_id]" value="-1">
                                                @endfeature
                                                <button type="button"
                                                        class="btn btn-sm btn-outline-danger ob-role-remove"
                                                        title="{{ __('personnel.role_remove_title') }}">
                                                    <i class="fas fa-times"></i>
                                                </button>
                                            </div>
                                        </template>
                                    @endif
                                </div>

                                {{-- ── Groupes d'accès ────────────────────── --}}
                                <div class="col-12">
                                    <label class="form-label form-label-sm">{{ __('personnel.label_groupes_acces') }}</label>
                                    <p class="text-muted mb-2" style="font-size:var(--font-size-xs);">
                                        {{ __('personnel.hint_groupes') }}
                                    </p>
                                    <input type="text" class="form-control form-control-sm mb-2 ob-multiselect-search"
                                           data-ob-target="groups-wrap"
                                           placeholder="{{ __('personnel.placeholder_search_group') }}"
                                           autocomplete="off">
                                    <div class="ob-multiselect-wrap" id="groups-wrap" data-ob-multiselect>
                                        @foreach ($allGroups as $g)
                                            @php $gid = (int) $g->id; @endphp
                                            <label class="ob-multiselect-item @if(in_array($gid, $currentGroupIds)) ob-selected @endif">
                                                <input type="checkbox" name="groups[]" value="{{ $gid }}"
                                                       @checked(in_array($gid, $currentGroupIds))
                                                       class="ob-multiselect-cb">
                                                <span class="ob-multiselect-label">{{ $g->name }}</span>
                                                <i class="fas fa-check ob-multiselect-check"></i>
                                            </label>
                                        @endforeach
                                        @if ($allGroups->isEmpty())
                                            <span class="text-muted" style="font-size:var(--font-size-xs);">{{ __('personnel.no_groupe_defini') }}</span>
                                        @endif
                                    </div>
                                </div>

                                {{-- ── Super-administrateur ───────────────── --}}
                                @if (auth()->user()->isSuperAdmin())
                                <div class="col-12">
                                    <label class="form-label form-label-sm">{{ __('personnel.label_superadmin') }}</label>
                                    <p class="text-muted mb-2" style="font-size:var(--font-size-xs);">
                                        {{ __('personnel.hint_superadmin') }}
                                    </p>
                                    <div class="form-check form-switch">
                                        <input type="checkbox" class="form-check-input" role="switch"
                                               id="P_SUPERADMIN" name="P_SUPERADMIN" value="1"
                                               @checked(old('P_SUPERADMIN', $isEdit ? $personnel->P_SUPERADMIN : false))>
                                        <label class="form-check-label" for="P_SUPERADMIN" style="font-size:var(--font-size-sm);">
                                            {{ __('personnel.label_superadmin_check') }}
                                        </label>
                                    </div>
                                </div>
                                @endif

                            @endif

                            @if ($isEdit && ($personnel->P_ACCEPT_DATE || $personnel->P_ACCEPT_DATE2))
                                @if ($personnel->P_ACCEPT_DATE)
                                    <div class="col-md-5">
                                        <label class="form-label form-label-sm text-muted">{{ __('personnel.label_charte_acceptee') }}</label>
                                        <p class="mb-0" style="font-size:var(--font-size-sm);">
                                            {{ $personnel->P_ACCEPT_DATE->format('d/m/Y H:i') }}
                                        </p>
                                    </div>
                                @endif
                                @if ($personnel->P_ACCEPT_DATE2)
                                    <div class="col-md-5">
                                        <label class="form-label form-label-sm text-muted">{{ __('personnel.label_charte2_acceptee') }}</label>
                                        <p class="mb-0" style="font-size:var(--font-size-sm);">
                                            {{ $personnel->P_ACCEPT_DATE2->format('d/m/Y H:i') }}
                                        </p>
                                    </div>
                                @endif
                            @endif

                        </div>
                    </div>

                </div>{{-- /tab-content --}}

                {{-- Action bar --}}
                <div class="d-flex gap-2 mt-3 pt-2 border-top align-items-center">
                    <button class="btn btn-primary btn-sm" type="submit">
                        <i class="fas fa-save me-1"></i> {{ $isEdit ? __('common.save') : __('personnel.btn_creer') }}
                    </button>
                    <a href="{{ $isEdit ? route('personnel.show', $personnel) : route('personnel.index') }}"
                       class="btn btn-outline-secondary btn-sm">{{ __('common.cancel') }}</a>
                    @if ($isEdit)
                    <span class="ms-auto text-muted" style="font-size:var(--font-size-xs);">
                        {{ __('personnel.label_id') }} {{ $personnel->P_ID }}
                        &nbsp;·&nbsp;
                        {{ __('personnel.label_last_connect') }}
                        {{ $personnel->P_LAST_CONNECT?->format('d/m/Y H:i') ?? __('personnel.stat_never') }}
                    </span>
                    @endif
                </div>

            </div>{{-- /form column --}}
        </div>{{-- /pages --}}
        </div>{{-- /drawer --}}
        </div>{{-- /back leaf --}}
    </form>
</div>

@endsection

@push('scripts')
@vite('resources/js/ob-postal-code.js')
<script>window.PERS_FORM_GRADE_URL = '{{ route('personnel.grade-image', ['grade' => 'PLACEHOLDER']) }}';</script>
@vite('resources/js/ob-personnel-form.js')
@endpush
