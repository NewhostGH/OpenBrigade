{{-- Statistiques ▸ Reporting tab bar. $active: reports --}}
<ul class="nav nav-tabs mx-3 mt-3 noprint">
    <li class="nav-item">
        <a class="nav-link {{ $active === 'reports' ? 'active' : '' }}" href="{{ route('reports.index') }}">
            <i class="fas fa-table me-1"></i>{{ __('reports.tab_reports') }}
        </a>
    </li>
</ul>
