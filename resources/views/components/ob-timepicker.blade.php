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
--}}
@props(['from' => null, 'to' => null, 'action', 'years' => null, 'year' => null])

@php
    $today = \Illuminate\Support\Carbon::today();
    $presets = [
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
    $query = request()->except(['from', 'to', 'year', 'page']);
    $active = collect($presets)->search(fn ($r) => $r[0]->toDateString() === $from && $r[1]->toDateString() === $to);
@endphp

<details {{ $attributes->class(['ob-timepicker']) }} data-ob-timepicker>
    <summary class="ob-timepicker-btn" title="{{ __('components.timepicker_label') }}">
        <i class="far fa-clock" aria-hidden="true"></i>
        <span class="ob-timepicker-range">{{ $yearMode ? $year : $start->translatedFormat('j M Y').' → '.$end->translatedFormat('j M Y') }}</span>
        <i class="fas fa-caret-down" aria-hidden="true"></i>
    </summary>

    <div @class(['ob-timepicker-panel', 'is-years' => $yearMode])>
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

        <div class="ob-timepicker-quick">
            <h2 class="ob-timepicker-h">{{ __('components.timepicker_quick') }}</h2>
            <ul>
                @if ($yearMode)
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
