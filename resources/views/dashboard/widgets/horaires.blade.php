@use('Illuminate\Support\Str')
@if (!empty($horaires['rows']))
<x-ob-card :title="__('dashboard.horaires.title')" icon="clock">
    @foreach ($horaires['rows'] as $row)
        <a class="ob-dash-horaire-row ob-dash-alert-item-row"
           href="{{ route('timesheet.index', ['person' => $row->P_ID, 'week' => (int) round(now()->startOfWeek()->diffInWeeks(now()->setISODate((int) $row->ANNEE, (int) $row->SEMAINE)->startOfWeek(), false))]) }}">
            <div class="ob-dash-alert-item-info">
                <div class="ob-dash-alert-item-label">
                    {{ mb_strtoupper($row->P_NOM) }} {{ Str::ucfirst(mb_strtolower($row->P_PRENOM)) }}
                </div>
                <div class="ob-dash-alert-item-sub">{{ __('dashboard.horaires.week_label', ['week' => $row->SEMAINE, 'year' => $row->ANNEE]) }}</div>
            </div>
            <span class="ob-dash-day-label ob-dash-day-label-orange">{{ __('dashboard.horaires.to_validate') }}</span>
        </a>
    @endforeach
</x-ob-card>
@endif
