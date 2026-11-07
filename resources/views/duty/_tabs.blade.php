{{-- Tableau de garde: one URL per tab (UI migration plan §4). Garde du jour is its own page. --}}
<ul class="nav nav-tabs mb-3 noprint">
    @foreach ([
        ['duty.day', 'chalkboard', __('duty.tab_day'), 61],
        ['duty.index', 'calendar-week', __('duty.tab_week'), 61],
        ['duty.on-call', 'calendar-alt', __('duty.tab_month'), 52],
        ['duty.roster', 'th', __('duty.tab_roster'), 61],
    ] as [$route, $icon, $label, $permission])
        @if (auth()->user()?->hasPermission($permission))
            @php($here = request()->routeIs($route) || ($route === 'duty.on-call' && request()->routeIs('duty.on-call.*')))
            <li class="nav-item">
                <a class="nav-link {{ $here ? 'active' : '' }}" href="{{ route($route) }}" @if ($here) aria-current="page" @endif>
                    <i class="fas fa-{{ $icon }} me-1" aria-hidden="true"></i>{{ $label }}
                </a>
            </li>
        @endif
    @endforeach
</ul>
