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
<x-ob-card :title="__('dashboard.agenda.title')" icon="calendar-day">
    <x-slot:actions>
        <a class="ob-widget-card-link" href="{{ route('planning.index') }}"
           title="{{ __('dashboard.agenda.open_calendar') }}" aria-label="{{ __('dashboard.agenda.open_calendar') }}">
            <i class="fas fa-external-link-alt" aria-hidden="true"></i>
        </a>
    </x-slot:actions>
    {{-- The same spiral-bound sheet as Mon planning ▸ Calendrier. --}}
    <div class="ob-wallcal ob-wallcal-compact">
        <div data-ob-calendar data-compact
             data-events-url="{{ route('planning.events') }}"
             data-initial-view="dayGridMonth"
             data-empty-text="{{ __('dashboard.agenda.empty') }}"></div>
    </div>
</x-ob-card>

@once
    @push('scripts')
        @vite('resources/js/ob-calendar.js')
    @endpush
@endonce
