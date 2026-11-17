@extends('layout.app')

@section('title', __('diploma.title') . ' | ' . config('app.name'))

@section('content')
<x-ob-breadcrumb :items="[
    ['label' => __('admin.administration')], {{-- i18n-ignore --}}
    ['label' => __('convention.templates.title'), 'url' => route('admin.document-templates.index')],
    ['label' => __('diploma.title')],
]"/>

@include('admin.document-templates._tabs', ['active' => 'diplomas'])

@php
    $sizes = \App\Services\DiplomaService::SIZES;
    $national = $section === 0;
@endphp

<div class="mx-3 mt-3">
    @if ($competence === null)
        <x-ob-card :title="__('diploma.title')" icon="certificate"><p class="text-muted mb-0">{{ __('diploma.none') }}</p></x-ob-card>
    @elseif ($levels === [])
        <x-ob-card :title="__('diploma.title')" icon="certificate"><p class="text-muted mb-0">{{ __('diploma.no_level') }}</p></x-ob-card>
    @else
    <form method="GET" action="{{ route('admin.diplomas') }}" class="row g-2 align-items-end mb-3">
        <div class="col-md-4">
            <label class="form-label form-label-sm" for="ps">{{ __('diploma.competence') }}</label>
            <select class="form-select form-select-sm" id="ps" name="ps" onchange="this.form.submit()">
                @foreach ($competences as $c)
                    <option value="{{ $c->PS_ID }}" @selected($c->PS_ID === $competence->PS_ID)>{{ $c->TYPE }} - {{ $c->DESCRIPTION }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3">
            <label class="form-label form-label-sm" for="section">{{ __('diploma.level') }}</label>
            <select class="form-select form-select-sm" id="section" name="section" onchange="this.form.submit()">
                @foreach ($levels as $sid => $label)
                    <option value="{{ $sid }}" @selected($sid === $section)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </form>

    <form method="POST" action="{{ route('admin.diplomas.update', $competence->PS_ID) }}" id="diplomaForm" data-diploma-editor>
        @csrf @method('PUT')
        <input type="hidden" name="section" value="{{ $section }}">
        <x-ob-form-errors class="mb-3"/>

        <div class="row g-3 mb-3">
            <div class="col-xl-8">
                <x-ob-card :title="__('diploma.preview')" icon="certificate">
                    <p class="text-muted" style="font-size:var(--font-size-xs);"><i class="fas fa-info-circle me-1"></i>{{ __('diploma.help') }}</p>
                    @if (! $national)
                        <p class="mb-2" style="font-size:var(--font-size-xs);">
                            <span class="ob-badge {{ $ownLayout ? 'ob-badge-int' : 'ob-badge-actif' }}">{{ $ownLayout ? __('diploma.own_layout') : __('diploma.follows_national') }}</span>
                        </p>
                    @endif
                    <div class="ob-diploma-sheet border position-relative w-100 overflow-hidden" data-sheet
                         style="aspect-ratio: 297 / 210; background:#fff center / 100% 100% no-repeat; color:#222; {{ $background ? 'background-image:url('.$background.');' : '' }} touch-action:none;">
                        @foreach ($layout as $i => $f)
                            <div class="position-absolute text-nowrap px-1 rounded" data-label="{{ $i }}"
                                 style="cursor:grab; user-select:none; line-height:1; border:1px dashed var(--ob-primary-bg); background:rgba(255,255,255,.55);"
                                 title="{{ __('diploma.col_field') }} {{ $f['field'] }}"></div>
                        @endforeach
                    </div>
                </x-ob-card>
            </div>
            <div class="col-xl-4">
                @if ($national)
                    <x-ob-card :title="__('diploma.flags')" icon="print" class="mb-3">
                        @foreach ([['PS_PRINTABLE', 'flag_printable'], ['PS_NUMERO', 'flag_numbered'], ['PS_PRINT_IMAGE', 'flag_image']] as [$flag, $label])
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" role="switch" id="{{ $flag }}" name="{{ $flag }}" value="1" @checked((int) $competence->$flag === 1)>
                                <label class="form-check-label" for="{{ $flag }}" style="font-size:var(--font-size-sm);">{{ __('diploma.'.$label) }}</label>
                            </div>
                        @endforeach
                        <p class="text-muted mb-0 mt-1" style="font-size:var(--font-size-xs);">{{ __('diploma.flag_image_hint') }}</p>
                    </x-ob-card>
                @endif
                <button type="submit" class="btn btn-sm btn-primary w-100"><i class="fas fa-save me-1"></i>{{ __('common.save') }}</button>
            </div>
        </div>

        <x-ob-card :title="__('diploma.fields')" icon="list" body-class="table-responsive">
            <table class="table table-sm align-middle mb-0" style="font-size:var(--font-size-sm);">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('diploma.col_field') }}</th>
                        <th>{{ __('diploma.col_active') }}</th>
                        <th>{{ __('diploma.col_content') }}</th>
                        <th>{{ __('diploma.col_text') }}</th>
                        <th>{{ __('diploma.col_font') }}</th>
                        <th>{{ __('diploma.col_size') }}</th>
                        <th>{{ __('diploma.col_style') }}</th>
                        <th style="width:90px;">x (mm)</th>
                        <th style="width:90px;">y (mm)</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($layout as $i => $f)
                        <tr data-row="{{ $i }}">
                            <td class="fw-semibold">{{ $f['field'] }}</td>
                            <td>
                                <input type="hidden" name="fields[{{ $i }}][active]" value="0">
                                <input class="form-check-input" type="checkbox" name="fields[{{ $i }}][active]" value="1" @checked($f['active']) data-k="active" aria-label="{{ __('diploma.col_active') }} {{ $f['field'] }}">
                            </td>
                            <td>
                                <select class="form-select form-select-sm" name="fields[{{ $i }}][content]" data-k="content" aria-label="{{ __('diploma.col_content') }} {{ $f['field'] }}">
                                    @foreach (\App\Services\DiplomaService::CONTENTS as $code)
                                        <option value="{{ $code }}" @selected($f['content'] === $code) data-sample="{{ __('diploma.sample.'.$code) }}">{{ __('diploma.content.'.$code) }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td><input type="text" class="form-control form-control-sm" name="fields[{{ $i }}][text]" maxlength="50" value="{{ $f['text'] }}" data-k="text" aria-label="{{ __('diploma.col_text') }} {{ $f['field'] }}"></td>
                            <td>
                                <select class="form-select form-select-sm" name="fields[{{ $i }}][font]" data-k="font" aria-label="{{ __('diploma.col_font') }} {{ $f['field'] }}">
                                    @foreach (__('diploma.fonts') as $k => $label)
                                        <option value="{{ $k }}" @selected($f['font'] === $k)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <select class="form-select form-select-sm" name="fields[{{ $i }}][size]" data-k="size" aria-label="{{ __('diploma.col_size') }} {{ $f['field'] }}">
                                    @foreach ($sizes as $k => $pt)
                                        <option value="{{ $k }}" data-pt="{{ $pt }}" @selected($f['size'] === $k)>{{ $pt }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td>
                                <select class="form-select form-select-sm" name="fields[{{ $i }}][style]" data-k="style" aria-label="{{ __('diploma.col_style') }} {{ $f['field'] }}">
                                    @foreach (__('diploma.styles') as $k => $label)
                                        <option value="{{ $k }}" @selected($f['style'] === $k)>{{ $label }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td><input type="number" class="form-control form-control-sm" name="fields[{{ $i }}][x]" min="0" max="297" step="0.5" value="{{ $f['x'] }}" data-k="x" aria-label="x {{ $f['field'] }}"></td>
                            <td><input type="number" class="form-control form-control-sm" name="fields[{{ $i }}][y]" min="0" max="210" step="0.5" value="{{ $f['y'] }}" data-k="y" aria-label="y {{ $f['field'] }}"></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </x-ob-card>
    </form>

    <div class="d-flex flex-wrap gap-2 mt-3">
        @if (! $national && $ownLayout)
            <form method="POST" action="{{ route('admin.diplomas.reset', $competence->PS_ID) }}" data-confirm="{{ __('diploma.reset_confirm') }}">
                @csrf <input type="hidden" name="section" value="{{ $section }}">
                <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="fas fa-undo me-1"></i>{{ __('diploma.reset') }}</button>
            </form>
        @endif
    </div>

    @if ($national)
        <x-ob-card :title="__('diploma.background')" icon="image" class="mt-3">
            <p class="text-muted" style="font-size:var(--font-size-xs);">{{ $background ? __('diploma.background_hint') : __('diploma.background_none').' '.__('diploma.background_hint') }}</p>
            <div class="d-flex flex-wrap gap-2 align-items-center">
                <form method="POST" action="{{ route('admin.diplomas.background.store', $competence->PS_ID) }}" enctype="multipart/form-data" class="d-flex gap-2">
                    @csrf
                    <input type="file" class="form-control form-control-sm" name="background" accept=".jpg,.jpeg,.png" required aria-label="{{ __('diploma.background_upload') }}">
                    <button type="submit" class="btn btn-sm btn-outline-primary text-nowrap"><i class="fas fa-upload me-1"></i>{{ __('diploma.background_upload') }}</button>
                </form>
                @if ($background)
                    <form method="POST" action="{{ route('admin.diplomas.background.destroy', $competence->PS_ID) }}" data-confirm="{{ __('diploma.background_delete_confirm') }}">
                        @csrf @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash me-1"></i>{{ __('diploma.background_delete') }}</button>
                    </form>
                @endif
            </div>
        </x-ob-card>
    @endif
    @endif
</div>
@endsection

@push('scripts')
<script type="module" src="{{ Vite::asset('resources/js/ob-diploma-editor.js') }}"></script>
@endpush
