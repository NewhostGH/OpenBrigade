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

@section('title', ($template->name ?: __('notification.add_template')) . ' | ' . __('notification.tab_templates') . ' | ' . config('app.name'))

@section('content')
<x-ob-breadcrumb :items="[
    ['label' => __('admin.administration')], {{-- i18n-ignore --}}
    ['label' => __('admin.notifications.title'), 'url' => route('admin.notifications')],
    ['label' => __('notification.tab_templates'), 'url' => route('admin.notifications', ['tab' => 'templates'])],
    ['label' => $template->name ?: __('notification.add_template')],
]"/>

@include('admin.notifications._tabs', ['active' => 'templates'])

<form method="POST" class="mx-3 mt-3" data-ob-mail-form data-preview-url="{{ route('admin.notifications.preview') }}"
      action="{{ $template->id ? route('admin.notifications.templates.update', $template->id) : route('admin.notifications.templates.store') }}">
    @csrf
    @if ($template->id) @method('PUT') @endif

    <div class="row g-3">
        <div class="col-xl-7">
            <x-ob-card :title="$template->id ? __('notification.edit_template') : __('notification.add_template')" icon="file-alt">
                <x-slot:actions>
                    <a href="{{ route('admin.notifications', ['tab' => 'templates']) }}" class="btn btn-sm btn-light"><i class="fas fa-arrow-left me-1"></i>{{ __('common.back') }}</a>
                </x-slot:actions>
                <x-ob-form-errors />

                <div class="row g-3 mb-3">
                    <div class="col-md-5">
                        <label class="form-label" for="tName">{{ __('notification.field_name') }}</label>
                        <input type="text" class="form-control form-control-sm" id="tName" name="name" maxlength="120" required value="{{ old('name', $template->name) }}">
                    </div>
                    <div class="col-md-7">
                        <label class="form-label" for="tSubject">{{ __('notification.field_subject') }}</label>
                        <input type="text" class="form-control form-control-sm" id="tSubject" name="subject" maxlength="255" required
                               value="{{ old('subject', $template->subject) }}" data-tag-target>
                    </div>
                </div>

                <label class="form-label">{{ __('notification.field_body') }}</label>
                <x-ob-html-editor name="body_html" :value="old('body_html', $template->body_html)" :height="320" />

                <details class="mt-3" @if (filled($template->body_text)) open @endif>
                    <summary style="font-size:var(--font-size-sm);">{{ __('notification.field_body_text') }}</summary>
                    <textarea class="form-control form-control-sm font-monospace mt-2" name="body_text" rows="8" data-tag-target
                              aria-label="{{ __('notification.field_body_text') }}">{{ old('body_text', $template->body_text) }}</textarea>
                    <div class="form-text">{{ __('notification.field_body_text_hint') }}</div>
                </details>

                <div class="text-end mt-3">
                    <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-save me-1"></i>{{ __('common.save') }}</button>
                </div>
            </x-ob-card>
        </div>

        <div class="col-xl-5">
            @include('admin.notifications._tags', ['tags' => $tags, 'lists' => $lists])
            @include('admin.notifications._preview')
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script type="module" src="{{ Vite::asset('resources/js/ob-notification-editor.js') }}"></script>
@endpush
