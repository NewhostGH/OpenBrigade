@extends('layout.app')

@section('title', 'Cartographie | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('organization.bc_organisation')],
    ['label' => __('organization.bc_map')],
]"/>

@if ($count === 0)
    <div class="alert alert-info mx-3 mt-3" style="font-size:var(--font-size-sm);">
        {{ __('organization.no_geolocated') }}
    </div>
@endif

<x-ob-wallmap class="mx-3 mt-3" :simple="true" :markers="$markers" :label="__('organization.bc_map')">
    <x-slot:bar>
        <a href="{{ route('organization.sections') }}" class="btn btn-sm btn-outline-secondary">
            <i class="fas fa-layer-group me-1" aria-hidden="true"></i>{{ __('organization.page_sections') }}
        </a>
        <span class="ob-geo-stat">
            <i class="fas fa-map-marker-alt me-1" aria-hidden="true"></i>
            {{ trans_choice('organization.geolocated_count', $count, ['count' => $count]) }}
        </span>
    </x-slot:bar>
</x-ob-wallmap>

@endsection

@push('scripts')
@vite('resources/js/ob-geolocation.js')
@endpush
