{{-- Statistiques ▸ Reporting tab bar. $active: reports|billing|expenses --}}
@php
    $u = auth()->user();
    $features = app(\App\Services\FeatureService::class);
    $expenseReports = $features->isEnabled('notes') && collect([59, 73, 74, 75])->contains(fn ($fid) => $u->hasPermission($fid));
@endphp
<ul class="nav nav-tabs mx-3 mt-3 noprint">
    @if ($u->hasPermission(27))
        <li class="nav-item">
            <a class="nav-link {{ $active === 'reports' ? 'active' : '' }}" href="{{ route('reports.index') }}"><i class="fas fa-table me-1"></i>{{ __('reports.tab_reports') }}</a>
        </li>
    @endif
    @if ($features->isEnabled('client') && $u->hasPermission(29))
        <li class="nav-item">
            <a class="nav-link {{ $active === 'billing' ? 'active' : '' }}" href="{{ route('billing.reports') }}"><i class="fas fa-file-invoice-dollar me-1"></i>{{ __('reports.tab_billing') }}</a>
        </li>
    @endif
    @if ($expenseReports)
        <li class="nav-item">
            <a class="nav-link {{ $active === 'expenses' ? 'active' : '' }}" href="{{ route('reports.expenses') }}"><i class="fas fa-file-invoice me-1"></i>{{ __('reports.tab_expenses') }}</a>
        </li>
    @endif
</ul>
