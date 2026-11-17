{{--
    ob-wallmap: a printed paper map taped to the wall (cut edge, white margin,
    neatline, fold creases, legend in the bottom margin). Static
    points are push pins (activity, home, section), live points are little game
    figurines (shared position). Leaflet draws it (resources/js/ob-geolocation.js).

    Props
    ─────
    markers  array   [['kind' => activity|home|shared|section, 'lat', 'lng', 'title',
                       'lines' => [..], 'url' => ?, 'photo' => ?], …]
    label    string  Accessible name of the map.
    departments array|null  Choropleth instead of tiles: [['code', 'name', 'count', 'sections' => [..]], …], the darker the more sections
                       (ECharts, resources/js/ob-dept-map.js; shapes in public/data/fr-departements.json).
    Slot             Nothing.
    bar (slot)       Controls on the frame's top rail (selects, date, count).
--}}
@props(['markers' => [], 'label', 'departments' => null])

@php
    $kinds = array_values(array_unique(array_column($markers, 'kind')));
    $pins = ['activity' => 'fa-calendar-alt', 'home' => 'fa-home', 'section' => 'fa-flag', 'shared' => 'fa-chess-pawn'];
@endphp

<x-ob-map-sources />
<section {{ $attributes->class(['ob-wallmap']) }} aria-label="{{ $label }}">
    @isset($bar)<div class="ob-wallmap-bar noprint">{{ $bar }}</div>@endisset
    <div class="ob-wallmap-paper">
        <div class="ob-wallmap-sheet">
        @if ($departments !== null)
            <div id="deptMap" class="ob-geo-map ob-dept-map" role="img" aria-label="{{ $label }}"
                 data-departments="{{ json_encode($departments) }}" data-shapes="{{ asset('data/fr-departements.json') }}"
                 data-unit="{{ __('organization.dept_sections') }}" data-none="{{ __('organization.dept_none') }}"></div>
        @else
            <div id="geoMap" class="ob-geo-map"
                 data-markers="{{ json_encode($markers) }}" data-config="{{ json_encode(config('brigade.geo')) }}"
                 data-open="{{ __('components.wallmap_open') }}"
                 @foreach (array_keys($pins) as $kind) data-kind-{{ $kind }}="{{ __('components.wallmap_'.$kind) }}" @endforeach></div>
        @endif
        @if ($kinds !== [])
            <ul class="ob-wallmap-legend">
                @foreach ($pins as $kind => $icon)
                    @if (in_array($kind, $kinds, true))
                        <li><span @class(['ob-mappin', 'ob-mappin-'.$kind, 'ob-figurine' => $kind === 'shared']) aria-hidden="true"><i class="fas {{ $icon }}"></i></span>{{ __('components.wallmap_'.$kind) }}</li>
                    @endif
                @endforeach
            </ul>
        @endif
            <span class="ob-wallmap-folds" aria-hidden="true"></span>
        </div>
    </div>
</section>
