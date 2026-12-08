{{--
    OpenBrigade
    Copyright (C) 2026 Maximilian NEU

    This program is free software; you can redistribute it and/or modify
    it under the terms of the GNU General Public License as published by
    the Free Software Foundation; either version 2 of the License, or
    (at your option) any later version.

    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
    GNU General Public License for more details.

    You should have received a copy of the GNU General Public License
    along with this program; if not, see <https://www.gnu.org/licenses/>.
--}}
    @php
        // The home widget shows more as the dashboard « number of items » grows; the page shows it all.
        $level = $level ?? 20;
        $need = fn (int $n) => ! $compact || $level >= $n;
        $h = $health;
        $day = fn ($i) => __('statistics.napkin_weekdays')[$i];
        $busyDay = array_sum($h['weekdays']) > 0 ? array_search(max($h['weekdays']), $h['weekdays']) : null;
        $busyMonth = array_sum($eventsData) > 0 ? array_search(max($eventsData), $eventsData) : null;
        $fleet = $h['vehicles']['ready'] + $h['vehicles']['limited'] + $h['vehicles']['down'];
        $skillsDue = $h['skills']['soon'] + $h['skills']['expired'];
        $watch = array_filter([
            'absences' => $h['pending']['absences'],
            'expenses' => $h['pending']['expenses'],
            'replacements' => $h['pending']['replacements'],
            'skills' => $skillsDue,
            'due' => $h['vehicles']['due'],
            'low' => $h['stock']['low'],
            'expiring' => $h['stock']['expiring'],
        ]);
        $hoursEach = $totalParticipants > 0 && $h['participation'] > 0 ? $totalHours / max(1, round($h['members'] * $h['participation'] / 100)) : null;
        $short = fn ($p) => $p->P_PRENOM.' '.mb_substr($p->P_NOM, 0, 1).'.';
    @endphp

    <article @class(['ob-napkin', 'ob-napkin--widget' => $compact]) aria-labelledby="ob-napkin-title{{ $compact ? '-widget' : '' }}">
        @unless ($compact)
        <header class="ob-napkin-head">
            <h1 id="ob-napkin-title{{ $compact ? '-widget' : '' }}"><span data-sketch-underline>{{ __('statistics.title') }} {{ $year }}</span></h1>
        </header>
        @endunless

        {{-- Rough estimates: figures are written rounded, exact ones are in the reports. --}}
        <ul class="ob-napkin-kpis">
            <li class="ob-napkin-kpi">
                <span class="ob-napkin-num" data-sketch="circle" data-sketch-number="{{ $totalEvents }}">{{ $totalEvents }}</span>
                <small>{{ __('statistics.kpi_events_label') }}</small>
            </li>
            <li class="ob-napkin-kpi">
                <span class="ob-napkin-num" data-sketch="circle" data-sketch-number="{{ $totalParticipants }}">{{ $totalParticipants }}</span>
                <small>{{ __('statistics.kpi_participants_label') }}</small>
            </li>
            <li class="ob-napkin-kpi">
                <span class="ob-napkin-num" data-sketch="circle" data-sketch-number="{{ (int) $totalHours }}">{{ number_format($totalHours, 0, ',', ' ') }}</span>
                <small>{{ __('statistics.kpi_hours_label') }}</small>
            </li>
            <li class="ob-napkin-kpi">
                <span class="ob-napkin-num" data-sketch="circle" data-sketch-number="{{ $totalMembers }}">{{ $totalMembers }}</span>
                <small>{{ __('statistics.kpi_members_label') }}</small>
            </li>
        </ul>

        @if ($need(10))
        <h2 class="ob-napkin-h"><span data-sketch-underline>{{ __('statistics.napkin_health') }}</span></h2>
        <ul class="ob-napkin-kpis ob-napkin-kpis--small">
            @if($h['members'] > 0)
                <li class="ob-napkin-kpi">
                    <span class="ob-napkin-num" data-sketch="circle" data-sketch-number="{{ $h['participation'] }}" data-sketch-kind="percent">{{ $h['participation'] }} %</span>
                    <small>{{ __('statistics.napkin_participation') }}</small>
                </li>
            @endif
            @if($h['fillRate'] !== null)
                <li class="ob-napkin-kpi">
                    <span class="ob-napkin-num" data-sketch="circle" data-sketch-number="{{ $h['fillRate'] }}" data-sketch-kind="percent">{{ $h['fillRate'] }} %</span>
                    <small>{{ __('statistics.napkin_fill') }}</small>
                </li>
            @endif
            @if($hoursEach !== null)
                <li class="ob-napkin-kpi">
                    <span class="ob-napkin-num" data-sketch="circle" data-sketch-number="{{ round($hoursEach) }}">{{ round($hoursEach) }}</span>
                    <small>{{ __('statistics.napkin_hours_each') }}</small>
                </li>
            @endif
            @if($h['avgSeniority'] !== null)
                <li class="ob-napkin-kpi">
                    <span class="ob-napkin-num" data-sketch="circle" data-sketch-number="{{ round($h['avgSeniority']) }}" data-sketch-kind="years">{{ round($h['avgSeniority']) }} {{ __('statistics.napkin_years') }}</span>
                    <small>{{ __('statistics.napkin_seniority') }}</small>
                </li>
            @endif
            @if($fleet > 0)
                <li class="ob-napkin-kpi">
                    <span class="ob-napkin-num" data-sketch="circle">{{ $h['vehicles']['ready'] }}/{{ $fleet }}</span>
                    <small>{{ __('statistics.napkin_vehicles_ready') }}</small>
                </li>
            @endif
            @if($h['duesPaid'] !== null)
                <li class="ob-napkin-kpi">
                    <span class="ob-napkin-num" data-sketch="circle" data-sketch-number="{{ $h['duesPaid'] }}" data-sketch-kind="percent">{{ $h['duesPaid'] }} %</span>
                    <small>{{ __('statistics.napkin_dues') }}</small>
                </li>
            @endif
        </ul>
        @endif

        <div class="ob-napkin-grid">
            @if ($need(20))
            <figure class="ob-napkin-fig">
                <figcaption><span data-sketch-underline>{{ __('statistics.chart_events_month') }}</span></figcaption>
                <div id="chart-events-month" data-values="{{ json_encode(array_values($eventsData)) }}"></div>
            </figure>
            @endif

                @if ($need(80))
            <figure class="ob-napkin-fig">
                <figcaption><span data-sketch-underline>{{ __('statistics.chart_participants_month') }}</span></figcaption>
                <div id="chart-participants-month" data-values="{{ json_encode(array_values($participantData)) }}"></div>
            </figure>
            @endif

            @if ($need(40))
            <figure class="ob-napkin-fig">
                <figcaption><span data-sketch-underline>{{ __('statistics.chart_events_type') }}</span></figcaption>
                <div id="chart-events-type" data-values="{{ json_encode($eventsByType) }}"></div>
            </figure>
            @endif


            @if ($need(40))
            <figure class="ob-napkin-fig">
                <figcaption><span data-sketch-underline>{{ __('statistics.napkin_chart_weekdays') }}</span></figcaption>
                <div id="chart-weekdays" data-values="{{ json_encode($h['weekdays']) }}" data-labels="{{ json_encode(__('statistics.napkin_weekdays_short')) }}"></div>
            </figure>
            @endif

                @if ($need(80))
            <figure class="ob-napkin-fig">
                <figcaption><span data-sketch-underline>{{ __('statistics.napkin_chart_ages') }}</span></figcaption>
                <div id="chart-ages" data-values="{{ json_encode($h['ages']) }}"></div>
            </figure>
            @endif

            @if ($need(80))
            <figure class="ob-napkin-fig">
                <figcaption><span data-sketch-underline>{{ __('statistics.chart_new_members') }}</span></figcaption>
                @if(empty($newMembersByYear))
                    <p class="ob-napkin-note">{{ __('statistics.no_data') }}</p>
                @else
                    <div id="chart-new-members" data-values="{{ json_encode($newMembersByYear) }}"></div>
                @endif
            </figure>
            @endif

            @if(array_sum($h['skills']) > 0)
                @if ($need(80))
            <figure class="ob-napkin-fig">
                    <figcaption><span data-sketch-underline>{{ __('statistics.napkin_chart_skills') }}</span></figcaption>
                    <div id="chart-skills" data-colors="--ob-ok-ink,--ob-accent,--ob-red-ink"
                        data-values="{{ json_encode([__('statistics.napkin_skill_valid') => $h['skills']['valid'], __('statistics.napkin_skill_soon') => $h['skills']['soon'], __('statistics.napkin_skill_expired') => $h['skills']['expired']]) }}"></div>
                </figure>
            @endif
            @endif

            @if($fleet > 0)
                @if ($need(80))
            <figure class="ob-napkin-fig">
                    <figcaption><span data-sketch-underline>{{ __('statistics.napkin_chart_vehicles') }}</span></figcaption>
                    <div id="chart-vehicles" data-colors="--ob-ok-ink,--ob-accent,--ob-red-ink"
                        data-values="{{ json_encode([__('statistics.napkin_vehicle_ready') => $h['vehicles']['ready'], __('statistics.napkin_vehicle_limited') => $h['vehicles']['limited'], __('statistics.napkin_vehicle_down') => $h['vehicles']['down']]) }}"></div>
                </figure>
            @endif
            @endif

            @if ($need(80))
            <figure class="ob-napkin-fig ob-napkin-wide">
                <figcaption><span data-sketch-underline>{{ __('statistics.napkin_chart_top', ['year' => $year]) }}</span></figcaption>
                @if($topParticipants->isEmpty())
                    <p class="ob-napkin-note">{{ __('statistics.no_data') }}</p>
                @else
                    <div id="chart-top" data-values="{{ json_encode($topParticipants->pluck('nb_events')->all()) }}"
                        data-labels="{{ json_encode($topParticipants->map($short)->all()) }}"></div>
                @endif
            </figure>
            @endif


            @if ($need(20))
            <figure class="ob-napkin-fig">
                <figcaption><span data-sketch-underline>{{ __('statistics.napkin_watch') }}</span></figcaption>
                @if($watch === [])
                    <p class="ob-napkin-note">{{ __('statistics.napkin_watch_none') }}</p>
                @else
                    <ul class="ob-napkin-list">
                        @foreach($watch as $key => $count)
                            <li><span class="ob-napkin-count" data-sketch="circle">{{ $count }}</span> {{ __('statistics.napkin_watch_'.$key) }}</li>
                        @endforeach
                    </ul>
                @endif
            </figure>
            @endif

                @if ($need(40))
            <figure class="ob-napkin-fig">
                <figcaption><span data-sketch-underline>{{ __('statistics.napkin_facts') }}</span></figcaption>
                <ul class="ob-napkin-list ob-napkin-list--facts">
                    @if($h['facts']['doyen'])
                        <li>{{ __('statistics.napkin_fact_doyen', ['name' => $h['facts']['doyen']['name'], 'years' => $h['facts']['doyen']['years']]) }}</li>
                    @endif
                    @if($busyDay !== null)
                        <li>{{ __('statistics.napkin_fact_weekday', ['day' => $day($busyDay)]) }}</li>
                    @endif
                    @if($busyMonth !== null)
                        <li>{{ __('statistics.napkin_fact_month', ['month' => __('statistics.napkin_months')[$busyMonth]]) }}</li>
                    @endif
                    @if($h['facts']['birthdays'] > 0)
                        <li>{{ __('statistics.napkin_fact_birthdays', ['count' => $h['facts']['birthdays']]) }}</li>
                    @endif
                    @if($h['cancelled'] > 0)
                        <li>{{ __('statistics.napkin_fact_cancelled', ['count' => $h['cancelled']]) }}</li>
                    @endif
                </ul>
            </figure>
            @endif
        </div>
    </article>

