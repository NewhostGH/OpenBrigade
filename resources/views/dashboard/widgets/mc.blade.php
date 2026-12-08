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
<x-ob-card :title="__('dashboard.mc.title')" icon="ambulance">
    <x-slot:actions>
        <a class="ob-widget-card-link" href="{{ route('logbook.index') }}" aria-label="{{ __('dashboard.open_page') }}">
            <i class="fas fa-external-link-alt" aria-hidden="true"></i>
        </a>
    </x-slot:actions>
    @forelse ($mc['events'] as $e)
        <div class="ob-dash-event-row">
            <div class="ob-dash-event-status">
                <i class="fas fa-circle ob-dash-event-open" style="font-size:8px;margin-top:5px;"></i>
            </div>
            <div class="ob-dash-event-info">
                <a class="ob-dash-event-title"
                   href="{{ route('event.show', $e->E_CODE) }}">
                    {{ $e->E_LIBELLE }}
                </a>
                <div class="ob-dash-event-meta">{{ $e->DEBUTDATE }}-{{ $e->FINDATE }}</div>
            </div>
            <div class="ob-dash-event-date">{{ $e->FORMDATE }}</div>
        </div>
    @empty
        <p class="ob-widget-empty">{{ __('dashboard.mc.empty') }}</p>
    @endforelse
</x-ob-card>
