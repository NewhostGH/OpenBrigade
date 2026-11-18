<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link {{ $active === 'maintenance' ? 'active' : '' }}" href="{{ route('admin.maintenance', ['tab' => 'maintenance']) }}">
            <i class="fas fa-tools me-1"></i> {{ __('nav.items.maintenance') }}
        </a>
    </li>
    <li class="nav-item">
        <a class="nav-link {{ $active === 'backup' ? 'active' : '' }}" href="{{ route('admin.maintenance', ['tab' => 'backup']) }}">
            <i class="fas fa-database me-1"></i> {{ __('nav.items.backup') }}
        </a>
    </li>
</ul>
