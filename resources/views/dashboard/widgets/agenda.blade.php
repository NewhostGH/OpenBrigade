<x-ob-card :title="__('dashboard.agenda.title')" icon="calendar-day">
    <x-slot:actions>
        <a class="ob-widget-card-link" href="{{ route('planning.index') }}"
           title="{{ __('dashboard.agenda.open_calendar') }}" aria-label="{{ __('dashboard.agenda.open_calendar') }}">
            <i class="fas fa-external-link-alt" aria-hidden="true"></i>
        </a>
    </x-slot:actions>
    <div data-ob-calendar data-compact
         data-events-url="{{ route('planning.events') }}"
         data-initial-view="listMonth"
         data-height="360"
         data-empty-text="{{ __('dashboard.agenda.empty') }}"></div>
</x-ob-card>

@once
    @push('scripts')
        @vite('resources/js/ob-calendar.js')
    @endpush
@endonce
