@if (!empty($unpaidActivities['rows']))
<x-ob-card icon="file-invoice-dollar">
    <x-slot:title>
            <a href="{{ route('statistics.financial-report', ['tab' => 'billing', 'report' => 'non_payees']) }}"
               style="color:inherit;text-decoration:none;">{{ __('dashboard.unpaid.title') }}</a></x-slot:title>
    <x-slot:actions>
        <a class="ob-widget-card-link"
           href="{{ route('statistics.financial-report', ['tab' => 'billing', 'report' => 'non_payees']) }}" aria-label="{{ __('dashboard.open_page') }}">
            <i class="fas fa-external-link-alt" aria-hidden="true"></i>
        </a>
    </x-slot:actions>
    @foreach ($unpaidActivities['rows'] as $row)
        @php
            $montant = $row->facture_montant ?: ($row->devis_montant ?: 0); // i18n-ignore
            if ($row->relance_date) { // i18n-ignore
                $badge = '<span class="ob-dash-alert-badge ob-dash-badge-info">' . e(__('dashboard.unpaid.badge_relance')) . '</span>'; // i18n-ignore
            } elseif ($row->facture_date) { // i18n-ignore
                $badge = '<span class="ob-dash-alert-badge ob-dash-badge-warning">' . e(__('dashboard.unpaid.badge_facture')) . '</span>'; // i18n-ignore
            } else { // i18n-ignore
                $badge = '<span class="ob-dash-alert-badge ob-dash-badge-danger">' . e(__('dashboard.unpaid.badge_to_bill')) . '</span>'; // i18n-ignore
            }
        @endphp
        <div class="ob-dash-alert-item-row">
            <div class="ob-dash-alert-item-info">
                <div class="ob-dash-alert-item-label">
                    <a href="{{ route('event.show', [$row->E_CODE, 'tab' => 'billing']) }}"
                       style="color:inherit">{{ $row->E_LIBELLE }}</a>
                </div>
                <div class="ob-dash-alert-item-sub">{{ $row->FORMDATE }} · {{ \App\Support\Money::format($montant) }}</div>
            </div>
            {!! $badge !!}
        </div>
    @endforeach
</x-ob-card>
@endif
