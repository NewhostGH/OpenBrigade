@extends('layout.app')

@section('title', __('personnel.qr_title') . ' | ' . mb_strtoupper($personnel->P_NOM) . ' ' . $personnel->P_PRENOM . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('personnel.title'), 'url' => route('personnel.index')],
    ['label' => mb_strtoupper($personnel->P_NOM) . ' ' . $personnel->P_PRENOM, 'url' => route('personnel.show', $personnel)],
    ['label' => __('personnel.qr_title')],
]"/>

<div class="mx-3 mt-3">
    <x-ob-card class="mb-3" body-class="ob-widget-card-body text-center">
        <x-slot:title><i class="fas fa-qrcode me-1 text-muted"></i>
                {{ __('personnel.qr_title') }}</x-slot:title>
        <x-slot:actions>
            <div class="d-flex gap-2">
                <a href="{{ route('personnel.show', $personnel) }}" class="btn btn-sm btn-outline-secondary noprint">
                    <i class="fas fa-arrow-left me-1"></i> {{ __('personnel.qr_back') }}
                </a>
            </div>
        </x-slot:actions>
        <p class="text-muted mb-3">
            {{ __('personnel.qr_desc', ['name' => mb_strtoupper($personnel->P_NOM) . ' ' . $personnel->P_PRENOM]) }}
        </p>

        <div class="ob-pers-qr d-inline-block">
            {!! $qrSvg !!}
        </div>

        <p class="ob-widget-empty mt-3">{{ __('personnel.qr_hint') }}</p>
    </x-ob-card>
</div>

@endsection
