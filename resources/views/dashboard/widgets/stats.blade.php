@php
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
        [
            'href' => route('event.index'),
            'icon' => 'calendar-alt',
            'title' => __('dashboard.stats.activities_title'),
            'sub' => $stats['sectionName'],
            'value' => $stats['actMonth'],
            'ring' => $stats['actQuarter'] > 0 ? round($stats['actMonth'] / $stats['actQuarter'] * 100) : 0,
            'tone' => 'ok',
            'legend' => [[__('dashboard.stats.this_month'), $stats['actMonth']], [__('dashboard.stats.quarter'), $stats['actQuarter']]],
        ],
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
            'href' => null,
            'icon' => 'bell',
            'title' => __('dashboard.stats.tasks_title'),
            'sub' => __('dashboard.stats.my_alarms'),
            'value' => $stats['alerts'],
            'ring' => $stats['alerts'] > 0 ? 100 : 0,
            'tone' => $stats['alerts'] > 0 ? 'red' : 'ok',
            'legend' => [[$stats['alerts'] > 0 ? __('dashboard.stats.to_handle') : __('dashboard.stats.all_clear'), null]],
        ],
    ];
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
