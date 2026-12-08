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

@section('title', __('convention.title') . ' | ' . $event->E_LIBELLE . ' | ' . config('app.name'))

@section('content')
<x-ob-breadcrumb :items="[
    ['label' => $event->E_LIBELLE, 'url' => route('event.show', $event->E_CODE)],
    ['label' => __('convention.title')],
]"/>

<div class="mx-3 mt-3">
    <div class="row g-3">
        <div class="col-xl-8">
            <form method="POST" action="{{ route('event.convention.update', $event->E_CODE) }}">
                @csrf @method('PUT')
                <x-ob-card :title="__('convention.title').' · '.$event->E_LIBELLE" icon="file-signature">
                    <x-slot:actions>
                        <div class="d-flex gap-2 flex-wrap">
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('event.convention.pdf', $event->E_CODE) }}">
                                <i class="fas fa-file-pdf me-1" aria-hidden="true"></i>{{ __('convention.pdf') }}
                            </a>
                            @if ($hasSignature)
                                <a class="btn btn-sm btn-outline-secondary" title="{{ __('convention.pdf_signed_hint') }}"
                                   href="{{ route('event.convention.pdf', ['code' => $event->E_CODE, 'signed' => 1]) }}">
                                    <i class="fas fa-signature me-1" aria-hidden="true"></i>{{ __('convention.pdf_signed') }}
                                </a>
                            @endif
                            <a href="{{ route('event.show', [$event->E_CODE, 'modal' => 'edit']) }}" class="btn btn-sm btn-light"><i class="fas fa-pen me-1"></i>{{ __('convention.edit_activity') }}</a>
                            <a href="{{ route('event.show', $event->E_CODE) }}" class="btn btn-sm btn-light"><i class="fas fa-arrow-left me-1"></i>{{ __('common.back') }}</a>
                        </div>
                    </x-slot:actions>
                    <x-ob-form-errors />
                    <p class="text-muted" style="font-size:var(--font-size-sm);">{{ __('convention.intro', ['template' => $templateName]) }}</p>
                    @if (! (int) $event->C_ID)
                        <div class="alert alert-warning py-2" style="font-size:var(--font-size-sm);"><i class="fas fa-exclamation-triangle me-1"></i>{{ __('convention.missing_client') }}</div>
                    @endif
                    <p class="mb-2" style="font-size:var(--font-size-xs);">
                        @if ($saved)
                            <span class="ob-badge ob-badge-int"><i class="fas fa-pen me-1"></i>{{ __('convention.saved_copy', ['date' => \Carbon\Carbon::parse($saved->updated_at)->format('d/m/Y H:i')]) }}</span>
                        @else
                            <span class="ob-badge ob-badge-actif"><i class="fas fa-sync me-1"></i>{{ __('convention.from_template') }}</span>
                        @endif
                    </p>
                    <x-ob-html-editor name="body_html" :value="old('body_html', $body)" :height="560" />
                    <div class="d-flex gap-2 mt-3">
                        <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1"></i>{{ __('convention.save') }}</button>
                    </div>
                </x-ob-card>
            </form>
            @if ($saved)
                <form method="POST" action="{{ route('event.convention.reset', $event->E_CODE) }}" class="mt-2" data-confirm="{{ __('convention.reset_confirm') }}">
                    @csrf @method('DELETE')
                    <button type="submit" class="btn btn-sm btn-outline-secondary"><i class="fas fa-undo me-1"></i>{{ __('convention.reset') }}</button>
                </form>
            @endif
        </div>
        <div class="col-xl-4">
            @include('convention._tags')
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script type="module" src="{{ Vite::asset('resources/js/ob-notification-editor.js') }}"></script>
@endpush
