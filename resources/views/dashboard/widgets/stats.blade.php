<ul class="ob-dash-stats" aria-label="{{ __('dashboard.stats.label') }}">
    <li>
        <a href="{{ route('personnel.show', $stats['pid']) }}">
            <span class="ob-dash-stats-value">{{ $stats['partiIncoming'] }}</span>
            {{ __('dashboard.stats.upcoming_participations') }}
        </a>
    </li>
    <li>
        <a href="{{ route('event.index') }}">
            <span class="ob-dash-stats-value">{{ $stats['actMonth'] }}</span>
            {{ __('dashboard.stats.section_this_month', ['section' => $stats['sectionName']]) }}
        </a>
    </li>
    <li>
        <span @class(['ob-dash-stats-value', 'is-alert' => $stats['alerts'] > 0])>{{ $stats['alerts'] }}</span>
        {{ __('dashboard.stats.my_alarms') }}
    </li>
</ul>
