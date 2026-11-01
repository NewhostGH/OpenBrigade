@extends('layout.app')

@section('title', __('about.title') . ' | ' . config('app.name'))

@section('content')
<x-ob-breadcrumb :items="[['label' => __('about.title')]]"/>

@php
    $repo = 'https://github.com/NewhostGH/OpenBrigade';
    $credits = [
        ['eBrigade', 'https://ebrigade.app', 'GPL-2.0'],
        ['Laravel', 'https://laravel.com', 'MIT'],
        ['Bootstrap', 'https://getbootstrap.com', 'MIT'],
        ['Font Awesome Free', 'https://fontawesome.com', 'CC BY 4.0 / SIL OFL / MIT'],
        ['Leaflet', 'https://leafletjs.com', 'BSD-2-Clause'],
        ['OpenStreetMap', 'https://www.openstreetmap.org/copyright', 'ODbL'],
        ['GeoNames', 'https://www.geonames.org', 'CC BY 4.0'],
        ['pdf-lib', 'https://pdf-lib.js.org', 'MIT'],
        ['TipTap', 'https://tiptap.dev', 'MIT'],
        ['Chart.js', 'https://www.chartjs.org', 'MIT'],
    ];
@endphp

<div class="mx-3 mt-3" style="max-width:900px;">
    <x-ob-card :title="config('app.name')" icon="info-circle" class="mb-3">
        <p class="fw-semibold mb-1">{{ __('about.version', ['version' => config('brigade.version')]) }}</p>
        <p>{{ __('about.tagline') }}</p>
        <p class="text-muted mb-0" style="font-size:var(--font-size-sm);">{{ __('about.origin') }}</p>
    </x-ob-card>

    <div class="row g-3">
        <div class="col-md-6">
            <x-ob-card :title="__('about.licence')" icon="balance-scale" class="h-100">
                <p style="font-size:var(--font-size-sm);">{{ __('about.licence_text') }}</p>
                <a href="{{ $repo }}/blob/main/LICENSE" target="_blank" rel="noopener" class="btn btn-sm btn-outline-secondary"><i class="fas fa-file-alt me-1"></i>{{ __('about.licence_link') }}</a>
            </x-ob-card>
        </div>
        <div class="col-md-6">
            <x-ob-card :title="__('about.links')" icon="link" class="h-100">
                <ul class="list-unstyled mb-0" style="font-size:var(--font-size-sm);">
                    <li class="mb-2"><i class="fas fa-code me-2"></i><a href="{{ $repo }}" target="_blank" rel="noopener">{{ __('about.source') }}</a></li>
                    <li><i class="fas fa-bug me-2"></i><a href="{{ $repo }}/issues" target="_blank" rel="noopener">{{ __('about.issues') }}</a></li>
                </ul>
            </x-ob-card>
        </div>
        <div class="col-md-6">
            <x-ob-card :title="__('about.credits')" icon="heart">
                <ul class="list-unstyled mb-0" style="font-size:var(--font-size-sm);">
                    @foreach ($credits as [$name, $url, $licence])
                        <li class="d-flex justify-content-between border-bottom py-1"><a href="{{ $url }}" target="_blank" rel="noopener">{{ $name }}</a><span class="text-muted">{{ $licence }}</span></li>
                    @endforeach
                </ul>
            </x-ob-card>
        </div>
        @if (auth()->user()->hasPermission(14))
            <div class="col-md-6">
                <x-ob-card :title="__('about.technical')" icon="server">
                    <dl class="row mb-0" style="font-size:var(--font-size-sm);">
                        <dt class="col-6">{{ __('about.php') }}</dt><dd class="col-6">{{ PHP_VERSION }}</dd>
                        <dt class="col-6">{{ __('about.framework') }}</dt><dd class="col-6">{{ app()->version() }}</dd>
                        <dt class="col-6">{{ __('about.installed') }}</dt><dd class="col-6">{{ app(\App\Services\GeneralSettingService::class)->appVersion() ?: '—' }}</dd>
                    </dl>
                </x-ob-card>
            </div>
        @endif
    </div>
</div>
@endsection
