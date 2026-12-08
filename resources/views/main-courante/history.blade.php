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

@section('title', __('main_courante.history') . ' | ' . config('app.name'))

@section('content')
<div class="mx-2 mx-sm-3 mt-3">
<x-ob-pagebar :items="[['label' => __('nav.groups.operations')], ['label' => vocab('main_courante'), 'url' => route('logbook.index')], ['label' => __('main_courante.history')]]" />

<x-ob-card :title="__('main_courante.history')" icon="book" body-class="p-0">
    @if ($logs->isEmpty())
        <p class="ob-widget-empty p-3 mb-0">{{ __('main_courante.empty') }}</p>
    @else
        <table class="table table-sm table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th>{{ __('main_courante.col_date') }}</th>
                    <th>{{ __('main_courante.col_section') }}</th>
                    <th class="text-center">{{ __('main_courante.col_interventions') }}</th>
                    <th class="text-center">{{ __('main_courante.col_entries') }}</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($logs as $log)
                    <tr>
                        <td>
                            @if ($log->d1)
                                <a href="{{ route('logbook.index', ['date' => $log->d1, 'section' => $log->S_ID]) }}">{{ ucfirst(\Carbon\Carbon::parse($log->d1)->translatedFormat('D j M Y')) }}</a>
                            @else
                                <a href="{{ route('event.show', $log->E_CODE) }}">{{ $log->E_LIBELLE }}</a>
                            @endif
                            @if ($log->E_CLOSED)<span class="ob-badge ob-badge-archive ms-1">{{ __('main_courante.closed') }}</span>@endif
                        </td>
                        <td>{{ $log->S_CODE }}</td>
                        <td class="text-center">{{ (int) $log->interventions }}</td>
                        <td class="text-center">{{ (int) $log->entries }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif
</x-ob-card>
<div class="mt-2">{{ $logs->links() }}</div>
</div>
@endsection
