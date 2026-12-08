{{--
    ob-self-month: one person's month as a sheet calendar (days in a 7-column grid, one list row per
    day on a narrow page). Used by the own view of Disponibilités and Repos.

    $days      array   [['key' => Y-m-d, 'day' => int, 'weekday' => 'Lun', 'isWeekend', 'isToday', …], …]
    $first     Carbon  First day of the month
    $cellView  string  Blade view drawn in each day; it receives $day
    $id        string  Optional id of the grid
    $data      array   Extra variables for the cell view
    The month title is printed above the grid; wrap the include in an .ob-wallcal for the spiral sheet.
--}}
@php
    $lead = $first->dayOfWeekIso - 1;
    $heads = ['Lun', 'Mar', 'Mer', 'Jeu', 'Ven', 'Sam', 'Dim'];
@endphp
<div class="ob-selfmonth-title">{{ $first->translatedFormat('F Y') }}</div>
<div class="ob-selfmonth" @isset($id) id="{{ $id }}" @endisset @isset($attrs) {!! $attrs !!} @endisset>
    @foreach ($heads as $h)
        <div class="ob-selfmonth-head" aria-hidden="true">{{ $h }}</div>
    @endforeach
    @for ($i = 0; $i < $lead; $i++)
        <div class="ob-selfmonth-blank" aria-hidden="true"></div>
    @endfor
    @foreach ($days as $day)
        <div @class(['ob-selfmonth-day', 'ob-weekend' => $day['isWeekend'], 'ob-today' => $day['isToday']])>
            <div class="ob-selfmonth-num"><span class="ob-selfmonth-wd">{{ $day['weekday'] }}</span> {{ $day['day'] }}</div>
            <div class="ob-selfmonth-cell">
                @include($cellView, ['day' => $day] + ($data ?? []))
            </div>
        </div>
    @endforeach
</div>
