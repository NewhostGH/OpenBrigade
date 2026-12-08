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

@section('title', __('personnel.geo_title') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('personnel.geo_title')],
]"/>

<ul class="nav nav-tabs mx-3 mt-3 noprint">
    @if ($canActivities)
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'activities' ? 'active' : '' }}" href="{{ route('geolocation.activities', array_filter(['section' => $sectionId])) }}">
                <i class="fas fa-calendar-alt me-1"></i>{{ __('personnel.geo_tab_activities') }}
            </a>
        </li>
    @endif
    <li class="nav-item">
        <a class="nav-link {{ $tab === 'members' ? 'active' : '' }}" href="{{ route('geolocation.members', array_filter(['section' => $sectionId])) }}">
            <i class="fas fa-users me-1"></i>{{ __('personnel.geo_tab_members') }}
        </a>
    </li>
</ul>

@if (! $geocoding)
    <div class="alert alert-info py-2 mx-3 noprint" style="font-size:var(--font-size-sm);"><i class="fas fa-info-circle me-1"></i>{{ __('personnel.geo_off') }}</div>
@endif

<x-ob-wallmap class="mx-3 mt-3" :markers="$markers" :label="__('personnel.geo_title')">
    <x-slot:bar>
    @feature('multi_site')
    <select class="form-select" onchange="updateParam('section', this.value)" aria-label="{{ __('personnel.geo_all_sections') }}">
        <option value="" {{ $sectionId === null ? 'selected' : '' }}>{{ __('personnel.geo_all_sections') }}</option>
        @foreach ($sections as $sec)
            <option value="{{ $sec->S_ID }}" {{ $sectionId === (int) $sec->S_ID ? 'selected' : '' }}>
                {{ $sec->S_CODE }}{{ $sec->S_DESCRIPTION ? \App\Support\Typography::dash() . $sec->S_DESCRIPTION : '' }}
            </option>
        @endforeach
    </select>
    @endfeature
    @if ($tab === 'activities')
        <x-ob-timepicker :from="$from" :to="$to" :action="route('geolocation.activities')" near />
        <select class="form-select" onchange="updateParam('type', this.value)" aria-label="{{ __('personnel.geo_all_types') }}">
            <option value="">{{ __('personnel.geo_all_types') }}</option>
            @foreach ($types as $category => $list)
                <optgroup label="{{ $category }}">
                    <option value="{{ $list->first()->CEV_CODE }}" @selected($type === $list->first()->CEV_CODE)>{{ $category }}</option>
                    @foreach ($list as $t)
                        <option value="{{ $t->TE_CODE }}" @selected($type === $t->TE_CODE)>&nbsp;&nbsp;{{ $t->TE_LIBELLE }}</option>
                    @endforeach
                </optgroup>
            @endforeach
        </select>
    @endif
    @if ($tab === 'members' && $locatable->isNotEmpty())
        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#locateModal">
            <i class="fas fa-satellite-dish me-1" aria-hidden="true"></i>{{ __('locate.ask_any') }}
        </button>
    @endif
    <span class="ob-geo-stat">
        <i class="fas fa-map-marker-alt me-1"></i>
        {{ trans_choice($tab === 'activities' ? 'personnel.geo_activity_count' : 'personnel.geo_member_count', $count, ['count' => $count]) }}
    </span>
    </x-slot:bar>
</x-ob-wallmap>

@if ($tab === 'members' && $locatable->isNotEmpty())
    @include('locate._ask-modal', ['members' => $locatable, 'action' => route('personnel.location-requests.store-chosen')])
@endif
@endsection

@push('scripts')
@vite('resources/js/ob-geolocation.js')
@endpush
