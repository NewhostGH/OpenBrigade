{{-- Monitoring tab bar. $active: logs|health|settings|connections --}}
<ul class="nav nav-tabs">
    @if (auth()->user()->hasPermission(49))
        @foreach ([['logs', 'stream', 'tab_logs'], ['health', 'heart-pulse', 'tab_health'], ['settings', 'sliders', 'tab_settings']] as [$id, $icon, $label])
            <li class="nav-item">
                <a class="nav-link {{ $active === $id ? 'active' : '' }}" href="{{ route('admin.monitoring', ['tab' => $id]) }}">
                    <i class="fas fa-{{ $icon }} me-1" aria-hidden="true"></i> {{ __('admin.monitoring.'.$label) }}
                </a>
            </li>
        @endforeach
    @endif
    @if (auth()->user()->hasPermission(20))
        <li class="nav-item">
            <a class="nav-link {{ $active === 'connected-users' ? 'active' : '' }}" href="{{ route('admin.monitoring', ['tab' => 'connected-users']) }}">
                <i class="fas fa-user-clock me-1" aria-hidden="true"></i> {{ __('admin.monitoring.tab_connections') }}
            </a>
        </li>
    @endif
</ul>
