@extends('layout.app')

@section('title', $template->name . ' | ' . __('convention.templates.title') . ' | ' . config('app.name'))

@section('content')
<x-ob-breadcrumb :items="[
    ['label' => __('admin.administration')], {{-- i18n-ignore --}}
    ['label' => __('convention.templates.title'), 'url' => route('admin.document-templates.index')],
    ['label' => $template->name],
]"/>

@include('admin.document-templates._tabs', ['active' => 'conventions'])

<div class="mx-3 mt-3">
    <div class="row g-3">
        <div class="col-xl-8">
            <form method="POST" action="{{ route('admin.document-templates.update', $template->key) }}">
                @csrf @method('PUT')
                <x-ob-card :title="$template->name" icon="file-signature">
                    <x-slot:actions>
                        <a href="{{ route('admin.document-templates.index') }}" class="btn btn-sm btn-light"><i class="fas fa-arrow-left me-1"></i>{{ __('common.back') }}</a>
                    </x-slot:actions>
                    <x-ob-form-errors />
                    <p class="text-muted" style="font-size:var(--font-size-xs);">{{ __('convention.templates.used_for.'.$template->key) }}</p>
                    <div class="mb-3" style="max-width:420px;">
                        <label class="form-label" for="tName">{{ __('convention.templates.name') }}</label>
                        <input type="text" class="form-control form-control-sm" id="tName" name="name" maxlength="100" required value="{{ old('name', $template->name) }}">
                    </div>
                    <label class="form-label">{{ __('convention.templates.body') }}</label>
                    <x-ob-html-editor name="body_html" :value="old('body_html', $template->body_html)" :height="520" />
                    <div class="d-flex gap-2 mt-3">
                        <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1"></i>{{ __('common.save') }}</button>
                    </div>
                </x-ob-card>
            </form>
            <form method="POST" action="{{ route('admin.document-templates.reset', $template->key) }}" class="mt-2" data-confirm="{{ __('convention.templates.reset_confirm') }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="fas fa-undo me-1"></i>{{ __('convention.templates.reset') }}</button>
            </form>
        </div>
        <div class="col-xl-4">
            @include('convention._tags', ['tags' => $tags])
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script type="module" src="{{ Vite::asset('resources/js/ob-notification-editor.js') }}"></script>
@endpush
