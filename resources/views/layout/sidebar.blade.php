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
{{-- Sidebar: fixed column from lg up (collapsible to a rail), offcanvas drawer below. --}}
<div class="offcanvas-lg offcanvas-start ob-sidebar noprint" id="obSidebar" tabindex="-1" aria-label="{{ __('nav.main_menu') }}">
    <div class="offcanvas-header">
        <span class="ob-side-brand">
            @if (isset($appIdentity) && $appIdentity->logoUrl())
                <img height="28" width="28" src="{{ $appIdentity->logoUrl() }}" alt="">
            @else
                <img class="ob-logo" height="28" width="28" src="{{ asset('images/logo.svg') }}" alt="">
            @endif
            <span>{{ isset($appIdentity) ? $appIdentity->shortName() : config('app.name') }}</span>
        </span>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" data-bs-target="#obSidebar" aria-label="{{ __('nav.close_menu') }}"></button>
    </div>
    <div class="offcanvas-body">
        <a href="{{ route('dashboard') }}" class="ob-side-brand d-none d-lg-flex" title="{{ __('nav.home') }}">
            @if (isset($appIdentity) && $appIdentity->logoUrl())
                <img height="28" width="28" src="{{ $appIdentity->logoUrl() }}" alt="">
            @else
                <img class="ob-logo" height="28" width="28" src="{{ asset('images/logo.svg') }}" alt="">
            @endif
            <span class="ob-side-label">{{ isset($appIdentity) ? $appIdentity->shortName() : config('app.name') }}</span>
        </a>

        <div class="ob-side-search">
            <i class="fas fa-search" aria-hidden="true"></i>
            <input class="form-control form-control-sm" type="search" id="sidebarSearch" autocomplete="off" spellcheck="false"
                   placeholder="{{ __('nav.search_placeholder') }}" aria-label="{{ __('nav.search_aria') }}">
        </div>

        <nav class="ob-side-nav" aria-label="{{ __('nav.main_menu') }}">
            @foreach ($navGroups ?? [] as $group)
                @if ($group['url'])
                    <div class="ob-navgroup">
                        <a class="ob-side-group ob-side-direct {{ $group['active'] ? 'active' : '' }}" href="{{ $group['url'] }}"
                           data-nav-key="{{ $group['code'] }}" title="{{ $group['label'] }}" @if ($group['active']) aria-current="page" @endif>
                            <span class="ob-mod"><i class="fas fa-{{ $group['icon'] }}" aria-hidden="true"></i></span>
                            <span class="ob-side-label">{{ $group['label'] }}</span>
                        </a>
                    </div>
                @else
                    <div class="ob-navgroup {{ $group['dim'] ? 'ob-dim' : '' }}" data-group="{{ $group['code'] }}">
                        <button class="ob-side-group {{ $group['active'] ? '' : 'collapsed' }}" type="button" title="{{ $group['label'] }}"
                                data-bs-toggle="collapse" data-bs-target="#menu-{{ $group['code'] }}"
                                aria-controls="menu-{{ $group['code'] }}" aria-expanded="{{ $group['active'] ? 'true' : 'false' }}">
                            <span class="ob-mod"><i class="fas fa-{{ $group['icon'] }}" aria-hidden="true"></i></span>
                            <span class="ob-side-label">{{ $group['label'] }}</span>
                            <i class="fas fa-chevron-down ob-side-chevron" aria-hidden="true"></i>
                        </button>
                        <div class="collapse {{ $group['active'] ? 'show' : '' }}" id="menu-{{ $group['code'] }}">
                            {{-- Rail: the list flies out beside the icon on hover, under its group name. --}}
                            <div class="ob-side-flyhead" aria-hidden="true">{{ $group['label'] }}</div>
                            <ul class="ob-side-list">
                                @foreach ($group['items'] as $item)
                                    <li class="ob-side-item">
                                        <a class="nav-link {{ $item['active'] ? 'active' : '' }}" href="{{ $item['url'] }}"
                                           data-nav-key="{{ $item['key'] }}" @if ($item['active']) aria-current="page" @endif>
                                            <i class="fas fa-{{ $item['icon'] ?: 'circle' }} fa-fw" aria-hidden="true"></i><span>{{ $item['label'] }}</span>
                                        </a>
                                        <button type="button" class="ob-side-open" data-win-open="{{ $item['url'] }}" data-icon="{{ $item['icon'] ?: 'file-alt' }}" data-label="{{ $item['label'] }}"
                                                title="{{ __('nav.window_open') }}" aria-label="{{ __('nav.window_open') }} : {{ $item['label'] }}">
                                            <i class="fas fa-window-restore" aria-hidden="true"></i>
                                        </button>
                                        <button type="button" class="ob-pin {{ $item['pinned'] ? 'pinned' : '' }}" data-key="{{ $item['key'] }}"
                                                data-label-pin="{{ __('nav.pin_aria') }} : {{ $item['label'] }}" data-label-unpin="{{ __('nav.unpin_aria') }} : {{ $item['label'] }}"
                                                aria-pressed="{{ $item['pinned'] ? 'true' : 'false' }}"
                                                aria-label="{{ ($item['pinned'] ? __('nav.unpin_aria') : __('nav.pin_aria')).' : '.$item['label'] }}"
                                                title="{{ $item['pinned'] ? __('nav.unpin') : __('nav.pin') }}">
                                            <i class="fas fa-thumbtack" aria-hidden="true"></i>
                                        </button>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                @endif
            @endforeach
            <p class="ob-side-empty" hidden>{{ __('nav.search_empty') }}</p>
        </nav>

        <div class="ob-side-collapse d-none d-lg-block">
            <button class="ob-side-group" type="button" id="railToggle" aria-pressed="false" data-url="{{ route('preferences.ui') }}"
                    data-label-collapse="{{ __('nav.collapse_menu') }}" data-label-expand="{{ __('nav.expand_menu') }}" title="{{ __('nav.collapse_menu') }}">
                <span class="ob-mod"><i class="fas fa-angle-double-left" aria-hidden="true"></i></span>
                <span class="ob-side-label">{{ __('nav.collapse_menu') }}</span>
            </button>
        </div>
    </div>
</div>
