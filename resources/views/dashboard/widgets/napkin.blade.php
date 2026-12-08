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
@if ($napkin)
    <x-ob-card :title="__('dashboard.napkin.title')" icon="pen-fancy" body-class="ob-widget-card-body p-0">
        <x-slot:actions>
            <a class="ob-widget-card-link" href="{{ route('statistics.dashboard') }}" aria-label="{{ __('dashboard.open_page') }}">
                <i class="fas fa-external-link-alt" aria-hidden="true"></i>
            </a>
        </x-slot:actions>
        @include('statistics._napkin', $napkin + ['compact' => true, 'years' => [], 'level' => $numberEvents])
    </x-ob-card>
    @push('scripts')
        @vite(['resources/js/ob-statistics-index.js'])
    @endpush
@endif
