@extends('layout.app')

@section('title', 'Statistiques | ' . config('app.name'))

@section('content')

    <x-ob-breadcrumb :items="[
            ['label' => __('statistics.title')],
            ['label' => __('statistics.btn_dashboard'), 'url' => route('statistics.dashboard')],
        ]">
        <x-ob-timepicker :year="$year" :years="$years" :action="route('statistics.dashboard')" />
    </x-ob-breadcrumb>

    @include('statistics._napkin', ['compact' => false])

@endsection

@push('scripts')
    @vite(['resources/js/ob-statistics-index.js'])
@endpush