@extends('layout.app')

@section('title', __('organization.page_sections') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('organization.bc_organisation')],
    ['label' => __('organization.bc_sections')],
]">
    <a href="{{ route('organization.org-chart') }}" class="btn btn-sm btn-outline-secondary">
        <i class="fas fa-project-diagram me-1" aria-hidden="true"></i>{{ __('organization.bc_org_chart') }}
    </a>
    <a href="{{ route('organization.sections.create') }}" class="btn btn-sm btn-primary">
        <i class="fas fa-plus me-1" aria-hidden="true"></i>{{ __('organization.new_section') }}
    </a>
</x-ob-breadcrumb>

<div class="mx-3 mt-3">
    <div>
        <div class="table-responsive">
            <table class="ob-table">
                <thead>
                    <tr>
                        <th>{{ __('organization.col_code') }}</th>
                        <th>{{ __('organization.col_name') }}</th>
                        <th>{{ __('organization.col_parent_section') }}</th>
                        <th>{{ __('organization.col_city') }}</th>
                        <th class="text-center">{{ __('organization.col_members') }}</th>
                        <th class="text-center">{{ __('organization.col_order') }}</th>
                        <th class="text-center">{{ __('organization.col_status') }}</th>
                    </tr>
                </thead>
                <tbody>
                @forelse ($sections as $s)
                    <tr class="ob-section-row" style="--depth: {{ $s->depth }}; cursor:pointer;" data-href="{{ route('organization.sections.show', $s->S_ID) }}">
                        <td class="ob-section-code font-monospace fw-semibold">{{ $s->S_CODE }}</td>
                        <td class="ob-section-name">{{ $s->S_DESCRIPTION }}</td>
                        <td class="ob-section-parent" style="font-size:var(--font-size-xs);">
                            {{ $s->parent_name ? ($s->parent_code . ' - ' . $s->parent_name) : __('common.empty_value') }}
                        </td>
                        <td class="ob-section-city">{{ $s->S_CITY ?: __('common.empty_value') }}</td>
                        <td class="ob-section-count text-center">
                            <span class="ob-badge ob-badge-int">{{ (int) ($counts[$s->S_ID] ?? 0) }}</span>
                        </td>
                        <td class="ob-section-order text-center">{{ $s->S_ORDER }}</td>
                        <td class="ob-section-status text-center">
                            @if ($s->S_INACTIVE)
                                <span class="ob-badge ob-badge-archive">{{ __('organization.status_inactive') }}</span>
                            @else
                                <span class="ob-badge ob-badge-actif">{{ __('organization.status_active') }}</span>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="text-center text-muted p-3">{{ __('organization.no_sections') }}</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

@push('scripts')
<script>
document.querySelectorAll('.ob-table tr[data-href]').forEach(row => {
    row.addEventListener('click', () => { window.location = row.dataset.href; });
});
</script>
@endpush

@endsection
