{{-- Administration ▸ Notifications tab bar. $active: settings|notifications|templates|layout|queue --}}
<ul class="nav nav-tabs mx-3 mt-3">
    @foreach ([
        'settings' => ['admin.notifications', 'sliders-h'],
        'notifications' => ['admin.notifications.list', 'bell'],
        'templates' => ['admin.notifications.templates', 'file-alt'],
        'layout' => ['admin.notifications.layout', 'paint-brush'],
        'queue' => ['admin.notifications.queue', 'inbox'],
    ] as $key => [$route, $icon])
        <li class="nav-item">
            <a class="nav-link {{ $active === $key ? 'active' : '' }}" href="{{ route('admin.notifications', ['tab' => $key]) }}">
                <i class="fas fa-{{ $icon }} me-1"></i>{{ __('notification.tab_'.$key) }}
            </a>
        </li>
    @endforeach
</ul>
