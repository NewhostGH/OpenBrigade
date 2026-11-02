{{-- Tableau de garde: one URL per tab (UI migration plan §4). The pages are restyled in phase 5. --}}
<ul class="nav nav-tabs mx-3 mt-3 noprint">
    @foreach ([
        ['duty.index', 'calendar-week', __('duty.tab_week'), 61],
        ['duty.on-call', 'calendar-alt', __('duty.tab_month'), 52],
        ['duty.calendar', 'calendar', __('duty.tab_calendar'), 61],
        ['duty.roster', 'th', __('duty.tab_roster'), 61],
    ] as [$route, $icon, $label, $permission])
        @if (auth()->user()?->hasPermission($permission))
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs($route . '*') ? 'active' : '' }}" href="{{ route($route) }}" @if (request()->routeIs($route . '*')) aria-current="page" @endif>
                    <i class="fas fa-{{ $icon }} me-1"></i>{{ $label }}
                </a>
            </li>
        @endif
    @endforeach
</ul>
