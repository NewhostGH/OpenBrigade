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

@section('title', __('duty.staffing_title') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('duty.breadcrumb_duty'), 'url' => route('duty.index')],
    ['label' => $event->E_LIBELLE, 'url' => route('event.show', $event->E_CODE)],
    ['label' => __('duty.staffing_title')],
]"/>

<div class="mx-3 mt-3">
    <p class="text-muted" style="font-size:var(--font-size-sm);">
        <i class="fas fa-info-circle me-1"></i>{{ __('duty.staffing_help') }}
        <span class="ms-2"><i class="fas fa-check-circle text-success me-1"></i>{{ __('duty.staffing_available') }}</span>
        <span class="ms-2"><i class="fas fa-ban text-danger me-1"></i>{{ __('duty.staffing_absent') }}</span>
    </p>

    @if ($rows === [] || $shifts === [])
        <p class="text-muted">{{ __('duty.staffing_empty') }}</p>
    @else
        <form method="POST" action="{{ route('duty.staffing.update', $event->E_CODE) }}">
            @csrf
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle" style="font-size:var(--font-size-sm);">
                    <thead style="background:var(--ob-header-solid);color:var(--ob-header-text);">
                        <tr>
                            <th>{{ __('duty.staffing_member') }}</th>
                            <th>{{ __('duty.staffing_section') }}</th>
                            @foreach ($shifts as $shift)
                                <th class="text-center">
                                    {{ \Carbon\Carbon::parse($shift->EH_DATE_DEBUT)->format('d/m') }}
                                    <div class="fw-normal">{{ substr((string) $shift->EH_DEBUT, 0, 5) }} - {{ substr((string) $shift->EH_FIN, 0, 5) }}</div>
                                </th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $r)
                            <tr>
                                <td>
                                    <input type="hidden" name="members[]" value="{{ $r['id'] }}">
                                    {{ $r['name'] }}
                                    @if ($r['statut'] !== '')<small class="text-muted ms-1">{{ $r['statut'] }}</small>@endif
                                </td>
                                <td>{{ $r['section'] }}</td>
                                @foreach ($shifts as $shift)
                                    @php $c = $r['shifts'][(int) $shift->EH_ID]; @endphp
                                    <td class="text-center text-nowrap">
                                        <input type="checkbox" class="form-check-input" name="shifts[{{ $r['id'] }}][]" value="{{ $shift->EH_ID }}" @checked($c['registered'])
                                               aria-label="{{ $r['name'] }}: {{ \Carbon\Carbon::parse($shift->EH_DATE_DEBUT)->format('d/m') }} {{ substr((string) $shift->EH_DEBUT, 0, 5) }}">
                                        @if ($c['absent'])
                                            <i class="fas fa-ban text-danger ms-1" title="{{ __('duty.staffing_absent') }}"></i>
                                        @elseif ($c['available'])
                                            <i class="fas fa-check-circle text-success ms-1" title="{{ __('duty.staffing_available') }}"></i>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-end gap-2 mb-3">
                <a href="{{ route('event.show', $event->E_CODE) }}" class="btn btn-sm btn-outline-secondary">{{ __('common.cancel') }}</a>
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1"></i>{{ __('common.save') }}</button>
            </div>
        </form>
    @endif
</div>

@endsection
