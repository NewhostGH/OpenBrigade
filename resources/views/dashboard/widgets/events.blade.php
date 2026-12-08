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
<x-ob-card :title="__('dashboard.events.title')" icon="calendar-check">
    <x-slot:actions>
        <a class="ob-widget-card-link" href="{{ route('event.index') }}">
            {{ $events['sectionName'] }} <i class="fas fa-external-link-alt ms-1" aria-hidden="true"></i>
        </a>
    </x-slot:actions>
{{-- i18n-ignore --}}
    @forelse ($events['events'] as $e)
        @php
            $openIcon = $e->E_CLOSED // i18n-ignore
                ? '<i class="fas fa-lock ob-dash-event-closed" title="' . e(__('dashboard.events.closed_title')) . '"></i>' // i18n-ignore
                : '<i class="fas fa-unlock ob-dash-event-open" title="' . e(__('dashboard.events.open_title')) . '"></i>'; // i18n-ignore
            $sess = $e->EH_ID > 1 ? ' ' . __('dashboard.events.session_prefix') . $e->EH_ID : ''; // i18n-ignore
        @endphp
        <div class="ob-dash-event-row">
            <div class="ob-dash-event-status">{!! $openIcon !!}</div>
            <div class="ob-dash-event-info">
                <a class="ob-dash-event-title" href="{{ route('event.show', $e->E_CODE) }}">
                    {{ $e->E_LIBELLE }}{{ $sess }}
                </a>
                <div class="ob-dash-event-meta">{{ $e->TE_LIBELLE }}@if($e->E_LIEU) · {{ $e->E_LIEU }}@endif</div>
            </div>
            <div class="ob-dash-event-date">
                {{ $e->FORMDATE1 }}<br>
                <span>{{ $e->DEBUTDATE }}-{{ $e->FINDATE }}</span>
            </div>
        </div>
    @empty
        <p class="ob-widget-empty">{{ __('dashboard.events.empty') }}</p>
    @endforelse
</x-ob-card>