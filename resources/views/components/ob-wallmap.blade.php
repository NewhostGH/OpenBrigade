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
    ob-wallmap: a printed paper map taped to the wall (cut edge, white margin,
    neatline, fold creases, legend in the bottom margin). Static
    points are push pins (activity, home, section), live points are little game
    figurines (shared position). Leaflet draws it (resources/js/ob-geolocation.js).

    Props
    ─────
    markers  array   [['kind' => activity|home|shared|section, 'lat', 'lng', 'title',
                       'lines' => [..], 'url' => ?, 'photo' => ?], …]
    label    string  Accessible name of the map.
    world    bool    Open on the whole world (the pins do not set the view), held inside one
                     world (no endless panning).
    Slot             Nothing.
    bar (slot)       Controls on the frame's top rail (selects, date, count).
--}}
@props(['markers' => [], 'label', 'world' => false])

@php
    $kinds = array_values(array_unique(array_column($markers, 'kind')));
    $pins = ['activity' => 'fa-calendar-alt', 'home' => 'fa-home', 'section' => 'fa-flag', 'shared' => 'fa-chess-pawn'];
@endphp

<x-ob-map-sources />
<section {{ $attributes->class(['ob-wallmap']) }} aria-label="{{ $label }}">
    @isset($bar)<div class="ob-wallmap-bar noprint">{{ $bar }}</div>@endisset
    <div class="ob-wallmap-paper">
        <div class="ob-wallmap-sheet">
            <div id="geoMap" class="ob-geo-map"
                 data-markers="{{ json_encode($markers) }}" data-config="{{ json_encode(config('brigade.geo')) }}" @if ($world) data-world @endif
                 data-open="{{ __('components.wallmap_open') }}"
                 @foreach (array_keys($pins) as $kind) data-kind-{{ $kind }}="{{ __('components.wallmap_'.$kind) }}" @endforeach></div>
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
