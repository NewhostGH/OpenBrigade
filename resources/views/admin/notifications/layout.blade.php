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

@section('title', __('notification.tab_layout') . ' | ' . config('app.name'))

@section('content')
<x-ob-breadcrumb :items="[
    ['label' => __('admin.administration')], {{-- i18n-ignore --}}
    ['label' => __('admin.notifications.title'), 'url' => route('admin.notifications')],
    ['label' => __('notification.tab_layout')],
]"/>

@include('admin.notifications._tabs', ['active' => 'layout'])

<form method="POST" class="mx-3 mt-3" action="{{ route('admin.notifications.layout.update') }}"
      data-ob-mail-form data-ob-layout-form data-preview-url="{{ route('admin.notifications.preview') }}">
    @csrf @method('PUT')
    <div class="row g-3">
        <div class="col-xl-7">
            <x-ob-card :title="__('notification.layout_title')" icon="paint-brush">
                <p class="text-muted" style="font-size:var(--font-size-sm);">{{ __('notification.layout_hint') }}</p>
                <x-ob-form-errors />

                <div class="row g-3 mb-3">
                    <div class="col-auto">
                        <label class="form-label" for="lAccent">{{ __('notification.field_accent') }}</label>
                        <input type="color" class="form-control form-control-color" id="lAccent" name="accent_color" value="{{ old('accent_color', $layout->accent_color ?: '#2B2350') }}">
                    </div>
                    <div class="col-auto d-flex align-items-end">
                        <div class="form-check form-switch mb-2">
                            <input class="form-check-input" type="checkbox" role="switch" id="lLogo" name="show_logo" value="1" @checked($layout->show_logo)>
                            <label class="form-check-label" for="lLogo">{{ __('notification.field_show_logo') }}</label>
                        </div>
                    </div>
                </div>

                @foreach (['header_html' => 'field_header', 'signature_html' => 'field_signature', 'footer_html' => 'field_footer'] as $field => $label)
                    <label class="form-label mt-2">{{ __('notification.'.$label) }}</label>
                    <x-ob-html-editor :name="$field" :value="old($field, $layout->{$field})" :height="90" />
                    @if ($field === 'footer_html')
                        <div class="form-text">{{ __('notification.field_footer_hint') }}</div>
                    @endif
                @endforeach

                <div class="text-end mt-3">
                    <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-save me-1"></i>{{ __('common.save') }}</button>
                </div>
            </x-ob-card>
        </div>
        <div class="col-xl-5">
            @include('admin.notifications._tags', ['tags' => $tags, 'lists' => []])
            @include('admin.notifications._preview')
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script type="module" src="{{ Vite::asset('resources/js/ob-notification-editor.js') }}"></script>
@endpush
