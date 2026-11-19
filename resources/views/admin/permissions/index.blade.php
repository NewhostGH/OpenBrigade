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

@section('title', 'Permissions | ' . config('app.name'))

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    // Auto-submit toggles and selectors.
    document.querySelectorAll('.ob-hab-auto').forEach(function (cb) {
        cb.addEventListener('change', function () { this.closest('form').submit(); });
    });

    document.querySelectorAll('[data-hab-matrix]').forEach(function (matrix) {
        // Column show/hide pills.
        matrix.querySelectorAll('.ob-hab-pill').forEach(function (pill) {
            pill.addEventListener('click', function () {
                var col = pill.dataset.col;
                if (col === 'all') {
                    matrix.querySelectorAll('.ob-hab-pill').forEach(p => p.classList.add('active'));
                    matrix.querySelectorAll('[data-col]').forEach(c => c.classList.remove('ob-hab-hidden'));
                    return;
                }
                pill.classList.toggle('active');
                var show = pill.classList.contains('active');
                matrix.querySelectorAll('[data-col="' + col + '"]').forEach(function (c) {
                    c.classList.toggle('ob-hab-hidden', !show);
                });
                var allOn = Array.from(matrix.querySelectorAll('.ob-hab-pill:not(.ob-hab-pill-all)'))
                    .every(p => p.classList.contains('active'));
                var allPill = matrix.querySelector('.ob-hab-pill-all');
                if (allPill) { allPill.classList.toggle('active', allOn); }
            });
        });
    });

    // A click anywhere in a cell cycles neutral > granted > refused (the select stays the control).
    document.querySelectorAll('.ob-hab-cell').forEach(function (cell) {
        cell.addEventListener('click', function (e) {
            var select = cell.querySelector('select.ob-hab-effect');
            if (!select || e.target === select) { return; }
            var order = ['', 'allow', 'deny'];
            select.value = order[(order.indexOf(select.value) + 1) % order.length];
            select.dispatchEvent(new Event('change', { bubbles: true }));
        });
    });

    // Collapsible category sections (any rights matrix on the page).
    document.querySelectorAll('.ob-hab-cat-row').forEach(function (row) {
        row.addEventListener('click', function () {
            row.closest('tbody').classList.toggle('ob-hab-collapsed');
        });
    });
});
</script>
@endpush

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => 'Administration'],
    ['label' => 'Permissions'],
]"/>

<div class="ob-hab-sheet">

    <ul class="nav nav-tabs">
        @feature('multi_site')
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'ceiling' ? 'active' : '' }}" href="{{ route('admin.permissions', ['tab' => 'ceiling', 'section' => $sectionId]) }}">
                <i class="fas fa-layer-group me-1" aria-hidden="true"></i>{{ __('admin.permissions.tab_ceiling') }}
            </a>
        </li>
        @endfeature
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'groups' ? 'active' : '' }}" href="{{ route('admin.permissions', ['tab' => 'groups', 'section' => $sectionId]) }}">
                <i class="fas fa-key me-1" aria-hidden="true"></i>{{ __('admin.permissions.tab_groups') }}
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'roles' ? 'active' : '' }}" href="{{ route('admin.permissions', ['tab' => 'roles', 'section' => $sectionId]) }}">
                <i class="fas fa-user-tie me-1" aria-hidden="true"></i>{{ __('admin.permissions.tab_roles') }}
            </a>
        </li>
        <li class="nav-item">
            <a class="nav-link {{ $tab === 'overrides' ? 'active' : '' }}" href="{{ route('admin.permissions', ['tab' => 'overrides']) }}">
                <i class="fas fa-user-shield me-1" aria-hidden="true"></i>{{ __('admin.permissions.tab_overrides') }}
            </a>
        </li>
    </ul>

    <div class="ob-hab-page">

        @if ($tab === 'ceiling')
            @include('admin.permissions.partials.ceiling')
        @elseif ($tab === 'groups')
            @include('admin.permissions.partials.matrix', [
                'kind'    => 'group',
                'columns' => $groups,
                'title'   => "Groupes d'accès globaux",
                'hint'    => 'Droits globaux, transverses à toutes les sections, mais plafonnés par chaque section.',
            ])
        @elseif ($tab === 'roles')
            @include('admin.permissions.partials.matrix', [
                'kind'    => 'role',
                'columns' => $roles,
                'title'   => 'Rôles organisationnels',
                'hint'    => 'Rôles attribués par section. Les fonctionnalités refusées par la section sont verrouillées.',
            ])
        @else
            @include('admin.permissions.partials.overrides')
        @endif

    </div>
</div>

@endsection
