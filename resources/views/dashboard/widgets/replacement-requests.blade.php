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
@if ($replacementRequests['count'] > 0)
<x-ob-card :title="__('dashboard.replacement_requests.title')" icon="user-clock">
    <x-slot:actions>
        <a class="ob-widget-card-link"
           href="{{ route('replacement.index') }}" aria-label="{{ __('dashboard.open_page') }}">
            <i class="fas fa-external-link-alt" aria-hidden="true"></i>
        </a>
    </x-slot:actions>
    <div class="ob-dash-alert-item-row">
        <div class="ob-dash-alert-item-info">
            <div class="ob-dash-alert-item-label">{{ __('dashboard.replacement_requests.search_label') }}</div>
            <div class="ob-dash-alert-item-sub">
                {{ __('dashboard.replacement_requests.in_progress') }}
                @if ($replacementRequests['debut'] && $replacementRequests['fin'])
                    {{ __('dashboard.replacement_requests.date_range', ['debut' => $replacementRequests['debut'], 'fin' => $replacementRequests['fin']]) }}
                @endif
            </div>
        </div>
        <a href="{{ route('replacement.index') }}"
           style="text-decoration:none">
            <span class="ob-dash-alert-badge" style="color:var(--ob-purple-dark)">{{ $replacementRequests['count'] }}</span>
        </a>
    </div>
</x-ob-card>
@endif
