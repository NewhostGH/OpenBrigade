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
@if (!empty($vehicles['items']))
    <x-ob-card :title="__('dashboard.vehicles.title')" icon="truck">
        <x-slot:actions>
            <a class="ob-widget-card-link" href="{{ route('vehicle.index') }}" aria-label="{{ __('dashboard.open_page') }}">
                <i class="fas fa-external-link-alt" aria-hidden="true"></i>
            </a>
        </x-slot:actions>
        @foreach ($vehicles['items'] as $item)
            <a class="ob-dash-alert-item-row" href="{{ url($item['url']) }}">
                <div class="ob-dash-alert-item-info">
                    <div class="ob-dash-alert-item-label">{{ $item['label'] }}</div>
                    @if ($item['sub'])
                        <div class="ob-dash-alert-item-sub">{{ $item['sub'] }}</div>
                    @endif
                </div>
                <span class="ob-dash-alert-badge ob-dash-badge-{{ $item['level'] }}">{{ $item['count'] }}</span>
                <i class="fas fa-chevron-right" style="font-size:10px;color:var(--ob-muted)"></i>
            </a>
        @endforeach
    </x-ob-card>
@endif