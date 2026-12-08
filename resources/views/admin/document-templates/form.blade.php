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

{{-- Unified document editor (#118): page setup, header / body / footer, placed items, background. --}}
@section('title', $model->name . ' | ' . __('convention.templates.title') . ' | ' . config('app.name'))

@section('content')
@php
    $m = $model->page['margins'];
    $isLetterhead = $type === \App\Support\Documents\DocumentTypes::LETTERHEAD;
@endphp
<form method="POST" action="{{ route('admin.document-templates.update', [$type, 'section' => $section]) }}" enctype="multipart/form-data" class="p-3" data-ob-docmodel
      data-dm-width="{{ __('document_model.item_width') }}" data-dm-text="{{ __('document_model.item_text') }}" data-dm-remove="{{ __('document_model.item_remove') }}"
      data-dm-height="{{ __('document_model.item_height') }}" data-dm-kind="{{ __('document_model.item_kind') }}" data-dm-kind-text="{{ __('document_model.item_kind_text') }}"
      data-dm-kind-photo="{{ __('document_model.item_kind_photo') }}" data-dm-kind-qr="{{ __('document_model.item_kind_qr') }}">
    @csrf @method('PUT')
    <x-ob-form-errors />
    <div class="row g-3">
        <div class="col-xl-8">
            <h2 class="h5 mb-1">{{ $definition['label'] }}</h2>
            <p class="small text-muted mb-3">{{ $own ? __('document_model.editing_own') : __('document_model.editing_inherited') }}</p>

            <div class="row g-2 mb-3">
                <div class="col-md-5">
                    <label class="form-label" for="dmName">{{ __('convention.templates.name') }}</label>
                    <input type="text" id="dmName" name="name" maxlength="120" required class="form-control form-control-sm" value="{{ old('name', $model->name) }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="dmFormat">{{ __('document_model.format') }}</label>
                    <select id="dmFormat" name="page[format]" class="form-select form-select-sm" data-dm-format>
                        @foreach (['A4' => 'A4', 'A5' => 'A5', 'ID1' => __('document_model.format_card')] as $k => $label)
                            <option value="{{ $k }}" @selected($model->page['format'] === $k)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="dmOrientation">{{ __('document_model.orientation') }}</label>
                    <select id="dmOrientation" name="page[orientation]" class="form-select form-select-sm" data-dm-orientation>
                        <option value="P" @selected($model->page['orientation'] === 'P')>{{ __('document_model.portrait') }}</option>
                        <option value="L" @selected($model->page['orientation'] === 'L')>{{ __('document_model.landscape') }}</option>
                    </select>
                </div>
                @unless ($isLetterhead)
                <div class="col-md-3 d-flex align-items-end">
                    <div class="form-check">
                        <input type="hidden" name="letterhead" value="0">
                        <input class="form-check-input" type="checkbox" id="dmLetterhead" name="letterhead" value="1" @checked($model->letterhead)>
                        <label class="form-check-label" for="dmLetterhead">{{ __('document_model.on_letterhead') }}</label>
                    </div>
                </div>
                @endunless
            </div>

            <fieldset class="mb-3">
                <legend class="form-label fs-6">{{ __('document_model.margins') }}</legend>
                <div class="row g-2">
                    @foreach (['top', 'right', 'bottom', 'left'] as $side)
                        <div class="col-3">
                            <label class="form-label small" for="dmMargin{{ $side }}">{{ __('document_model.margin_'.$side) }}</label>
                            <input type="number" step="0.5" min="0" max="100" id="dmMargin{{ $side }}" name="page[margins][{{ $side }}]" class="form-control form-control-sm" value="{{ $m[$side] }}" data-dm-margin="{{ $side }}">
                        </div>
                    @endforeach
                </div>
                @unless ($isLetterhead)<p class="small text-muted mt-1 mb-0">{{ __('document_model.margins_letterhead') }}</p>@endunless
            </fieldset>

            <label class="form-label">{{ __('document_model.header') }}</label>
            <x-ob-html-editor name="header_html" :value="old('header_html', $model->header_html)" :height="90" :label="__('document_model.header')" />
            <label class="form-label mt-3">{{ __('document_model.body') }}</label>
            <x-ob-html-editor name="body_html" :value="old('body_html', $model->body_html)" :height="420" :label="__('document_model.body')" />
            <label class="form-label mt-3">{{ __('document_model.footer') }}</label>
            <x-ob-html-editor name="footer_html" :value="old('footer_html', $model->footer_html)" :height="90" :label="__('document_model.footer')" />

            <h3 class="h6 mt-4">{{ __('document_model.items') }}</h3>
            <p class="small text-muted">{{ __('document_model.items_help') }}</p>
            <div class="d-flex flex-wrap gap-3 align-items-start">
                <div class="ob-dm-page" data-dm-page aria-label="{{ __('document_model.items_page') }}" role="img"></div>
                <div class="flex-grow-1" data-dm-items-list></div>
            </div>
            <button type="button" class="btn btn-sm btn-outline-secondary mt-2" data-dm-add><i class="fas fa-plus me-1" aria-hidden="true"></i>{{ __('document_model.item_add') }}</button>
            <input type="hidden" name="items" value="{{ json_encode($model->items) }}" data-dm-items>

            @if ($competence !== null && $section === 0)
                <fieldset class="mt-4">
                    <legend class="h6">{{ __('document_model.diploma_print') }}</legend>
                    @foreach (['PS_PRINTABLE' => 'printable', 'PS_NUMERO' => 'numbered', 'PS_PRINT_IMAGE' => 'print_image'] as $field => $key)
                        <div class="form-check">
                            <input type="hidden" name="{{ $field }}" value="0">
                            <input class="form-check-input" type="checkbox" id="dm{{ $field }}" name="{{ $field }}" value="1" @checked((int) ($competence->{$field} ?? 0) === 1)>
                            <label class="form-check-label" for="dm{{ $field }}">{{ __('document_model.diploma_'.$key) }}</label>
                        </div>
                    @endforeach
                </fieldset>
            @endif

            <h3 class="h6 mt-4">{{ __('document_model.background') }}</h3>
            <p class="small text-muted mb-1">{{ __('document_model.background_help') }}</p>
            @if ($own && $model->background)
                <div class="form-check mb-1">
                    <input type="hidden" name="background_remove" value="0">
                    <input class="form-check-input" type="checkbox" id="dmBgRemove" name="background_remove" value="1">
                    <label class="form-check-label" for="dmBgRemove">{{ __('document_model.background_remove', ['file' => $model->background]) }}</label>
                </div>
            @endif
            <label class="visually-hidden" for="dmBackground">{{ __('document_model.background') }}</label>
            <input type="file" id="dmBackground" name="background" accept="image/png,image/jpeg,application/pdf" class="form-control form-control-sm" style="max-width:420px;">
        </div>

        <div class="col-xl-4">
            @include('convention._tags', ['tags' => [$definition['tags'], []]])
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2 mt-3">
        <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1" aria-hidden="true"></i>{{ __('common.save') }}</button>
        <a href="{{ route('admin.document-templates.preview', [$type, 'section' => $section]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary"><i class="fas fa-file-pdf me-1" aria-hidden="true"></i>{{ __('document_model.preview') }}</a>
    </div>
</form>
@if ($own)
    <form method="POST" action="{{ route('admin.document-templates.reset', [$type, 'section' => $section]) }}" class="px-3 pb-3" data-confirm="{{ __('document_model.reset_confirm') }}">
        @csrf
        <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="fas fa-undo me-1" aria-hidden="true"></i>{{ __('document_model.reset') }}</button>
    </form>
@endif
@endsection

@push('scripts')
<script type="module" src="{{ Vite::asset('resources/js/ob-notification-editor.js') }}"></script>
<script type="module" src="{{ Vite::asset('resources/js/ob-document-editor.js') }}"></script>
@endpush
