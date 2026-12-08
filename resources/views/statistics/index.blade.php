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

@section('title', __('layout.titles.statistics') . ' | ' . config('app.name'))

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