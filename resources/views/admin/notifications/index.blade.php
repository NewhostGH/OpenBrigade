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

@section('title', __('notification.tab_notifications') . ' | ' . config('app.name'))

@section('content')
<x-ob-breadcrumb :items="[
    ['label' => __('admin.administration')], {{-- i18n-ignore --}}
    ['label' => __('admin.notifications.title'), 'url' => route('admin.notifications')],
    ['label' => __('notification.tab_notifications')],
]"/>

@include('admin.notifications._tabs', ['active' => 'notifications'])

<div class="mx-3 mt-3">
    <x-ob-card :title="__('notification.tab_notifications')" icon="bell">
        <x-slot:actions>
            <a href="{{ route('admin.notifications', ['tab' => 'notifications', 'modal' => 'add']) }}" class="btn btn-sm btn-success">
                <i class="fas fa-plus me-1"></i>{{ __('notification.add_notification') }}
            </a>
        </x-slot:actions>

        @foreach ($grouped as $group => $rows)
            <h6 class="mt-3 mb-2 text-muted">{{ __('notification.group.'.$group) }}</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle">
                    <thead>
                        <tr>
                            <th>{{ __('notification.col_notification') }}</th>
                            <th>{{ __('notification.col_event') }}</th>
                            <th>{{ __('notification.col_template') }}</th>
                            <th>{{ __('notification.col_targets') }}</th>
                            <th class="text-center">{{ __('notification.col_active') }}</th>
                            <th class="text-end">{{ __('common.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $n)
                            <tr>
                                <td><a href="{{ route('admin.notifications', ['tab' => 'notifications', 'modal' => 'edit', 'item' => $n->id]) }}">{{ $n->name }}</a></td>
                                <td style="font-size:var(--font-size-sm);">{{ __('notification.event.'.$n->event_key) }}</td>
                                <td style="font-size:var(--font-size-sm);">{{ $n->template_name ?? __('common.empty_value') }}</td>
                                <td style="font-size:var(--font-size-sm);">{{ trans_choice('notification.targets_count', (int) ($targetCounts[$n->id] ?? 0), ['count' => (int) ($targetCounts[$n->id] ?? 0)]) }}</td>
                                <td class="text-center">
                                    <form method="POST" action="{{ route('admin.notifications.toggle', $n->id) }}">
                                        @csrf @method('PATCH')
                                        <div class="form-check form-switch d-inline-block mb-0">
                                            <input class="form-check-input" type="checkbox" role="switch" @checked($n->is_active)
                                                   onchange="this.form.submit()" aria-label="{{ __('notification.col_active') }}">
                                        </div>
                                    </form>
                                </td>
                                <td class="text-end">
                                    <a href="{{ route('admin.notifications', ['tab' => 'notifications', 'modal' => 'edit', 'item' => $n->id]) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('common.edit') }}">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endforeach
    </x-ob-card>
</div>
@endsection
