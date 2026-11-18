{{-- Statistiques ▸ Bilan financier tab bar. $active: ledger|billing|expenses --}}
@php
    $u = auth()->user();
    $features = app(\App\Services\FeatureService::class);
    $expenseReports = $features->isEnabled('notes') && collect([59, 73, 74, 75])->contains(fn ($fid) => $u->hasPermission($fid));
@endphp
<ul class="nav nav-tabs mx-3 mt-3 noprint">
    @if ($u->hasPermission(53))
        <li class="nav-item">
            <a class="nav-link {{ $active === 'ledger' ? 'active' : '' }}" href="{{ route('statistics.financial-report', ['tab' => 'ledger']) }}"><i class="fas fa-euro-sign me-1" aria-hidden="true"></i>{{ __('statistics.tab_ledger') }}</a>
        </li>
    @endif
    @if ($features->isEnabled('client') && $u->hasPermission(29))
        <li class="nav-item">
            <a class="nav-link {{ $active === 'billing' ? 'active' : '' }}" href="{{ route('statistics.financial-report', ['tab' => 'billing']) }}"><i class="fas fa-file-invoice-dollar me-1" aria-hidden="true"></i>{{ __('statistics.tab_billing') }}</a>
        </li>
    @endif
    @if ($expenseReports)
        <li class="nav-item">
            <a class="nav-link {{ $active === 'expenses' ? 'active' : '' }}" href="{{ route('statistics.financial-report', ['tab' => 'expenses']) }}"><i class="fas fa-file-invoice me-1" aria-hidden="true"></i>{{ __('statistics.tab_expenses') }}</a>
        </li>
    @endif
</ul>
