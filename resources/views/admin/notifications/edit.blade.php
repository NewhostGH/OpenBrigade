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
@extends($obLayout ?? 'layout.app')

@section('title', $notification->name . ' | ' . __('notification.tab_notifications') . ' | ' . config('app.name'))

@section('content')
<x-ob-breadcrumb :items="[
    ['label' => __('admin.administration')], {{-- i18n-ignore --}}
    ['label' => __('admin.notifications.title'), 'url' => route('admin.notifications')],
    ['label' => __('notification.tab_notifications'), 'url' => route('admin.notifications', ['tab' => 'notifications'])],
    ['label' => $notification->name],
]"/>

@include('admin.notifications._tabs', ['active' => 'notifications'])

@php
    $selected = fn (string $type) => $targets[$type] ?? [];
    $scopeLabel = fn (string $value) => __('notification.scope.'.(explode('@', $value, 2)[1] ?? 'section'));
    $permLabels = $permissions->pluck('F_LIBELLE', 'F_ID');
    $roleLabels = $roles->pluck('name', 'id');
@endphp

<div class="mx-3 mt-3">
    <form method="POST" action="{{ $notification->id ? route('admin.notifications.update', $notification->id) : route('admin.notifications.store') }}">
        @csrf
        @if ($notification->id) @method('PUT') @endif

        <x-ob-card :title="$notification->id ? __('notification.edit_notification') : __('notification.add_notification')" icon="bell">
            <x-slot:actions>
                <a href="{{ route('admin.notifications', ['tab' => 'notifications']) }}" class="btn btn-sm btn-light">
                    <i class="fas fa-arrow-left me-1"></i>{{ __('common.back') }}
                </a>
            </x-slot:actions>

            <x-ob-form-errors />

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="nName">{{ __('notification.field_name') }}</label>
                    <input type="text" class="form-control form-control-sm" id="nName" name="name" maxlength="120" required
                           value="{{ old('name', $notification->name) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="nEvent">{{ __('notification.field_event') }}</label>
                    <select class="form-select form-select-sm" id="nEvent" name="event_key"
                            data-reload-url="{{ $notification->id ? route('admin.notifications', ['tab' => 'notifications', 'modal' => 'edit', 'item' => $notification->id]) : route('admin.notifications', ['tab' => 'notifications', 'modal' => 'add']) }}">
                        @foreach ($events as $key => $e)
                            <option value="{{ $key }}" @selected($notification->event_key === $key)>{{ __('notification.group.'.$e['group']) }} · {{ __('notification.event.'.$key) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="nTemplate">{{ __('notification.field_template') }}</label>
                    <select class="form-select form-select-sm" id="nTemplate" name="template_id" required>
                        @foreach ($templates as $t)
                            <option value="{{ $t->id }}" @selected((int) old('template_id', $notification->template_id) === (int) $t->id)>{{ $t->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1 d-flex align-items-end">
                    <div class="form-check form-switch mb-1">
                        <input class="form-check-input" type="checkbox" role="switch" id="nActive" name="is_active" value="1" @checked($notification->is_active)>
                        <label class="form-check-label" for="nActive">{{ __('notification.col_active') }}</label>
                    </div>
                </div>
            </div>

            <h6 class="mt-4">{{ __('notification.targets_title') }}</h6>
            <p class="text-muted" style="font-size:var(--font-size-sm);">{{ __('notification.targets_hint') }}</p>

            <div class="row g-4">
                <div class="col-lg-4">
                    <div class="fw-semibold mb-2" style="font-size:var(--font-size-sm);">{{ __('notification.targets_item') }}</div>
                    @foreach ($def['roles'] as $role)
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="item_role[]" value="{{ $role }}" id="r-{{ $role }}" @checked(in_array($role, $selected('item_role'), true))>
                            <label class="form-check-label" for="r-{{ $role }}" style="font-size:var(--font-size-sm);">{{ __('notification.role.'.$role) }}</label>
                        </div>
                    @endforeach
                    @foreach ($def['addresses'] as $address)
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="item_address[]" value="{{ $address }}" id="a-{{ $address }}" @checked(in_array($address, $selected('item_address'), true))>
                            <label class="form-check-label" for="a-{{ $address }}" style="font-size:var(--font-size-sm);">{{ __('notification.address.'.$address) }}</label>
                        </div>
                    @endforeach
                </div>

                <div class="col-lg-5">
                    @foreach (['permission' => [$permissions->map(fn ($p) => ['id' => $p->F_ID, 'label' => \App\Support\Typography::join($p->F_ID, $p->F_LIBELLE)]), $permLabels], 'role' => [$roles->map(fn ($r) => ['id' => $r->id, 'label' => $r->name]), $roleLabels]] as $type => [$options, $labels])
                        <div class="fw-semibold mb-2 {{ $type === 'role' ? 'mt-3' : '' }}" style="font-size:var(--font-size-sm);">{{ __('notification.targets_'.$type) }}</div>
                        <ul class="list-unstyled mb-2" data-rule-list="{{ $type }}">
                            @foreach ($selected($type) as $value)
                                <li class="d-flex align-items-center gap-2 mb-1" style="font-size:var(--font-size-sm);">
                                    <input type="hidden" name="{{ $type }}[]" value="{{ $value }}">
                                    <span class="flex-grow-1">{{ $labels[(int) $value] ?? $value }} <span class="text-muted">· {{ $scopeLabel($value) }}</span></span>
                                    <button type="button" class="btn btn-sm btn-outline-danger py-0 px-1" data-rule-remove title="{{ __('common.delete') }}"><i class="fas fa-times"></i></button>
                                </li>
                            @endforeach
                        </ul>
                        <div class="d-flex gap-2 align-items-center">
                            <select class="form-select form-select-sm" data-rule-id="{{ $type }}" aria-label="{{ __('notification.targets_'.$type) }}">
                                @foreach ($options as $o)
                                    <option value="{{ $o['id'] }}">{{ $o['label'] }}</option>
                                @endforeach
                            </select>
                            <span class="text-muted text-nowrap" style="font-size:var(--font-size-sm);">{{ __('notification.target_in') }}</span>
                            <select class="form-select form-select-sm" data-rule-scope="{{ $type }}" aria-label="{{ __('notification.target_in') }}">
                                @foreach ($def['scopes'] as $scope)
                                    <option value="{{ $scope }}">{{ __('notification.scope.'.$scope) }}</option>
                                @endforeach
                            </select>
                            <button type="button" class="btn btn-sm btn-outline-success text-nowrap" data-rule-add="{{ $type }}">
                                <i class="fas fa-plus me-1"></i>{{ __('notification.target_add') }}
                            </button>
                        </div>
                    @endforeach
                </div>

                <div class="col-lg-3">
                    <div class="fw-semibold mb-2" style="font-size:var(--font-size-sm);">{{ __('notification.targets_group') }}</div>
                    @foreach ($groups as $g)
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="group[]" value="{{ $g->id }}" id="g-{{ $g->id }}" @checked(in_array((string) $g->id, $selected('group'), true))>
                            <label class="form-check-label" for="g-{{ $g->id }}" style="font-size:var(--font-size-sm);">{{ $g->name }}</label>
                        </div>
                    @endforeach
                    <label class="form-label fw-semibold mt-3" for="nAddresses" style="font-size:var(--font-size-sm);">{{ __('notification.targets_address') }}</label>
                    <textarea class="form-control form-control-sm" id="nAddresses" name="addresses" rows="3">{{ implode("\n", $selected('address')) }}</textarea>
                    <div class="form-text">{{ __('notification.targets_address_hint') }}</div>
                </div>
            </div>

            <div class="d-flex justify-content-between mt-4">
                <div class="d-flex gap-2">
                    @if ($notification->id && array_key_exists($notification->event_key, \App\Support\Notifications\DefaultNotifications::definitions()))
                        <button type="submit" form="resetForm" class="btn btn-sm btn-outline-secondary">
                            <i class="fas fa-undo me-1"></i>{{ __('notification.reset_defaults') }}
                        </button>
                    @endif
                    @if ($notification->id)
                        <button type="submit" form="deleteForm" class="btn btn-sm btn-outline-danger">
                            <i class="fas fa-trash me-1"></i>{{ __('common.delete') }}
                        </button>
                    @endif
                </div>
                <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-save me-1"></i>{{ __('common.save') }}</button>
            </div>
        </x-ob-card>
    </form>

    @if ($notification->id)
        <form id="resetForm" method="POST" action="{{ route('admin.notifications.reset', $notification->id) }}" data-confirm="{{ __('notification.reset_confirm') }}">@csrf</form>
        <form id="deleteForm" method="POST" action="{{ route('admin.notifications.destroy', $notification->id) }}" data-confirm="{{ __('notification.delete_confirm') }}">@csrf @method('DELETE')</form>
    @endif
</div>

<template id="ruleRow">
    <li class="d-flex align-items-center gap-2 mb-1" style="font-size:var(--font-size-sm);">
        <input type="hidden">
        <span class="flex-grow-1"></span>
        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-1" data-rule-remove title="{{ __('common.delete') }}"><i class="fas fa-times"></i></button>
    </li>
</template>

@push('scripts')
<script>
    (function () {
        document.getElementById('nEvent').addEventListener('change', function () {
            window.location = this.dataset.reloadUrl + '?event=' + encodeURIComponent(this.value);
        });
        document.addEventListener('click', function (e) {
            const remove = e.target.closest('[data-rule-remove]');
            if (remove) {
                remove.closest('li').remove();
                return;
            }
            const add = e.target.closest('[data-rule-add]');
            if (!add) return;
            const type = add.dataset.ruleAdd;
            const id = document.querySelector('[data-rule-id="' + type + '"]');
            const scope = document.querySelector('[data-rule-scope="' + type + '"]');
            const value = id.value + '@' + scope.value;
            const list = document.querySelector('[data-rule-list="' + type + '"]');
            if (list.querySelector('input[value="' + CSS.escape(value) + '"]')) return;
            const row = document.getElementById('ruleRow').content.firstElementChild.cloneNode(true);
            row.querySelector('input').name = type + '[]';
            row.querySelector('input').value = value;
            const label = row.querySelector('span');
            label.textContent = id.options[id.selectedIndex].text + ' ';
            const muted = document.createElement('span');
            muted.className = 'text-muted';
            muted.textContent = '· ' + scope.options[scope.selectedIndex].text;
            label.appendChild(muted);
            list.appendChild(row);
        });
    })();
</script>
@endpush
@endsection
