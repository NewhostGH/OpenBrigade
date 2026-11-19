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
{{--
    ob-timepicker: time range filter in the Grafana manner. A button shows the range; its panel
    offers quick ranges on the right and absolute from / to dates on the left.

    Props
    ─────
    from    string  Start date (Y-m-d).
    to      string  End date (Y-m-d).
    action  string  URL the filter submits to (GET); other query parameters are kept.
    years   array   Year mode, for pages computed per year: the quick list is these years and
    year    int     the chosen one (`?year=`); no from / to dates.
    periods array   Year mode with periods (Cotisations): [code => label] listed as « Périodes courantes »,
    period  string  next to the years; the chosen code, sent as `?periode=`.
    near    bool    Ranges around today first (today, tomorrow, this week, next 7 days), for screens
                    of current activity such as the activities map.
--}}
@props(['from' => null, 'to' => null, 'action', 'years' => null, 'year' => null, 'periods' => null, 'period' => null, 'near' => false])

@php
    $today = \Illuminate\Support\Carbon::today();
    $presets = ($near ? [
        'today' => [$today->copy(), $today->copy()],
        'tomorrow' => [$today->copy()->addDay(), $today->copy()->addDay()],
        'this_week' => [$today->copy()->startOfWeek(), $today->copy()->endOfWeek()],
        'next_7' => [$today->copy(), $today->copy()->addDays(6)],
    ] : []) + [
        'this_month' => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()],
        'last_month' => [$today->copy()->subMonthNoOverflow()->startOfMonth(), $today->copy()->subMonthNoOverflow()->endOfMonth()],
        'this_quarter' => [$today->copy()->startOfQuarter(), $today->copy()->endOfQuarter()],
        'last_30' => [$today->copy()->subDays(29), $today],
        'last_12m' => [$today->copy()->subYear()->addDay(), $today],
        'this_year' => [$today->copy()->startOfYear(), $today->copy()->endOfYear()],
        'last_year' => [$today->copy()->subYear()->startOfYear(), $today->copy()->subYear()->endOfYear()],
    ];
    $yearMode = $years !== null;
    $start = $from ? \Illuminate\Support\Carbon::parse($from) : null;
    $end = $to ? \Illuminate\Support\Carbon::parse($to) : null;
    $query = request()->except(['from', 'to', 'year', 'page'] + ($periods !== null ? [4 => 'periode'] : []));
    $queryYear = request()->except(['from', 'to', 'year', 'page']);
    $queryPeriod = request()->except(['from', 'to', 'periode', 'page']);
    $active = collect($presets)->search(fn ($r) => $r[0]->toDateString() === $from && $r[1]->toDateString() === $to);
@endphp

<details {{ $attributes->class(['ob-timepicker']) }} data-ob-timepicker>
    <summary class="ob-timepicker-btn" title="{{ __('components.timepicker_label') }}">
        <i class="far fa-clock" aria-hidden="true"></i>
        <span class="ob-timepicker-range">{{ $yearMode ? $year.($periods !== null ? ' · '.($periods[$period] ?? $period) : '')
            : ($active !== false ? __('components.timepicker_'.$active)
            : ($from === $to ? $start->translatedFormat('j M Y') : $start->translatedFormat('j M Y').' → '.$end->translatedFormat('j M Y'))) }}</span>
        <i class="fas fa-caret-down" aria-hidden="true"></i>
    </summary>

    <div @class(['ob-timepicker-panel', 'is-years' => $yearMode, 'has-periods' => $periods !== null])>
        @unless ($yearMode)
        <form method="GET" action="{{ $action }}" class="ob-timepicker-abs">
            <h2 class="ob-timepicker-h">{{ __('components.timepicker_absolute') }}</h2>
            @foreach ($query as $k => $v)
                @if (is_scalar($v))
                    <input type="hidden" name="{{ $k }}" value="{{ $v }}">
                @endif
            @endforeach
            <label for="ob-tp-from">{{ __('components.timepicker_from') }}</label>
            <input type="date" id="ob-tp-from" name="from" value="{{ $from }}" class="form-control form-control-sm">
            <label for="ob-tp-to">{{ __('components.timepicker_to') }}</label>
            <input type="date" id="ob-tp-to" name="to" value="{{ $to }}" class="form-control form-control-sm">
            <button type="submit" class="btn btn-sm btn-primary mt-2">{{ __('components.timepicker_apply') }}</button>
        </form>

        @endunless

        @if ($periods !== null)
            <div class="ob-timepicker-quick ob-timepicker-years">
                <h2 class="ob-timepicker-h">{{ __('components.timepicker_year') }}</h2>
                <ul>
                    @foreach ($years as $y)
                        <li><a href="{{ $action }}?{{ http_build_query(array_merge($queryYear, ['year' => $y])) }}" @class(['is-active' => (int) $y === (int) $year]) @if ((int) $y === (int) $year) aria-current="true" @endif>{{ $y }}</a></li>
                    @endforeach
                </ul>
            </div>
        @endif

        <div class="ob-timepicker-quick">
            <h2 class="ob-timepicker-h">{{ __('components.timepicker_quick') }}</h2>
            <ul>
                @if ($periods !== null)
                    @foreach ($periods as $code => $label)
                        <li><a href="{{ $action }}?{{ http_build_query(array_merge($queryPeriod, ['periode' => $code])) }}" @class(['is-active' => (string) $code === (string) $period]) @if ((string) $code === (string) $period) aria-current="true" @endif>{{ $label }}</a></li>
                    @endforeach
                @elseif ($yearMode)
                    @foreach ($years as $y)
                        <li><a href="{{ $action }}?{{ http_build_query(array_merge($query, ['year' => $y])) }}" @class(['is-active' => (int) $y === (int) $year]) @if ((int) $y === (int) $year) aria-current="true" @endif>{{ $y }}</a></li>
                    @endforeach
                @else
                @foreach ($presets as $key => [$a, $b])
                    <li>
                        <a href="{{ $action }}?{{ http_build_query(array_merge($query, ['from' => $a->toDateString(), 'to' => $b->toDateString()])) }}"
                           @class(['is-active' => $active === $key]) @if ($active === $key) aria-current="true" @endif>{{ __('components.timepicker_'.$key) }}</a>
                    </li>
                @endforeach
                @endif
            </ul>
        </div>
    </div>
</details>
