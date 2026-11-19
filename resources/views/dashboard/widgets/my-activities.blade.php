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
<x-ob-card :title="__('dashboard.my_activities.title')" icon="calendar">
    <x-slot:actions>
        <a class="ob-widget-card-link"
           href="{{ route('personnel.show', auth()->id()) }}" aria-label="{{ __('dashboard.open_page') }}">
            <i class="fas fa-external-link-alt" aria-hidden="true"></i>
        </a>
    </x-slot:actions>
{{-- i18n-ignore --}}
    @forelse ($myActivities['events'] as $e)
        @php
            $sess = ($e->EH_ID ?? 1) > 1 ? ' ' . __('dashboard.my_activities.session_prefix') . $e->EH_ID : ''; // i18n-ignore
        @endphp
        <div class="ob-dash-event-row">
            <div class="ob-dash-event-status">
                @if (!empty($e->EP_ASTREINTE))
                    <i class="fas fa-star ob-dash-event-open" title="{{ __('dashboard.my_activities.astreinte_title') }}" style="color:var(--ob-accent)"></i>
                @elseif ($e->E_CLOSED)
                    <i class="fas fa-lock ob-dash-event-closed" title="{{ __('dashboard.my_activities.closed_title') }}"></i>
                @else
                    <i class="fas fa-check-circle" style="color:var(--ob-ok-ink)" title="{{ __('dashboard.my_activities.registered_title') }}"></i>
                @endif
            </div>
            <div class="ob-dash-event-info">
                <a class="ob-dash-event-title"
                   href="{{ route('event.show', $e->E_CODE) }}">
                    {{ $e->E_LIBELLE }}{{ $sess }}
                </a>
                <div class="ob-dash-event-meta">
                    {{ $e->TE_LIBELLE }}@if($e->E_LIEU) · {{ $e->E_LIEU }}@endif
                </div>
            </div>
            <div class="ob-dash-event-date">
                {{ $e->FORMDATE }}<br>
                <span>{{ $e->DEBUTDATE }}-{{ $e->FINDATE }}</span>
            </div>
        </div>
    @empty
        <p class="ob-widget-empty">{{ __('dashboard.my_activities.empty') }}</p>
    @endforelse
</x-ob-card>
