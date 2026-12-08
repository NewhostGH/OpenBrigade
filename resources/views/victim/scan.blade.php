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

@section('title', __('victim.scan_title') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => $event->E_LIBELLE, 'url' => route('event.show', $event->E_CODE)],
    ['label' => __('victim.title'), 'url' => route('event.show', [$event->E_CODE, 'tab' => 'victims'])],
    ['label' => __('victim.scan_title')],
]"/>

<div class="mx-3 mt-3" style="max-width:560px;" data-victim-scan data-unsupported="{{ __('victim.scan_unsupported') }}">
    <x-ob-card :title="__('victim.scan_title')" icon="qrcode" body-class="p-3">
        <p class="text-muted" style="font-size:var(--font-size-sm);">{{ __('victim.scan_help') }}</p>
        <video data-scan-video playsinline muted style="width:100%;max-height:50vh;background:var(--ob-page-solid);" hidden></video>
        <p class="text-warning mb-2" data-scan-message hidden></p>
        <form method="GET" action="{{ route('event.show', [$event->E_CODE, 'tab' => 'victims', 'modal' => 'add']) }}" class="d-flex gap-2 mt-2" data-scan-form>
            <input type="hidden" name="cav" value="{{ $cav }}">
            <label class="visually-hidden" for="scanCode">{{ __('victim.identification') }}</label>
            <input id="scanCode" name="identification" maxlength="40" required class="form-control form-control-sm" placeholder="{{ __('victim.identification') }}">
            <button type="submit" class="btn btn-sm btn-primary">{{ __('victim.scan_go') }}</button>
        </form>
    </x-ob-card>
</div>

@endsection

@push('scripts')
@vite('resources/js/ob-victim-scan.js')
@endpush
