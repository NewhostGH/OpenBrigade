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
    $fmt = fn (float $h): string => rtrim(rtrim(number_format($h, 1, ',', ' '), '0'), ',');
    $pastParti = max(0, $stats['partiDone'] - $stats['partiIncoming']);
    $tiles = [
        [
            'href' => route('personnel.show', $stats['pid']),
            'icon' => 'user-check',
            'title' => __('dashboard.stats.participations_title'),
            'sub' => (string) $stats['year'],
            'value' => $stats['partiDone'],
            'ring' => $stats['partiDone'] > 0 ? round($pastParti / $stats['partiDone'] * 100) : 0,
            'tone' => 'ink',
            'legend' => [[__('dashboard.stats.done'), $pastParti], [__('dashboard.stats.upcoming'), $stats['partiIncoming']]],
        ],
        app(\App\Services\FeatureService::class)->isEnabled('activités') ? [
            'href' => route('event.index'),
            'icon' => 'calendar-alt',
            'title' => __('dashboard.stats.activities_title'),
            'sub' => $stats['sectionName'],
            'value' => $stats['actMonth'],
            'ring' => $stats['actQuarter'] > 0 ? round($stats['actMonth'] / $stats['actQuarter'] * 100) : 0,
            'tone' => 'ok',
            'legend' => [[__('dashboard.stats.this_month'), $stats['actMonth']], [__('dashboard.stats.quarter'), $stats['actQuarter']]],
        ] : null,
        [
            'href' => route('personnel.index'),
            'icon' => 'user-plus',
            'title' => __('dashboard.stats.new_members_title'),
            'sub' => $stats['sectionName'],
            'value' => $stats['newMonth'],
            'ring' => $stats['newQuarter'] > 0 ? round($stats['newMonth'] / $stats['newQuarter'] * 100) : 0,
            'tone' => 'ink',
            'legend' => [[__('dashboard.stats.this_month'), $stats['newMonth']], [__('dashboard.stats.quarter'), $stats['newQuarter']]],
        ],
        [
            'href' => route('personnel.show', $stats['pid']),
            'icon' => 'clock',
            'title' => __('dashboard.stats.hours_title'),
            'sub' => (string) $stats['year'],
            'value' => $fmt($stats['hoursYear']),
            'ring' => $stats['hoursYear'] > 0 ? round($stats['hoursMonth'] / $stats['hoursYear'] * 100) : 0,
            'tone' => 'ok',
            'legend' => [[__('dashboard.stats.this_month'), $fmt($stats['hoursMonth']).' h'], [__('dashboard.stats.this_year'), $fmt($stats['hoursYear']).' h']],
        ],
    ];
    $tiles = array_filter($tiles);
@endphp
<ul class="ob-dash-stats" aria-label="{{ __('dashboard.stats.label') }}">
    @foreach ($tiles as $t)
        <li class="ob-dash-stat is-{{ $t['tone'] }}">
            <svg class="ob-dash-stat-ring" viewBox="0 0 36 36" aria-hidden="true">
                <circle class="ob-dash-stat-ring-bg" cx="18" cy="18" r="15.9155" pathLength="100" />
                <circle class="ob-dash-stat-ring-fg" cx="18" cy="18" r="15.9155" pathLength="100" stroke-dasharray="{{ $t['ring'] }} {{ 100 - $t['ring'] }}" />
            </svg>
            <span class="ob-dash-stat-value">{{ $t['value'] }}</span>
            <div class="ob-dash-stat-text">
                @if ($t['href'])
                    <a class="ob-dash-stat-title" href="{{ $t['href'] }}">{{ $t['title'] }}</a>
                @else
                    <span class="ob-dash-stat-title">{{ $t['title'] }}</span>
                @endif
                <span class="ob-dash-stat-sub">{{ $t['sub'] }}</span>
                <span class="ob-dash-stat-legend">
                    @foreach ($t['legend'] as [$label, $n])
                        <span>{{ $label }}@if ($n !== null) <strong>{{ $n }}</strong>@endif</span>
                    @endforeach
                </span>
            </div>
        </li>
    @endforeach
</ul>
