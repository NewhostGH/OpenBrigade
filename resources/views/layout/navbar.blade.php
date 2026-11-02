@php
    $user = auth()->user();
    $features = app(\App\Services\FeatureService::class);
    $ctxSections = $ctxSections ?? collect();
    $ctxRoles = $ctxRoles ?? collect();
    $activeSection = $ctxActiveSection !== null ? $ctxSections->firstWhere('S_ID', $ctxActiveSection) : null;
    $activeSectionLabel = $ctxActiveSection !== null
        ? ($activeSection->S_CODE ?? $activeSection->S_DESCRIPTION ?? __('nav.section_fallback'))
        : __('nav.all_my_sections');
    $activeRoleLabel = $ctxActiveRole
        ? (optional($ctxRoles->firstWhere('id', $ctxActiveRole))->name ?? __('nav.role_fallback'))
        : __('nav.all_my_roles');
    $multiSite = $features->isEnabled('multi_site');

    // Quick add: one entry per creation page the user may open.
    $quickAdd = array_filter([
        $user->hasPermission(1) ? ['personnel.create', 'user-plus', 'nav.add_personnel'] : null,
        $user->hasPermission(15) ? ['event.create', 'calendar-plus', 'nav.add_event'] : null,
        $user->hasPermission(17) && $features->isEnabled('vehicules') ? ['vehicle.create', 'truck', 'nav.add_vehicle'] : null,
        $user->hasPermission(70) && $features->isEnabled('materiel') ? ['equipment.create', 'toolbox', 'nav.add_equipment'] : null,
        $user->hasPermission(71) && $features->isEnabled('consommables') ? ['consumable.create', 'boxes', 'nav.add_consumable'] : null,
    ]);

    $chatUnread = 0;
    if ($user->hasPermission(51) && $features->isEnabled('chat') && ! request()->routeIs('chat.index')) {
        try {
            $chatUnread = app(\App\Services\ChatService::class)->unread($user);
        } catch (\Throwable) {
            // chat tables missing: never break the navbar
        }
    }
    $initials = mb_strtoupper(mb_substr((string) $user->P_PRENOM, 0, 1).mb_substr((string) $user->P_NOM, 0, 1));
@endphp
<nav class="navbar navbar-expand-lg fixed-top ob-navbar noprint" aria-label="{{ __('nav.my_account') }}">
    <div class="ob-navbar-row">
        <a class="btn ob-bar-btn" href="{{ route('dashboard') }}" title="{{ __('nav.home') }}" aria-label="{{ __('nav.home') }}">
            <i class="fas fa-home" aria-hidden="true"></i>
        </a>
        <button class="btn ob-bar-btn d-lg-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#obSidebar"
                aria-controls="obSidebar" title="{{ __('nav.menu') }}" aria-label="{{ __('nav.menu') }}">
            <i class="fas fa-bars" aria-hidden="true"></i>
        </button>

        {{-- Pinned shortcuts (siglets) --}}
        <div class="ob-siglets d-none d-md-flex" id="navSiglets" aria-label="{{ __('nav.shortcuts_aria') }}"
             data-hint="{{ __('nav.shortcuts_hint') }}" data-unpin-label="{{ __('nav.unpin_aria') }}">
            @forelse ($pinnedShortcuts ?? [] as $shortcut)
                <a class="ob-siglet" href="{{ $shortcut['url'] }}" data-key="{{ $shortcut['key'] }}">
                    @if ($shortcut['icon'] !== '')<i class="fas fa-{{ $shortcut['icon'] }}" aria-hidden="true"></i>@endif
                    <span>{{ $shortcut['label'] }}</span>
                    <button type="button" class="btn-close ob-siglet-unpin" data-key="{{ $shortcut['key'] }}" aria-label="{{ __('nav.unpin_aria') }} : {{ $shortcut['label'] }}"></button>
                </a>
            @empty
                <span class="ob-siglet-hint">{{ __('nav.shortcuts_hint') }} <i class="fas fa-thumbtack" aria-hidden="true"></i></span>
            @endforelse
        </div>

        <div class="ob-dock" id="winDock" role="group" aria-label="{{ __('nav.windows_dock') }}" hidden></div>

        <button class="btn ob-bar-btn d-lg-none ms-auto" type="button" data-bs-toggle="collapse" data-bs-target="#navbarMain"
                aria-controls="navbarMain" aria-expanded="false" title="{{ __('nav.more') }}" aria-label="{{ __('nav.more') }}">
            <i class="fas fa-chevron-down" aria-hidden="true"></i>
        </button>

        <div class="collapse navbar-collapse ob-navbar-panel" id="navbarMain">
            {{-- Quick member search (#126, legacy livesearch.php) --}}
            @if ($user->hasPermission(40))
                <div class="ob-bar-search position-relative" data-quick-search data-url="{{ route('quick-search') }}">
                    <i class="fas fa-search" aria-hidden="true"></i>
                    <input type="search" class="form-control form-control-sm" autocomplete="off"
                           placeholder="{{ __('nav.quick_search') }}" aria-label="{{ __('nav.quick_search') }}">
                    <div class="list-group position-absolute ob-bar-search-results" hidden></div>
                </div>
            @endif

            {{-- Section + role: one pill, one panel with two columns --}}
            <div class="dropdown ob-ctx">
                <button class="ob-ctx-btn" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside"
                        aria-expanded="false" aria-label="{{ __('nav.context_aria') }}">
                    @if ($multiSite)
                        <span class="ob-ctx-part" data-ctx-focus="section" title="{{ __('nav.active_section') }}">
                            <i class="fas fa-sitemap" aria-hidden="true"></i><b>{{ $activeSectionLabel }}</b>
                        </span>
                    @endif
                    <span class="ob-ctx-part" data-ctx-focus="role" title="{{ __('nav.active_role') }}">
                        <i class="fas fa-user-tie" aria-hidden="true"></i><b>{{ $activeRoleLabel }}</b>
                    </span>
                    <i class="fas fa-chevron-down ob-chev" aria-hidden="true"></i>
                </button>
                <div class="dropdown-menu dropdown-menu-end ob-ctx-menu {{ $multiSite ? '' : 'ob-ctx-menu-single' }}">
                    @if ($multiSite)
                        <div class="ob-ctx-col" data-col="section">
                            <div class="ob-menu-head"><i class="fas fa-sitemap me-1" aria-hidden="true"></i> {{ __('nav.active_section') }}</div>
                            @if ($ctxSections->count() > 6)
                                <input class="form-control form-control-sm mb-2 rounded-pill" type="search" data-ctx-search
                                       placeholder="{{ __('nav.section_search') }}" aria-label="{{ __('nav.section_search') }}">
                            @endif
                            <a class="ob-pick {{ $ctxActiveSection === null ? 'active' : '' }}" href="{{ route('context.section', ['s' => 'all']) }}"
                               data-ctx="section" data-label="{{ __('nav.all_my_sections') }}">
                                <i class="fas fa-layer-group fa-fw" aria-hidden="true"></i>
                                <span>{{ __('nav.all_my_sections') }}<small>{{ __('nav.all_my_sections_sub') }}</small></span>
                                <i class="fas fa-check ob-check" aria-hidden="true"></i>
                            </a>
                            @forelse ($ctxSections as $s)
                                @php
                                    $depth = (int) ($s->depth ?? 0);
                                    $isOrgRoot = (int) $s->S_ID === 0;
                                    $isRoot = (int) ($s->S_PARENT ?? 0) === 0;
                                @endphp
                                <a class="ob-pick {{ (int) $s->S_ID === (int) $ctxActiveSection ? 'active' : '' }}" style="--lvl: {{ min($depth, 4) }}"
                                   href="{{ route('context.section', ['s' => $s->S_ID]) }}" data-ctx="section" data-label="{{ $s->S_DESCRIPTION }} {{ $s->S_CODE }}">
                                    <i class="fas fa-{{ $isOrgRoot ? 'sitemap' : 'building' }} fa-fw" aria-hidden="true"></i>
                                    <span>{{ $s->S_DESCRIPTION }}<small>{{ $isOrgRoot ? __('nav.section_badge_org') : ($isRoot ? __('nav.section_badge_site') : $s->S_CODE) }}</small></span>
                                    <i class="fas fa-check ob-check" aria-hidden="true"></i>
                                </a>
                            @empty
                                <span class="ob-pick-empty">{{ __('nav.no_section_assigned') }}</span>
                            @endforelse
                        </div>
                    @endif
                    <div class="ob-ctx-col" data-col="role">
                        <div class="ob-menu-head"><i class="fas fa-user-tie me-1" aria-hidden="true"></i> {{ __('nav.act_as') }}</div>
                        <a class="ob-pick {{ $ctxActiveRole ? '' : 'active' }}" href="{{ route('context.role', ['r' => 'all']) }}" data-ctx="role">
                            <i class="fas fa-users fa-fw" aria-hidden="true"></i>
                            <span>{{ __('nav.all_my_roles') }}<small>{{ __('nav.all_my_roles_sub') }}</small></span>
                            <i class="fas fa-check ob-check" aria-hidden="true"></i>
                        </a>
                        @foreach ($ctxRoles as $r)
                            <a class="ob-pick {{ (int) $r->id === (int) $ctxActiveRole ? 'active' : '' }}" href="{{ route('context.role', ['r' => $r->id]) }}" data-ctx="role">
                                <i class="fas fa-user-tie fa-fw" aria-hidden="true"></i>
                                <span>{{ $r->name }}@if (! empty($r->inherited))<small>{{ __('nav.role_inherited') }}</small>@endif</span>
                                <i class="fas fa-check ob-check" aria-hidden="true"></i>
                            </a>
                        @endforeach
                    </div>
                </div>
            </div>

            <div class="ob-navbar-actions">
                {{-- Unread chat messages (#121) --}}
                @if ($chatUnread > 0)
                    <a href="{{ route('chat.index') }}" class="btn ob-bar-btn ob-round position-relative"
                       title="{{ trans_choice('chat.unread', $chatUnread, ['count' => $chatUnread]) }}" aria-label="{{ trans_choice('chat.unread', $chatUnread, ['count' => $chatUnread]) }}">
                        <i class="fas fa-comments" aria-hidden="true"></i>
                        <span class="ob-bar-count">{{ $chatUnread > 99 ? '99+' : $chatUnread }}</span>
                    </a>
                @endif

                @if ($quickAdd !== [])
                    <div class="dropdown">
                        <button class="btn btn-primary ob-round" type="button" data-bs-toggle="dropdown" aria-expanded="false"
                                title="{{ __('nav.quick_add') }}" aria-label="{{ __('nav.quick_add') }}">
                            <i class="fas fa-plus" aria-hidden="true"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li><h6 class="dropdown-header">{{ __('nav.quick_add') }}</h6></li>
                            @foreach ($quickAdd as [$route, $icon, $label])
                                <li><a class="dropdown-item" href="{{ route($route) }}"><i class="fas fa-{{ $icon }} fa-fw me-1" aria-hidden="true"></i> {{ __($label) }}</a></li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <a class="btn ob-bar-btn ob-round" href="{{ route('about') }}" title="{{ __('nav.help') }}" aria-label="{{ __('nav.help') }}">
                    <i class="fas fa-question" aria-hidden="true"></i>
                </a>

                <div class="dropdown ms-auto ms-lg-0">
                    <button class="btn ob-bar-btn ob-user" type="button" data-bs-toggle="dropdown" aria-expanded="false" title="{{ __('nav.my_account') }}">
                        <img src="{{ $user->getAvatarUrl() }}" class="ob-user-avatar" alt="" onerror="this.hidden = true; this.nextElementSibling.hidden = false">
                        <span class="ob-user-avatar ob-user-initials" aria-hidden="true" hidden>{{ $initials }}</span>
                        <span class="d-none d-xl-inline">{{ $user->P_PRENOM }} {{ mb_strtoupper((string) $user->P_NOM) }}</span>
                        <i class="fas fa-chevron-down ob-chev" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end ob-user-menu">
                        <li class="ob-user-head">
                            <span class="ob-user-initials ob-user-initials-lg" aria-hidden="true">{{ $initials }}</span>
                            <div>
                                <div class="fw-bold">{{ $user->P_PRENOM }} {{ mb_strtoupper((string) $user->P_NOM) }}</div>
                                <div class="small text-muted">{{ $activeRoleLabel }}</div>
                            </div>
                        </li>
                        <li><a class="dropdown-item" href="{{ route('personnel.show', $user->P_ID) }}"><i class="fas fa-user fa-fw me-1" aria-hidden="true"></i> {{ __('nav.my_profile') }}</a></li>
                        <li><a class="dropdown-item" href="{{ route('my-permissions') }}"><i class="fas fa-id-card fa-fw me-1" aria-hidden="true"></i> {{ __('nav.my_rights') }}</a></li>
                        <li><a class="dropdown-item" href="{{ route('account.auth') }}"><i class="fas fa-shield-alt fa-fw me-1" aria-hidden="true"></i> {{ __('nav.authentication') }}</a></li>
                        <li><a class="dropdown-item" href="{{ route('personnel.preferences', $user->P_ID) }}"><i class="fas fa-sliders-h fa-fw me-1" aria-hidden="true"></i> {{ __('nav.my_preferences') }}</a></li>
                        @includeWhen(View::exists('layout._theme-picker'), 'layout._theme-picker')
                        <li><hr class="dropdown-divider"></li>
                        <li>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="dropdown-item text-danger"><i class="fas fa-power-off fa-fw me-1" aria-hidden="true"></i> {{ __('nav.logout') }}</button>
                            </form>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</nav>
