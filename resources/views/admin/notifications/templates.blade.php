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

@section('title', __('notification.tab_templates') . ' | ' . config('app.name'))

@section('content')
<x-ob-breadcrumb :items="[
    ['label' => __('admin.administration')], {{-- i18n-ignore --}}
    ['label' => __('admin.notifications.title'), 'url' => route('admin.notifications')],
    ['label' => __('notification.tab_templates')],
]"/>

@include('admin.notifications._tabs', ['active' => 'templates'])

<div class="mx-3 mt-3">
    <x-ob-card :title="__('notification.tab_templates')" icon="file-alt">
        <x-slot:actions>
            <a href="{{ route('admin.notifications', ['tab' => 'templates', 'modal' => 'add']) }}" class="btn btn-sm btn-success">
                <i class="fas fa-plus me-1"></i>{{ __('notification.add_template') }}
            </a>
        </x-slot:actions>
        <div class="table-responsive">
            <table class="table table-sm align-middle ob-tray">
                <thead>
                    <tr>
                        <th>{{ __('notification.field_name') }}</th>
                        <th>{{ __('notification.col_subject') }}</th>
                        <th>{{ __('notification.col_used_by') }}</th>
                        <th class="text-end">{{ __('common.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($templates as $t)
                        <tr>
                            <td class="ob-tray-name"><a href="{{ route('admin.notifications', ['tab' => 'templates', 'modal' => 'edit', 'item' => $t->id]) }}">{{ $t->name }}</a></td>
                            <td class="text-muted" style="font-size:var(--font-size-sm);">{{ $t->subject }}</td>
                            <td style="font-size:var(--font-size-sm);">{{ ($usedBy[$t->id] ?? collect())->pluck('name')->implode(', ') ?: __('notification.unused') }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.notifications', ['tab' => 'templates', 'modal' => 'edit', 'item' => $t->id]) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('common.edit') }}"><i class="fas fa-edit"></i></a>
                                <x-ob-delete-button :action="route('admin.notifications.templates.destroy', $t->id)" :confirm="__('notification.template_delete_confirm')"
                                    :disabled="isset($usedBy[$t->id])" />
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </x-ob-card>
</div>
@endsection
