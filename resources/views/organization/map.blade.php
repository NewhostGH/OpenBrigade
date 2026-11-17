@extends('layout.app')

@section('title', 'Cartographie | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('organization.bc_organisation')],
    ['label' => __('organization.bc_map')],
]"/>

@if ($departments === [])
    <div class="alert alert-info mx-3 mt-3" style="font-size:var(--font-size-sm);">
        {{ __('organization.no_departments') }}
    </div>
@endif

<x-ob-wallmap class="mx-3 mt-3" :departments="$departments" :label="__('organization.bc_map')">
    <x-slot:bar>
        <span class="ob-geo-stat">
            <i class="fas fa-flag me-1" aria-hidden="true"></i>
            {{ trans_choice('organization.departments_count', count($departments), ['count' => count($departments)]) }}
            @if ($outside > 0) · {{ trans_choice('organization.outside_count', $outside, ['count' => $outside]) }}@endif
        </span>
    </x-slot:bar>
</x-ob-wallmap>

@endsection

@push('scripts')
@vite('resources/js/ob-dept-map.js')
@endpush
