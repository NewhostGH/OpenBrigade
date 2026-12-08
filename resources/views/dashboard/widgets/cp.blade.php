@if ($cp['count'] > 0)
<x-ob-card :title="__('dashboard.cp.title')" icon="umbrella-beach">
    <x-slot:actions>
        {{-- TODO: Migrate code --}}
        <a class="ob-widget-card-link" href="{{ url('/legacy/indispo_choice.php?tab=2&page=1') }}">
            <i class="fas fa-external-link-alt"></i>
        </a>
    </x-slot:actions>
    @foreach ($cp['items'] as $item)
        <a class="ob-dash-alert-item-row"
           {{-- TODO: Migrate code --}}
           href="{{ url('/legacy/indispo_choice.php?tab=2&validation=ATT&person=ALL') }}">
            <div class="ob-dash-alert-item-info">
                <div class="ob-dash-alert-item-label">
                    {{ ucfirst(strtolower($item->P_PRENOM)) }} {{ strtoupper($item->P_NOM) }}
                </div>
                <div class="ob-dash-alert-item-sub">
                    {{ $item->TI_LIBELLE }} {{ __('dashboard.cp.date_range', ['debut' => $item->I_DEBUT, 'fin' => $item->I_FIN]) }}
                </div>
            </div>
            <span class="ob-dash-day-label ob-dash-day-label-orange">{{ __('dashboard.cp.to_valdiate') }}</span>
        </a>
    @endforeach
</x-ob-card>
@endif
