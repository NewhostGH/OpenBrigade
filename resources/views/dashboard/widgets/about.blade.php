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
<x-ob-card :title="__('dashboard.about.title')" icon="info-circle">
    <x-slot:actions>
        <a class="ob-widget-card-link" href="{{ route('about') }}" aria-label="{{ __('dashboard.open_page') }}">
            <i class="fas fa-external-link-alt" aria-hidden="true"></i>
        </a>
    </x-slot:actions>
    <a class="ob-dash-about-row" href="https://github.com/NewhostGH/OpenBrigade" target="_blank" rel="noopener">
        <div class="ob-dash-about-icon ob-dash-stat-icon-blue">
            <i class="fas fa-book"></i>
        </div>
        <span class="ob-dash-about-text">{{ __('dashboard.about.doc_online') }}</span>
        <i class="fas fa-arrow-right ob-dash-about-arrow"></i>
    </a>

    <a class="ob-dash-about-row" href="https://github.com/NewhostGH/OpenBrigade" target="_blank" rel="noopener">
        <div class="ob-dash-about-icon" style="background:var(--ob-purple-bg);color:var(--ob-purple);">
            <i class="fas fa-hands-helping"></i>
        </div>
        <span class="ob-dash-about-text">{{ __('dashboard.about.community') }}</span>
        <i class="fas fa-arrow-right ob-dash-about-arrow"></i>
    </a>

    @if (!empty($about['supportEmail']))
    <a class="ob-dash-about-row" href="mailto:{{ $about['supportEmail'] }}">
        <div class="ob-dash-about-icon ob-dash-stat-icon-green">
            <i class="fas fa-envelope"></i>
        </div>
        <span class="ob-dash-about-text">{{ __('dashboard.about.support', ['email' => $about['supportEmail']]) }}</span>
        <i class="fas fa-arrow-right ob-dash-about-arrow"></i>
    </a>
    @endif

    <a class="ob-dash-about-row" href="{{ route('about') }}">
        <div class="ob-dash-about-icon ob-dash-stat-icon-orange">
            <i class="fas fa-info"></i>
        </div>
        <span class="ob-dash-about-text">
            {{ config('brigade.product') }} · {{ __('dashboard.about.version') }} <strong>{{ $about['version'] }}</strong>
        </span>
        <i class="fas fa-arrow-right ob-dash-about-arrow"></i>
    </a>
</x-ob-card>
