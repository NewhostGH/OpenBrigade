<ul class="nav nav-tabs mx-3 mt-3 noprint">
    <li class="nav-item">
        <a class="nav-link {{ $active === 'list' ? 'active' : '' }}" href="{{ route('personnel.qualifications', ['tab' => 'list']) }}">
            <i class="fas fa-list me-1"></i>{{ __('personnel.qual_tab_list') }}
        </a>
    </li>
    @if ($canBulk)
        <li class="nav-item">
            <a class="nav-link {{ $active === 'bulk' ? 'active' : '' }}" href="{{ route('personnel.qualifications', ['tab' => 'bulk']) }}">
                <i class="fas fa-user-check me-1"></i>{{ __('personnel.qual_tab_bulk') }}
            </a>
        </li>
    @endif
</ul>
