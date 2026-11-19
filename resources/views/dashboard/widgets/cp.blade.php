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
@use('Illuminate\Support\Str')
@if ($cp['count'] > 0)
<x-ob-card :title="__('dashboard.cp.title')" icon="umbrella-beach">
    <x-slot:actions>
        <a class="ob-widget-card-link" href="{{ route('unavailability.index', ['tab' => 'section', 'status' => 'all']) }}" aria-label="{{ __('dashboard.open_page') }}">
            <i class="fas fa-external-link-alt" aria-hidden="true"></i>
        </a>
    </x-slot:actions>
    @foreach ($cp['items'] as $item)
        <a class="ob-dash-alert-item-row"
           href="{{ route('unavailability.index', ['tab' => 'section', 'status' => 'pending']) }}">
            <div class="ob-dash-alert-item-info">
                <div class="ob-dash-alert-item-label">
                    {{ Str::ucfirst(mb_strtolower($item->P_PRENOM)) }} {{ mb_strtoupper($item->P_NOM) }}
                </div>
                <div class="ob-dash-alert-item-sub">
                    {{ $item->TI_LIBELLE }} {{ __('dashboard.cp.date_range', ['debut' => $item->I_DEBUT, 'fin' => $item->I_FIN]) }}
                </div>
            </div>
            <span class="ob-dash-day-label ob-dash-day-label-orange">{{ __('dashboard.cp.to_valdiate') }}</span>
        </a>
    @endforeach
</x-ob-card>
@endif
