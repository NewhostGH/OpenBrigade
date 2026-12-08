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

@section('title', __('layout.titles.org_chart') . ' | ' . config('app.name'))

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
