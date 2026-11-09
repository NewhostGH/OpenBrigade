@extends('layout.app')

@section('title', 'Statistiques | ' . config('app.name'))

@section('content')

    <x-ob-breadcrumb :items="[
            ['label' => __('statistics.title')],
            ['label' => __('statistics.btn_dashboard'), 'url' => route('statistics.dashboard')],
        ]" />

    <article class="ob-napkin" aria-labelledby="ob-napkin-title">
        <header class="ob-napkin-head">
            <h1 id="ob-napkin-title"><span data-sketch-underline>{{ __('statistics.title') }} {{ $year }}</span></h1>
            <form method="GET" action="{{ route('statistics.dashboard') }}" class="ob-napkin-year">
                <label for="ob-napkin-year-select">{{ __('statistics.year_label') }}</label>
                <select id="ob-napkin-year-select" name="year" onchange="this.form.submit()">
                    @foreach($years as $y)
                        <option value="{{ $y }}" @selected($y === $year)>{{ $y }}</option>
                    @endforeach
                </select>
            </form>
            <a href="{{ route('statistics.annual-report') }}?year={{ $year }}" class="ob-napkin-link">{{ __('statistics.btn_annual_report') }}</a>
        </header>

        {{-- Rough estimates: figures are written rounded, exact ones are in the reports. --}}
        <ul class="ob-napkin-kpis">
            <li class="ob-napkin-kpi" data-sketch="circle">
                <span class="ob-napkin-num" data-sketch-number="{{ $totalEvents }}">{{ $totalEvents }}</span>
                <small>{{ __('statistics.kpi_events_label') }}</small>
            </li>
            <li class="ob-napkin-kpi" data-sketch="circle">
                <span class="ob-napkin-num" data-sketch-number="{{ $totalParticipants }}">{{ $totalParticipants }}</span>
                <small>{{ __('statistics.kpi_participants_label') }}</small>
            </li>
            <li class="ob-napkin-kpi" data-sketch="circle">
                <span class="ob-napkin-num" data-sketch-number="{{ (int) $totalHours }}">{{ number_format($totalHours, 0, ',', ' ') }}</span>
                <small>{{ __('statistics.kpi_hours_label') }}</small>
            </li>
            <li class="ob-napkin-kpi" data-sketch="circle">
                <span class="ob-napkin-num" data-sketch-number="{{ $totalMembers }}">{{ $totalMembers }}</span>
                <small>{{ __('statistics.kpi_members_label') }}</small>
            </li>
        </ul>

        <div class="ob-napkin-grid">
            <figure class="ob-napkin-fig">
                <figcaption><span data-sketch-underline>{{ __('statistics.chart_events_month') }}</span></figcaption>
                <div id="chart-events-month" data-values="{{ json_encode(array_values($eventsData)) }}"></div>
            </figure>

            <figure class="ob-napkin-fig">
                <figcaption><span data-sketch-underline>{{ __('statistics.chart_participants_month') }}</span></figcaption>
                <div id="chart-participants-month" data-values="{{ json_encode(array_values($participantData)) }}"></div>
            </figure>

            <figure class="ob-napkin-fig">
                <figcaption><span data-sketch-underline>{{ __('statistics.chart_events_type') }}</span></figcaption>
                <div id="chart-events-type" data-values="{{ json_encode($eventsByType) }}"></div>
            </figure>

            <figure class="ob-napkin-fig">
                <figcaption><span data-sketch-underline>{{ __('statistics.chart_new_members') }}</span></figcaption>
                @if(empty($newMembersByYear))
                    <p class="ob-napkin-note">{{ __('statistics.no_data') }}</p>
                @else
                    <div id="chart-new-members" data-values="{{ json_encode($newMembersByYear) }}"></div>
                @endif
            </figure>

            <figure class="ob-napkin-fig" style="grid-column: 1 / -1">
                <figcaption><span data-sketch-underline>{{ __('statistics.top_participants_title', ['year' => $year]) }}</span></figcaption>
                @if($topParticipants->isEmpty())
                    <p class="ob-napkin-note">{{ __('statistics.no_data') }}</p>
                @else
                    <ol class="ob-napkin-top">
                        @foreach($topParticipants as $p)
                            <li>
                                <a href="{{ route('personnel.show', $p->P_ID) }}">{{ $p->P_PRENOM }} {{ strtoupper($p->P_NOM) }}</a>
                                <span data-tally="{{ $p->nb_events }}">{{ $p->nb_events }}</span>
                            </li>
                        @endforeach
                    </ol>
                @endif
            </figure>
        </div>
    </article>

@endsection

@push('scripts')
    @vite(['resources/js/ob-statistics-index.js'])
@endpush