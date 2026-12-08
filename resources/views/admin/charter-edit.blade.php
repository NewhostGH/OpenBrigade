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

@section('title', __('layout.titles.charter_edit') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('admin.administration')], {{-- i18n-ignore --}}
    ['label' => __('admin.security.title'), 'url' => route('admin.security', ['tab' => 'charter'])],
    ['label' => __('admin.security.tab_charter')],
]"/>

<div class="mx-3 mt-3">
<div class="row g-3">

    <div class="col-lg-8">
        <x-ob-card :title="__('admin.charter.title')" icon="file-contract">
            <x-slot:actions>
                <a href="{{ route('account.charter') }}" class="btn btn-outline-secondary btn-sm" target="_blank">
                    <i class="fas fa-eye me-1"></i> {{ __('admin.preview') }}
                </a>
            </x-slot:actions>
            <form method="POST" action="{{ route('admin.security.charter.save') }}">
                @csrf

                <div class="mb-3">
                    <label for="charte_text" class="form-label">{{ __('admin.charter.content_label') }}</label>
                    <textarea id="charte_text" name="charte_text" rows="24"
                              class="form-control font-monospace"
                              style="font-size:var(--font-size-xs); resize:vertical;"
                              placeholder="{{ __('admin.charter.content_ph') }}"
                    >{{ old('charte_text', $charteText) }}</textarea>
                    <div class="form-text">
                        {!! __('admin.charter.allowed_tags') !!}
                    </div>
                </div>

                <hr>

                <div class="mb-3">
                    <div class="form-check">
                        <input type="checkbox" id="force_reaccept" name="force_reaccept"
                               value="1" class="form-check-input"
                               {{ old('force_reaccept') ? 'checked' : '' }}>
                        <label for="force_reaccept" class="form-check-label fw-semibold">
                            {{ __('admin.charter.force_reaccept') }}
                        </label>
                    </div>
                    <div class="form-text ms-4">
                        {{ __('admin.charter.force_reaccept_hint') }}
                    </div>
                </div>

                <div class="d-flex gap-2">
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-save me-1"></i> {{ __('common.save') }}
                    </button>
                    <a href="{{ route('admin.security', ['tab' => 'charter']) }}" class="btn btn-outline-secondary">
                        {{ __('common.cancel') }}
                    </a>
                </div>

            </form>
        </x-ob-card>
    </div>

    <div class="col-lg-4">
        <div class="ob-widget-card">
            <div class="ob-widget-card-header">
                <div class="ob-widget-card-title">
                    <i class="fas fa-info-circle me-1"></i> {{ __('admin.charter.about_title') }}
                </div>
            </div>
            <div class="ob-widget-card-body" style="font-size:var(--font-size-sm);">

                @if ($updatedAt)
                    <p>
                        <i class="fas fa-history me-1 text-muted"></i>
                        {!! __('admin.charter.last_published') !!}
                        <strong>{{ \Carbon\Carbon::parse($updatedAt)->format(__('common.datetime_at')) }}</strong>
                    </p>
                    <hr>
                @endif

                <p class="text-muted mb-2">
                    <i class="fas fa-lightbulb me-1"></i>
                    {{ __('admin.charter.hint_auto') }}
                </p>
                <p class="text-muted mb-0">
                    <i class="fas fa-shield-alt me-1"></i>
                    {!! __('admin.charter.hint_reaccept') !!}
                </p>

            </div>
        </div>
    </div>

</div>
</div>

@endsection
