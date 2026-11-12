{{--
    Cover sheet of the member case file, shared by personnel/show and personnel/form
    (same folder, same cover). With $editing the photo is the upload control
    (it must then sit inside #editForm).

    $personnel           Personnel|null   null on the create form
    $company             object|null
    $participationCount  int
    $editing             bool
--}}
    <div class="ob-casefile-cover">
        <div class="row g-4 align-items-start">

            {{-- ── Photo ───────────────────────────────────────────── --}}
            <div class="col-auto">
                @if ($editing)
                    <div class="ob-casefile-photo" onclick="document.getElementById('photo_upload').click()">
                        <i class="fas fa-paperclip ob-casefile-clip" aria-hidden="true"></i>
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
                    <p class="ob-casefile-photo-hint">{{ __('personnel.photo_click_label') }}<br>{{ __('personnel.photo_format_hint') }}</p>
                    @error('photo_upload')
                        <p class="text-danger small">{{ $message }}</p>
                    @enderror
                @else
                    <div class="ob-casefile-photo">
                        <i class="fas fa-paperclip ob-casefile-clip" aria-hidden="true"></i>
                        <img src="{{ $personnel->getAvatarUrl() }}"
                             alt="{{ __('personnel.photo_alt', ['name' => $personnel->P_NOM]) }}">
                    </div>
                @endif
            </div>

            @if ($personnel === null)
            <div class="col">
                <h1 class="ob-casefile-name">{{ __('personnel.form_new_title') }}</h1>
            </div>
            @else
            {{-- ── Identity dl ─────────────────────────────────────── --}}
            <div class="col">
                <h1 class="ob-casefile-name">
                    @if ($personnel->civiliteLabel())<span class="fw-normal">{{ $personnel->civiliteLabel() }}</span>@endif
                    {{ strtoupper($personnel->P_NOM) }} {{ $personnel->P_PRENOM }}
                    @if ($personnel->P_ABBREGE)<span class="fw-normal small">· {{ $personnel->P_ABBREGE }}</span>@endif
                </h1>
                <dl class="ob-casefile-fields mb-0">
                    <dt>{{ __('personnel.field_matricule') }}</dt>
                    <dd class="mb-0 fw-semibold">{{ $personnel->P_CODE }}</dd>

                    @feature('multi_site')
                    <dt title="{{ __('personnel.field_section_title') }}">{{ __('personnel.field_section_principale') }}</dt>
                    <dd class="mb-0">{{ $personnel->section?->S_CODE ?: __('common.empty_value') }}
                        @if($personnel->section?->S_DESCRIPTION)
                            <span class="text-muted">- {{ $personnel->section->S_DESCRIPTION }}</span>
                        @endif
                    </dd>
                    @endfeature

                    @feature('grades')
                    <dt>{{ __('personnel.field_grade') }}</dt>
                    <dd class="mb-0">
                        @if ($personnel->P_GRADE)
                            <img src="{{ route('personnel.grade-image', ['grade' => $personnel->P_GRADE]) }}"
                                 alt="{{ $personnel->P_GRADE }}" title="{{ $personnel->P_GRADE }}"
                                 class="ob-grade-img"
                                 onerror="this.outerHTML='<span>{{ e($personnel->P_GRADE) }}</span>'">
                        @else
                            <span class="text-muted">{{ __('common.empty_value') }}</span>
                        @endif
                    </dd>
                    @endfeature

                    <dt>{{ __('personnel.field_statut') }}</dt>
                    <dd class="mb-0">
                        <span class="ob-badge {{ $personnel->statutBadgeClass() }}">{{ $personnel->statutBadgeLabel() }}</span>
                        <span class="ob-badge {{ $personnel->etatBadgeClass() }} ms-1">{{ $personnel->etatBadgeLabel() }}</span>
                    </dd>

                    @if ($personnel->P_DATE_ENGAGEMENT)
                    <dt>{{ __('personnel.field_engagement') }}</dt>
                    <dd class="mb-0">{{ $personnel->P_DATE_ENGAGEMENT->format('d/m/Y') }}</dd>
                    @endif

                    @if (! empty($company))
                    <dt>{{ __('personnel.field_entreprise') }}</dt>
                    <dd class="mb-0">{{ $company->C_NAME }}</dd>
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
            </div>

            {{-- ── Quick-stat cards ────────────────────────────────── --}}
            <div class="col-md-5">
                <div class="row g-2">
                    @php
                        $stats = [
                            ['icon' => 'calendar-check', 'label' => __('personnel.stat_activites'), 'value' => $participationCount, 'tone' => 'info'],
                            ['icon' => 'certificate', 'label' => __('personnel.stat_competences'), 'value' => $personnel->qualifications->count(), 'tone' => 'mod'],
                            ['icon' => 'euro-sign', 'label' => __('personnel.stat_cotisations'), 'value' => \App\Support\Money::format($personnel->cotis_net), 'tone' => $personnel->cotis_net < 0 ? 'danger' : 'ok'],
                            ['icon' => 'clock', 'label' => __('personnel.stat_last_connect'), 'value' => $personnel->P_LAST_CONNECT?->format('d/m/Y') ?? __('personnel.stat_never'), 'tone' => 'muted'],
                        ];
                    @endphp
                    @foreach ($stats as $stat)
                    <div class="col-6">
                        <div class="ob-pers-stat ob-pers-stat-{{ $stat['tone'] }}">
                            <div class="ob-pers-stat-label"><i class="fas fa-{{ $stat['icon'] }} me-1" aria-hidden="true"></i>{{ $stat['label'] }}</div>
                            <div class="ob-pers-stat-value">{{ $stat['value'] }}</div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>

            @endif
        </div>
    </div>
