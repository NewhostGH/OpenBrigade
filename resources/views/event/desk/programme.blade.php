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
    <div class="ob-mission">
        <header class="ob-mission-head">
            <span class="ob-mission-kicker">{{ __('event.desk_mission') }}</span>
            <span class="ob-mission-no">N° {{ $event->E_CODE }}</span>
        </header>

        <div class="ob-mission-body">

        {{-- ── Identity ─────────────────────────────────────────────── --}}
        <div class="ob-mission-id">
            <dl class="ob-mission-grid mb-0">

                <dt>{{ __('event.field_type') }}</dt>
                <dd>{{ $typeLabel ?? $event->TE_CODE ?? __('common.empty_value') }}</dd>

                <dt>{{ __('event.field_lieu') }}</dt>
                <dd>{{ $event->E_LIEU ?: __('common.empty_value') }}</dd>

                @feature('multi_site')
                <dt>{{ __('event.field_section') }}</dt>
                <dd>{{ $event->section?->S_DESCRIPTION ?? __('common.empty_value') }}</dd>
                @endfeature

                @if($event->chef)
                    <dt>{{ __('event.field_responsable') }}</dt>
                    <dd>
                        <a href="{{ route('personnel.show', $event->chef->P_ID) }}"
                           class="text-decoration-none">
                            {{ $event->chef->P_PRENOM }} {{ mb_strtoupper($event->chef->P_NOM) }}
                        </a>
                        @if($event->E_TEL)
                            <span class="text-muted ms-1">- {{ $event->E_TEL }}</span>
                        @endif
                    </dd>
                @endif

                @if($event->E_NB)
                    <dt>{{ __('event.field_effectif') }}</dt>
                    <dd>{{ $event->E_NB }}</dd>
                @endif

                @if($event->E_ADDRESS)
                    <dt>{{ __('event.field_adresse') }}</dt>
                    <dd>{{ $event->E_ADDRESS }}</dd>
                @endif

                @if($event->E_LIEU_RDV || $event->E_HEURE_RDV)
                    <dt>{{ __('event.field_rdv') }}</dt>
                    <dd>
                        {{ $event->E_LIEU_RDV ?: '' }}
                        @if($event->E_HEURE_RDV)
                            <span class="text-muted">{{ __('event.at_time', ['time' => substr($event->E_HEURE_RDV, 0, 5)]) }}</span>
                        @endif
                    </dd>
                @endif

                @if($event->E_ALLOW_REINFORCEMENT)
                    <dt>{{ __('event.field_renforts') }}</dt>
                    <dd><span class="ob-badge ob-badge-actif">{{ __('event.renforts_actives') }}</span></dd>
                @endif

                @if($event->E_CONTACT_LOCAL || $event->E_CONTACT_TEL)
                    <dt>{{ __('event.field_contact') }}</dt>
                    <dd>
                        {{ $event->E_CONTACT_LOCAL ?: '' }}
                        @if($event->E_CONTACT_TEL)
                            <span class="text-muted">- {{ $event->E_CONTACT_TEL }}</span>
                        @endif
                    </dd>
                @endif

                @if($event->E_WEBEX_URL)
                    <dt>{{ __('event.field_conference') }}</dt>
                    <dd>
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
                     role="group" aria-label="{{ __('event.map_label', ['place' => $event->E_ADDRESS ?: $event->E_LIEU]) }}"></div>
            @endif

            @if($event->E_CONSIGNES)
                <div class="ob-mission-orders">
                    <span class="ob-stamp">{{ __('event.consignes_label') }}</span>
                    <p>{{ $event->E_CONSIGNES }}</p>
                </div>
            @endif
        </div>

        {{-- ── Créneaux ─────────────────────────────────────────────── --}}
        <div class="ob-mission-slots">
            <div class="ob-mission-label">{{ __('event.creneaux_heading') }}</div>
            @forelse($event->horaires as $h)
                <div class="ob-mission-slot">
                    <span class="ob-mission-slot-n">{{ $h->EH_ID }}</span>
                    <span>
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
                <div class="ob-mission-label mt-3">{{ __('event.desk_mission_remarks') }}</div>
                <p class="ob-mission-remarks">{{ $event->E_COMMENT }}</p>
            @endif
        </div>

        </div>
    </div>
