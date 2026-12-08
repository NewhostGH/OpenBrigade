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
    Hidden inputs repeating the current query (criteria, sort, other toggles)
    for a footer toggle form, minus the params that form sets itself.
    @include('components.partials.ob-list-search-hidden', ['except' => ['position']])
--}}
@php
    $obLsPairs = [];
    $obLsWalk = function ($value, string $name) use (&$obLsWalk, &$obLsPairs): void {
        if (is_array($value)) {
            foreach ($value as $k => $v) {
                $obLsWalk($v, $name.'['.$k.']');
            }
        } elseif (is_scalar($value)) {
            $obLsPairs[] = [$name, (string) $value];
        }
    };
    foreach (\Illuminate\Support\Arr::except(request()->query(), array_merge($except ?? [], ['page'])) as $k => $v) {
        $obLsWalk($v, (string) $k);
    }
@endphp
@foreach ($obLsPairs as [$obLsName, $obLsValue])
    <input type="hidden" name="{{ $obLsName }}" value="{{ $obLsValue }}">
@endforeach
