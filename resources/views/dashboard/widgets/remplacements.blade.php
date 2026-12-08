@if ($remplacements['count'] > 0)
<x-ob-card :title="__('dashboard.remplacements.title')" icon="exchange-alt">
    <x-slot:actions>
        <a class="ob-widget-card-link" href="{{ route('replacement.index') }}" aria-label="{{ __('dashboard.open_page') }}">
            <i class="fas fa-external-link-alt" aria-hidden="true"></i>
        </a>
    </x-slot:actions>
    <div class="ob-dash-alert-item-row">
        <div class="ob-dash-alert-item-info">
            <div class="ob-dash-alert-item-label">{{ __('dashboard.remplacements.guard_label') }}</div>
            <div class="ob-dash-alert-item-sub">{{ $remplacements['type'] }}</div>
        </div>
        <span class="ob-dash-alert-badge ob-dash-badge-warning">{{ $remplacements['count'] }}</span>
    </div>
</x-ob-card>
@endif
