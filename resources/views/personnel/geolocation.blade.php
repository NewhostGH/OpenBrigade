@extends('layout.app')

@section('title', __('personnel.geo_title') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('personnel.geo_title')],
]"/>

<ul class="nav nav-tabs mx-3 mt-3 noprint">
    @if ($canActivities)
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'activities' ? 'active' : '' }}" href="{{ route('geolocation.index', array_filter(['tab' => 'activities', 'section' => $sectionId])) }}">
                <i class="fas fa-calendar-alt me-1"></i>{{ __('personnel.geo_tab_activities') }}
            </a>
        </li>
    @endif
    <li class="nav-item">
        <a class="nav-link {{ $tab === 'members' ? 'active' : '' }}" href="{{ route('geolocation.index', array_filter(['tab' => 'members', 'section' => $sectionId])) }}">
            <i class="fas fa-users me-1"></i>{{ __('personnel.geo_tab_members') }}
        </a>
    </li>
</ul>

{{-- Toolbar --}}
<div class="ob-geo-toolbar noprint">
    @feature('multi_site')
    <select class="form-select" onchange="updateParam('section', this.value)" aria-label="{{ __('personnel.geo_all_sections') }}">
        <option value="" {{ $sectionId === null ? 'selected' : '' }}>{{ __('personnel.geo_all_sections') }}</option>
        @foreach ($sections as $sec)
            <option value="{{ $sec->S_ID }}" {{ $sectionId === (int) $sec->S_ID ? 'selected' : '' }}>
                {{ $sec->S_CODE }}{{ $sec->S_DESCRIPTION ? ' - ' . $sec->S_DESCRIPTION : '' }}
            </option>
        @endforeach
    </select>
    @endfeature
    @if ($tab === 'activities')
        <input type="date" class="form-control" value="{{ $date }}" onchange="updateParam('date', this.value)" aria-label="{{ __('personnel.geo_date') }}" style="max-width:170px;">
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
    <span class="ob-geo-stat">
        <i class="fas fa-map-marker-alt me-1"></i>
        {{ trans_choice($tab === 'activities' ? 'personnel.geo_activity_count' : 'personnel.geo_member_count', $count, ['count' => $count]) }}
    </span>
</div>
@if (! $geocoding)
    <div class="alert alert-info py-2 mx-3 noprint" style="font-size:var(--font-size-sm);"><i class="fas fa-info-circle me-1"></i>{{ __('personnel.geo_off') }}</div>
@endif

{{-- Map container --}}
<div id="geoMap" class="ob-geo-map" data-open="{{ __('personnel.geo_open') }}" data-home="{{ __('personnel.geo_home') }}" data-shared="{{ __('personnel.geo_shared') }}"></div>

@endsection

@push('scripts')
{{--
    Pass server-side data to the Vite module (ob-geolocation.js).
    This plain <script> executes synchronously; the deferred ES module reads
    window.GEO_MARKERS only after DOMContentLoaded, so the order is guaranteed.
--}}
<script>window.GEO_MARKERS = @json($markers); window.GEO_CONFIG = @json(config('brigade.geo'));</script>
@vite('resources/js/ob-geolocation.js')
@endpush
