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
@extends('layout.app')

@section('title', __('layout.titles.map') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('organization.bc_organisation')],
    ['label' => __('organization.bc_map')],
]"/>

{{-- The whole world on OpenStreetMap tiles, one pin per geocoded section. --}}
<x-ob-wallmap class="mx-3 mt-3" :markers="$markers" :world="true" :label="__('organization.bc_map')">
    <x-slot:bar>
        <span class="ob-geo-stat">
            <i class="fas fa-flag me-1" aria-hidden="true"></i>
            {{ trans_choice('organization.sections_on_map', count($markers), ['count' => count($markers)]) }}
            @if ($outside > 0) · {{ trans_choice('organization.outside_count', $outside, ['count' => $outside]) }}@endif
        </span>
    </x-slot:bar>
</x-ob-wallmap>

@endsection

@push('scripts')
@vite('resources/js/ob-geolocation.js')
@endpush
