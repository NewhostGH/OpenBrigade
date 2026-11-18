@extends('layout.app')

@section('title', 'Cartographie | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('organization.bc_organisation')],
    ['label' => __('organization.bc_map')],
]"/>

{{-- The whole world on OpenStreetMap tiles, one pin per geocoded section (R45). --}}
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
