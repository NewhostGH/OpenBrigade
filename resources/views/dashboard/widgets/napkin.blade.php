@if ($napkin)
    <x-ob-card :title="__('dashboard.napkin.title')" icon="pen-fancy" body-class="ob-widget-card-body p-0">
        <x-slot:actions>
            <a class="ob-widget-card-link" href="{{ route('statistics.dashboard') }}" aria-label="{{ __('dashboard.open_page') }}">
                <i class="fas fa-external-link-alt" aria-hidden="true"></i>
            </a>
        </x-slot:actions>
        @include('statistics._napkin', $napkin + ['compact' => true, 'years' => [], 'level' => $numberEvents])
    </x-ob-card>
    @push('scripts')
        @vite(['resources/js/ob-statistics-index.js'])
    @endpush
@endif
