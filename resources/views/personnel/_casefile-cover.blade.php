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
{{--
    Left leaf of the open member case file, shared by personnel/show and personnel/form:
    the photo clipped to a typed index card, then the figures circled in pen
    (ob-sketch.js). With $editing the photo is the upload control (the leaf must
    then sit inside #editForm).

    $personnel           Personnel|null   null on the create form
    $company             object|null
    $participationCount  int
    $editing             bool
--}}
<div class="ob-casefile-card">
    @if ($editing)
        <div class="ob-casefile-photo" onclick="document.getElementById('photo_upload').click()">
            <span class="ob-casefile-clip" aria-hidden="true"></span>
            <div class="ob-casefile-frame">
                <img id="photoPreview"
                     src="{{ $personnel ? $personnel->getAvatarUrl() : asset('images/autre.png') }}"
                     alt="{{ __('personnel.photo_alt', ['name' => $personnel ? $personnel->P_NOM . ' ' . $personnel->P_PRENOM : '']) }}">
                <div id="photoOverlay" class="ob-casefile-photo-overlay">
                    <i class="fas fa-camera fa-lg" aria-hidden="true"></i><span>{{ __('personnel.photo_change_label') }}</span>
                </div>
            </div>
        </div>
        <input type="file" id="photo_upload" name="photo_upload" accept="image/*" class="d-none"
               onchange="previewPhoto(this)">
    @else
        <div class="ob-casefile-photo">
            <span class="ob-casefile-clip" aria-hidden="true"></span>
            <img src="{{ $personnel->getAvatarUrl() }}"
                 alt="{{ __('personnel.photo_alt', ['name' => $personnel->P_NOM]) }}">
        </div>
    @endif

    @if ($personnel === null)
        <h1 class="ob-casefile-name">{{ __('personnel.form_new_title') }}</h1>
    @else
        <h1 class="ob-casefile-name">
            @if ($personnel->civiliteLabel())<span class="ob-casefile-civ">{{ $personnel->civiliteLabel() }}</span>@endif
            <span class="ob-casefile-surname">{{ mb_strtoupper($personnel->P_NOM) }}</span>
            {{ $personnel->P_PRENOM }}
        </h1>
        @if ($personnel->P_ABBREGE)<div class="ob-casefile-alias">« {{ $personnel->P_ABBREGE }} »</div>@endif

        <dl class="ob-casefile-fields">
            <dt>{{ __('personnel.field_matricule') }}</dt>
            <dd>{{ $personnel->P_CODE }}</dd>

            @feature('multi_site')
            <dt title="{{ __('personnel.field_section_title') }}">{{ __('personnel.field_section_principale') }}</dt>
            <dd>{{ $personnel->section?->S_CODE ?: __('common.empty_value') }}@if ($personnel->section?->S_DESCRIPTION) - {{ $personnel->section->S_DESCRIPTION }}@endif</dd>
            @endfeature

            @feature('grades')
            <dt>{{ __('personnel.field_grade') }}</dt>
            <dd>
                @if ($personnel->P_GRADE)
                    <img src="{{ route('personnel.grade-image', ['grade' => $personnel->P_GRADE]) }}"
                         alt="{{ $personnel->P_GRADE }}" title="{{ $personnel->P_GRADE }}"
                         class="ob-grade-img"
                         onerror="this.outerHTML='<span>{{ e($personnel->P_GRADE) }}</span>'">
                @else
                    {{ __('common.empty_value') }}
                @endif
            </dd>
            @endfeature

            <dt>{{ __('personnel.field_statut') }}</dt>
            <dd>
                <span class="ob-badge {{ $personnel->statutBadgeClass() }}">{{ $personnel->statutBadgeLabel() }}</span>
                <span class="ob-badge {{ $personnel->etatBadgeClass() }} ms-1">{{ $personnel->etatBadgeLabel() }}</span>
            </dd>

            @if ($personnel->P_DATE_ENGAGEMENT)
            <dt>{{ __('personnel.field_engagement') }}</dt>
            <dd>{{ $personnel->P_DATE_ENGAGEMENT->format('d/m/Y') }}</dd>
            @endif

            @if (! empty($company))
            <dt>{{ __('personnel.field_entreprise') }}</dt>
            <dd>{{ $company->C_NAME }}</dd>
            @endif
        </dl>

        @if ($personnel->P_HIDE || $personnel->P_NOSPAM || $personnel->NPAI || $personnel->SUSPENDU)
        <div class="d-flex flex-wrap gap-1 mt-2">
            @if ($personnel->P_HIDE)   <span class="ob-badge ob-badge-archive">{{ __('personnel.badge_masque') }}</span> @endif
            @if ($personnel->P_NOSPAM) <span class="ob-badge ob-badge-archive">{{ __('personnel.badge_nospam') }}</span> @endif
            @if ($personnel->NPAI)     <span class="ob-badge ob-badge-ben">{{ __('personnel.field_npai') }}</span> @endif
            @if ($personnel->SUSPENDU) <span class="ob-badge ob-badge-bloqued">{{ __('personnel.badge_suspendu') }}</span> @endif
        </div>
        @endif
    @endif
</div>

@if ($editing)
    <p class="ob-casefile-hint">{{ __('personnel.photo_click_label') }} · {{ __('personnel.photo_format_hint') }}</p>
    @error('photo_upload')
        <p class="text-danger small">{{ $message }}</p>
    @enderror
@endif

@if ($personnel !== null)
    {{-- Figures noted in pen on the inside cover. --}}
    <ul class="ob-casefile-figures">
        @foreach ([
            ['value' => $participationCount, 'label' => __('personnel.stat_activites'), 'tone' => ''],
            ['value' => $personnel->qualifications->count(), 'label' => __('personnel.stat_competences'), 'tone' => ''],
            ['value' => \App\Support\Money::format($personnel->cotis_net), 'label' => __('personnel.stat_cotisations'), 'tone' => $personnel->cotis_net < 0 ? 'is-due' : ''],
            ['value' => $personnel->P_LAST_CONNECT?->format('d/m/y') ?? __('personnel.stat_never'), 'label' => __('personnel.stat_last_connect'), 'tone' => ''],
        ] as $fig)
            <li class="ob-casefile-figure {{ $fig['tone'] }}">
                <span class="ob-casefile-num" data-sketch="circle"><span>{{ $fig['value'] }}</span></span>
                <small>{{ $fig['label'] }}</small>
            </li>
        @endforeach
    </ul>
@endif
