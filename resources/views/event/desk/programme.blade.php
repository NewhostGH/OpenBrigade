    <div class="row g-4">

        {{-- ── Identity ─────────────────────────────────────────────── --}}
        <div class="col-md-5">
            <dl class="mb-0" style="display:grid; grid-template-columns:auto 1fr; gap:5px 16px;
                                    font-size:var(--font-size-sm); align-items:baseline;">

                <dt class="text-muted fw-normal">{{ __('event.field_type') }}</dt>
                <dd class="mb-0">{{ $typeLabel ?? $event->TE_CODE ?? __('common.empty_value') }}</dd>

                <dt class="text-muted fw-normal">{{ __('event.field_lieu') }}</dt>
                <dd class="mb-0">{{ $event->E_LIEU ?: __('common.empty_value') }}</dd>

                @feature('multi_site')
                <dt class="text-muted fw-normal">{{ __('event.field_section') }}</dt>
                <dd class="mb-0">{{ $event->section?->S_DESCRIPTION ?? __('common.empty_value') }}</dd>
                @endfeature

                @if($event->chef)
                    <dt class="text-muted fw-normal">{{ __('event.field_responsable') }}</dt>
                    <dd class="mb-0">
                        <a href="{{ route('personnel.show', $event->chef->P_ID) }}"
                           class="text-decoration-none">
                            {{ $event->chef->P_PRENOM }} {{ strtoupper($event->chef->P_NOM) }}
                        </a>
                        @if($event->E_TEL)
                            <span class="text-muted ms-1">- {{ $event->E_TEL }}</span>
                        @endif
                    </dd>
                @endif

                @if($event->E_NB)
                    <dt class="text-muted fw-normal">{{ __('event.field_effectif') }}</dt>
                    <dd class="mb-0">{{ $event->E_NB }}</dd>
                @endif

                @if($event->E_ADDRESS)
                    <dt class="text-muted fw-normal">{{ __('event.field_adresse') }}</dt>
                    <dd class="mb-0">{{ $event->E_ADDRESS }}</dd>
                @endif

                @if($event->E_LIEU_RDV || $event->E_HEURE_RDV)
                    <dt class="text-muted fw-normal">{{ __('event.field_rdv') }}</dt>
                    <dd class="mb-0">
                        {{ $event->E_LIEU_RDV ?: '' }}
                        @if($event->E_HEURE_RDV)
                            <span class="text-muted">{{ __('event.at_time', ['time' => substr($event->E_HEURE_RDV, 0, 5)]) }}</span>
                        @endif
                    </dd>
                @endif

                @if($event->E_ALLOW_REINFORCEMENT)
                    <dt class="text-muted fw-normal">{{ __('event.field_renforts') }}</dt>
                    <dd class="mb-0"><span class="ob-badge ob-badge-actif">{{ __('event.renforts_actives') }}</span></dd>
                @endif

                @if($event->E_CONTACT_LOCAL || $event->E_CONTACT_TEL)
                    <dt class="text-muted fw-normal">{{ __('event.field_contact') }}</dt>
                    <dd class="mb-0">
                        {{ $event->E_CONTACT_LOCAL ?: '' }}
                        @if($event->E_CONTACT_TEL)
                            <span class="text-muted">- {{ $event->E_CONTACT_TEL }}</span>
                        @endif
                    </dd>
                @endif

                @if($event->E_WEBEX_URL)
                    <dt class="text-muted fw-normal">{{ __('event.field_conference') }}</dt>
                    <dd class="mb-0">
                        <a href="{{ $event->E_WEBEX_URL }}" target="_blank" class="text-decoration-none">
                            <i class="fas fa-video me-1"></i>{{ __('event.conf_join') }}
                        </a>
                        @if($event->E_WEBEX_PIN)
                            <span class="text-muted ms-1">{{ __('event.conf_code') }} {{ $event->E_WEBEX_PIN }}</span>
                        @endif
                        @if($event->E_WEBEX_START)
                            <span class="text-muted ms-1">{{ __('event.at_time', ['time' => substr($event->E_WEBEX_START, 0, 5)]) }}</span>
                        @endif
                    </dd>
                @endif

            </dl>
            @php $position = app(\App\Services\GeocodingService::class)->position('E', (int) $event->E_CODE); @endphp
            @if ($position)
                <x-ob-map-sources />
                <div class="ob-mini-map mt-3 border rounded" style="height:200px;" data-mini-map data-lat="{{ $position[0] }}" data-lng="{{ $position[1] }}"
                     role="img" aria-label="{{ __('event.map_label', ['place' => $event->E_ADDRESS ?: $event->E_LIEU]) }}"></div>
            @endif

            @if($event->E_CONSIGNES)
                <div class="mt-2 p-2 rounded" style="background:var(--bs-warning-bg-subtle); font-size:var(--font-size-sm); border-left:3px solid var(--bs-warning);">
                    <strong><i class="fas fa-lock me-1"></i>{{ __('event.consignes_label') }}</strong>
                    {{ $event->E_CONSIGNES }}
                </div>
            @endif
        </div>

        {{-- ── Créneaux ─────────────────────────────────────────────── --}}
        <div class="col-md-7">
            <div style="font-size:var(--font-size-xs); font-weight:600;
                        color:var(--ob-muted); text-transform:uppercase;
                        letter-spacing:.04em; margin-bottom:6px;">
                {{ __('event.creneaux_heading') }}
            </div>
            @forelse($event->horaires as $h)
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="ob-badge ob-badge-archive">{{ $h->EH_ID }}</span>
                    <span style="font-size:var(--font-size-sm)">
                        {{ \Carbon\Carbon::parse($h->EH_DATE_DEBUT)->locale('fr')->isoFormat('ddd D MMM YYYY') }}
                        @if($h->EH_DATE_FIN && $h->EH_DATE_FIN->toDateString() !== $h->EH_DATE_DEBUT->toDateString())
                            → {{ \Carbon\Carbon::parse($h->EH_DATE_FIN)->locale('fr')->isoFormat('D MMM') }}
                        @endif
                        @if($h->EH_DEBUT && substr($h->EH_DEBUT, 0, 5) !== '00:00')
                            <span class="text-muted">
                                {{ substr($h->EH_DEBUT, 0, 5) }}-{{ substr($h->EH_FIN, 0, 5) }}
                            </span>
                        @endif
                    </span>
                </div>
            @empty
                <span class="text-muted fst-italic" style="font-size:var(--font-size-sm)">{{ __('event.no_creneau') }}</span>
            @endforelse

            @if($event->E_COMMENT)
                <p class="mb-0 mt-3 text-muted" style="font-size:var(--font-size-sm); white-space:pre-line;">
                    {{ $event->E_COMMENT }}
                </p>
            @endif
        </div>

    </div>
