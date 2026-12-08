@extends('layout.app')

@section('title', __('sitac.title') . ' : ' . $event->E_LIBELLE . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('event.title'), 'url' => route('event.index')],
    ['label' => $event->E_LIBELLE, 'url' => route('event.show', $event->E_CODE)],
    ['label' => __('sitac.title')],
]"/>

<div class="row g-2 mx-2 mt-2" data-sitac
     data-board="{{ route('event.sitac.board', $event->E_CODE) }}" data-action="{{ route('event.sitac.action', $event->E_CODE) }}"
     data-edit="{{ $canEdit ? 1 : 0 }}" data-code="{{ $event->E_CODE }}" data-default='@json(config('brigade.geo'))'
     data-i18n='@json(__('sitac'))'>
    <div class="col-lg-9">
        @if ($canEdit)
            <div class="d-flex flex-wrap gap-2 mb-2 noprint" role="toolbar" aria-label="{{ __('sitac.title') }}">
                <button type="button" class="btn btn-sm btn-outline-danger" data-tool="F"><i class="fas fa-flag me-1"></i>{{ __('sitac.flag') }}</button>
                @foreach (\App\Services\SitacService::TRACES as $type => $color)
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-tool="{{ $type }}">
                        <i class="fas fa-circle me-1" style="color:{{ $color }}"></i>{{ __('sitac.traces.' . $type) }}
                    </button>
                @endforeach
                <button type="button" class="btn btn-sm btn-light" data-tool-cancel hidden><i class="fas fa-times me-1"></i>{{ __('sitac.cancel') }}</button>
                <button type="button" class="btn btn-sm btn-outline-primary ms-auto" data-center><i class="fas fa-crosshairs me-1"></i>{{ __('sitac.center') }}</button>
            </div>
        @endif
        <p class="text-muted mb-1" style="font-size:var(--font-size-xs);" data-hint>{{ $canEdit ? __('sitac.help_edit') : __('sitac.help_view') }}</p>
        <div id="sitacMap" style="height:70vh;border-radius:var(--ob-radius-sm);" aria-label="{{ __('sitac.title') }}"></div>
    </div>
    <div class="col-lg-3" style="font-size:var(--font-size-sm);">
        <x-ob-card :title="__('sitac.teams')" icon="users" body-class="p-2"><ul class="list-unstyled mb-0" data-list="teams"></ul></x-ob-card>
        <x-ob-card class="mt-2" :title="__('sitac.interventions')" icon="ambulance" body-class="p-2"><ul class="list-unstyled mb-0" data-list="interventions"></ul></x-ob-card>
        <x-ob-card class="mt-2" :title="__('sitac.cavs')" icon="hospital" body-class="p-2"><ul class="list-unstyled mb-0" data-list="cavs"></ul></x-ob-card>
    </div>
</div>

@endsection

@push('scripts')
@vite('resources/js/ob-sitac.js')
@endpush
