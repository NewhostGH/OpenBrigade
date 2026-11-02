@if (!empty($consumables['items']))
<x-ob-card :title="__('dashboard.consumables.title')" icon="boxes">
    <x-slot:actions>
        <a class="ob-widget-card-link" href="{{ route('consumable.index') }}" aria-label="{{ __('dashboard.open_page') }}">
            <i class="fas fa-external-link-alt" aria-hidden="true"></i>
        </a>
    </x-slot:actions>
    @foreach ($consumables['items'] as $item)
        <div class="ob-dash-alert-item-row">
            <div class="ob-dash-alert-item-info">
                <div class="ob-dash-alert-item-label">{{ $item['label'] }}</div>
                @if ($item['sub'])
                    <div class="ob-dash-alert-item-sub">{{ $item['sub'] }}</div>
                @endif
            </div>
            <span class="ob-dash-alert-badge ob-dash-badge-{{ $item['level'] }}">{{ $item['count'] }}</span>
        </div>
    @endforeach
</x-ob-card>
@endif
