@extends('layout.app')

@section('title', 'Organigramme | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('organization.bc_organisation')],
    ['label' => __('organization.bc_org_chart')],
]">
    <button type="button" id="obOrgExpandAll" class="btn btn-sm btn-outline-secondary" title="{{ __('organization.expand_all') }}" aria-label="{{ __('organization.expand_all') }}">
        <i class="fas fa-angles-down" aria-hidden="true"></i>
    </button>
    <button type="button" id="obOrgCollapseAll" class="btn btn-sm btn-outline-secondary" title="{{ __('organization.collapse_all') }}" aria-label="{{ __('organization.collapse_all') }}">
        <i class="fas fa-angles-up" aria-hidden="true"></i>
    </button>
    <a href="{{ route('organization.sections') }}" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-layer-group me-1" aria-hidden="true"></i>{{ __('organization.manage_sections') }}
    </a>
    @if(auth()->user()->hasPermission(55))
        <a href="{{ route('organization.sections.create') }}" class="btn btn-sm btn-primary">
            <i class="fas fa-plus me-1" aria-hidden="true"></i>{{ __('organization.new_section') }}
        </a>
    @endif
</x-ob-breadcrumb>

<div class="mx-3 mt-3 ob-org-page">
    <x-ob-cork>
        <ul class="ob-org">
            @foreach ($tree as $node)
                @include('organization.partials.org-node', ['node' => $node, 'depth' => 0, 'canOpen' => auth()->user()->hasPermission(52), 'canOpenMember' => true])
            @endforeach
        </ul>
    </x-ob-cork>
</div>

@endsection

@push('scripts')
@vite(['resources/js/ob-organization-org-chart.js'])
@endpush
