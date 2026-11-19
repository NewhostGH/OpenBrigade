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
<x-ob-card :title="__('dashboard.welcome.title')" icon="user">
    <x-slot:actions>
        <a class="ob-widget-card-link" href="{{ route('personnel.show', $welcome['user']->P_ID) }}" aria-label="{{ __('dashboard.open_page') }}">
            <i class="fas fa-external-link-alt" aria-hidden="true"></i>
        </a>
    </x-slot:actions>
    <div class="d-flex gap-3 align-items-center">
        <a href="{{ route('personnel.show', $welcome['user']->P_ID) }}" tabindex="-1" aria-hidden="true">
            <img src="{{ $welcome['avatarSrc'] }}" alt=""
                 class="ob-dash-welcome-avatar"
                 onerror="this.src='{{ $welcome['avatarFallback'] }}'">
        </a>
        <div class="ob-dash-welcome-info">
            <p class="ob-dash-welcome-name">
                <a href="{{ route('personnel.show', $welcome['user']->P_ID) }}" style="color:inherit;text-decoration:none;">
                    {{ Str::ucfirst(mb_strtolower($welcome['user']->P_PRENOM ?? '')) }}
                    {{ mb_strtoupper($welcome['user']->P_NOM ?? '') }}
                </a>
            </p>
            <p class="ob-dash-welcome-meta">{{ __('dashboard.welcome.number_prefix', ['id' => $welcome['user']->P_ID]) }}</p>
            @if ($welcome['section'])
                <p class="ob-dash-welcome-meta">{{ $welcome['section']->S_DESCRIPTION }}</p>
            @endif
            <p class="ob-dash-welcome-date">
                {{ ucfirst(\Carbon\Carbon::now()->locale('fr_FR')->isoFormat('dddd D MMMM YYYY')) }}
                · {{ __('dashboard.welcome.week_prefix', ['week' => date('W')]) }}
            </p>
        </div>
    </div>

    @if (!empty($welcome['missingFields']))
        <div class="ob-dash-missing-fields mt-2">
            <div class="ob-dash-missing-fields-title">
                <i class="fas fa-exclamation-triangle"></i> {{ __('dashboard.welcome.incomplete_title') }}
            </div>
            @foreach ($welcome['missingFields'] as $field)
                <span class="ob-dash-missing-field-tag">{{ $field }}</span>
            @endforeach
            <div style="margin-top:6px">
                <a href="{{ route('personnel.show', $welcome['user']->P_ID) }}" style="font-size:var(--font-size-xs)">
                    {!! __('dashboard.welcome.complete_link') !!}
                </a>
            </div>
        </div>
    @endif
</x-ob-card>
