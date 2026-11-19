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
    ob-tacmap: the tactical map (light table under an acetate sheet). MapLibre GL draws it
    (resources/js/ob-tacmap.js); three bases on a switch: Plan, Satellite, Relief (2.5D: tilt,
    rotate, shaded relief, extruded buildings). The sources are those of Configuration ▸
    Localisation (<x-ob-map-sources>): per type the first one serving the place, the next one
    if it fails. Names and icons can be hidden on every base; a click shows the data of what is
    under it.

    Props
    ─────
    label   string  Accessible name of the map.
    center  array   [lat, lng] shown first.
    zoom    int     Zoom shown first (default 15).
    base    string  plan | satellite | relief (default config('maps.default_base')).
    id      string  Element id of the map canvas (default tacMap).
    Slot            Nothing.
    bar (slot)      Controls on the frame's top rail, next to the base switch.

    JS: the element gets `obTacmap` ({ map, base, sources, show, inspect, setBase(name) };
    set `inspect = false` while a drawing tool owns the clicks) and fires `ob:tacmap-style`
    after each base change; re-add your own sources and layers on that event.
--}}
@props(['label', 'center' => [46.6, 2.4], 'zoom' => 15, 'base' => null, 'id' => 'tacMap'])

@php
    $bases = ['plan' => 'fa-map', 'satellite' => 'fa-satellite', 'relief' => 'fa-mountain'];
    $base = array_key_exists((string) ($base ?? config('maps.default_base')), $bases) ? (string) ($base ?? config('maps.default_base')) : 'plan';
    $config = [
        'center' => [(float) $center[0], (float) $center[1]],
        'zoom' => (int) $zoom,
        'base' => $base,
        'lookup_url' => config('maps.lookup_url') ? route('maps.lookup') : null,
    ];
    $i18n = collect(['fallback', 'source', 'lookup', 'lookup_error', 'open_osm', 'unnamed', 'copy', 'copied', 'altitude', 'also_here', 'all_data'])
        ->mapWithKeys(fn ($k) => [$k => __('components.tacmap_'.$k)])
        ->put('kinds', __('components.tacmap_kinds'))
        ->put('fields', __('components.tacmap_fields'))
        ->all();
@endphp

<x-ob-map-sources />
<section {{ $attributes->class(['ob-tacmap']) }} aria-label="{{ $label }}">
    <div class="ob-tacmap-bar noprint">
        <div class="ob-tacmap-bases" role="radiogroup" aria-label="{{ __('components.tacmap_base') }}">
            @foreach ($bases as $name => $icon)
                <label @class(['ob-tacmap-base', 'ob-tacmap-base-'.$name])>
                    <input type="radio" name="{{ $id }}Base" value="{{ $name }}" data-tacmap-base aria-label="{{ __('components.tacmap_'.$name) }}" @checked($name === $base)>
                    <i class="fas {{ $icon }}" aria-hidden="true"></i> <span class="ob-tacmap-base-text">{{ __('components.tacmap_'.$name) }}</span>
                </label>
            @endforeach
        </div>
        <div class="ob-tacmap-bases" role="group" aria-label="{{ __('components.tacmap_show') }}">
            <button type="button" class="ob-tacmap-base" data-tacmap-toggle="labels" aria-pressed="true" title="{{ __('components.tacmap_labels') }}"><i class="fas fa-font" aria-hidden="true"></i> <span class="ob-tacmap-base-text">{{ __('components.tacmap_labels') }}</span></button>
            <button type="button" class="ob-tacmap-base" data-tacmap-toggle="icons" aria-pressed="true" title="{{ __('components.tacmap_icons') }}"><i class="fas fa-icons" aria-hidden="true"></i> <span class="ob-tacmap-base-text">{{ __('components.tacmap_icons') }}</span></button>
        </div>
        {{ $bar ?? '' }}
    </div>
    <div class="ob-tacmap-table">
        <div id="{{ $id }}" class="ob-tacmap-canvas" data-tacmap
             data-config="{{ json_encode($config) }}"
             data-i18n="{{ json_encode($i18n) }}"></div>
        <p class="ob-tacmap-notice" data-tacmap-notice role="status" hidden></p>
    </div>
</section>
