@extends('layout.app')

@section('title', 'Organigramme | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('organization.bc_organisation')],
    ['label' => __('organization.bc_org_chart')],
]"/>

<div class="mx-3 mt-3 ob-org-page">
    <x-ob-card class="ob-org-page-card" :title="__('organization.bc_org_chart')" icon="project-diagram" body-class="ob-widget-card-body p-0 ob-org-page-body">
        <x-slot:actions>
            <div class="ob-widget-card-actions d-flex gap-1">
                <button type="button" id="obOrgExpandAll" class="btn btn-sm btn-outline-secondary" title="{{ __('organization.expand_all') }}">
                    <i class="fas fa-angles-down"></i>
                </button>
                <button type="button" id="obOrgCollapseAll" class="btn btn-sm btn-outline-secondary" title="{{ __('organization.collapse_all') }}">
                    <i class="fas fa-angles-up"></i>
                </button>
                <button type="button" id="obOrgExportImage" class="btn btn-sm btn-outline-secondary me-2" title="{{ __('organization.export_image') }}">
                    <i class="fas fa-image"></i>
                </button>
                <a href="{{ route('organization.sections') }}" class="btn btn-sm btn-outline-secondary me-1">
                    <i class="fas fa-layer-group me-1"></i>{{ __('organization.manage_sections') }}
                </a>
                @if(auth()->user()->hasPermission(55))
                    <a href="{{ route('organization.sections.create') }}" class="btn btn-sm btn-primary">
                        <i class="fas fa-plus me-1"></i>{{ __('organization.new_section') }}
                    </a>
                @endif
            </div>
        </x-slot:actions>
        <div class="ob-org-chart-wrap">
            <div id="ob-org-tree"></div>
        </div>
    </x-ob-card>
</div>

@endsection

@push('scripts')
<script>
window.__OB_ORG_TREE__        = @json($tree);
window.__OB_GLOBAL_ROLES__    = @json($globalRoles);
window.__OB_FOCUS_SECTION__   = {{ $focusId }};
</script>
@vite(['resources/js/ob-organization-org-chart.js'])
@endpush
