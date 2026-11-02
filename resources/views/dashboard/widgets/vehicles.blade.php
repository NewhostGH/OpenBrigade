@if (!empty($vehicles['items']))
    <x-ob-card :title="__('dashboard.vehicles.title')" icon="truck">
        <x-slot:actions>
            <a class="ob-widget-card-link" href="{{ route('vehicle.index') }}" aria-label="{{ __('dashboard.open_page') }}">
                <i class="fas fa-external-link-alt" aria-hidden="true"></i>
            </a>
        </x-slot:actions>
        @foreach ($vehicles['items'] as $item)
            <a class="ob-dash-alert-item-row" href="{{ url($item['url']) }}">
                <div class="ob-dash-alert-item-info">
                    <div class="ob-dash-alert-item-label">{{ $item['label'] }}</div>
                    @if ($item['sub'])
                        <div class="ob-dash-alert-item-sub">{{ $item['sub'] }}</div>
                    @endif
                </div>
                <span class="ob-dash-alert-badge ob-dash-badge-{{ $item['level'] }}">{{ $item['count'] }}</span>
                <i class="fas fa-chevron-right" style="font-size:10px;color:var(--text-muted-soft)"></i>
            </a>
        @endforeach
    </x-ob-card>
@endif