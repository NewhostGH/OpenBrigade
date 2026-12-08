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

@section('title', __('personnel.qual_tab_bulk') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => 'Personnel', 'url' => route('personnel.index')],
    ['label' => 'Qualifications', 'url' => route('personnel.qualifications')],
    ['label' => __('personnel.qual_tab_bulk')],
]"/>

@include('personnel._qualifications-tabs', ['active' => 'bulk', 'canBulk' => true])

<div class="ob-sheet ob-binder">
<form method="GET" action="{{ route('personnel.qualifications', ['tab' => 'bulk']) }}" class="d-flex flex-wrap gap-2 mb-3 noprint">
    <select name="competence" class="form-select form-select-sm" style="max-width:360px;" onchange="this.form.submit()" aria-label="{{ __('personnel.bulk_choose') }}">
        <option value="">{{ __('personnel.bulk_choose') }}</option>
        @foreach ($postes as $p)
            <option value="{{ $p->PS_ID }}" @selected($poste && (int) $poste->PS_ID === (int) $p->PS_ID)>{{ $p->TYPE }}{{ $p->DESCRIPTION ? \App\Support\Typography::dash() . $p->DESCRIPTION : '' }}</option>
        @endforeach
    </select>
    @if ($sections !== [])
        <select name="section" class="form-select form-select-sm" style="max-width:280px;" onchange="this.form.submit()" aria-label="{{ __('personnel.bulk_all_sections') }}">
            <option value="">{{ __('personnel.bulk_all_sections') }}</option>
            @foreach ($sections as $s)
                <option value="{{ $s['S_ID'] }}" @selected($sectionId === $s['S_ID'])>{{ str_repeat('  ', $s['depth']) }}{{ $s['S_CODE'] }}</option>
            @endforeach
        </select>
    @endif
</form>

@if ($poste === null)
    <p class="text-muted mb-0">{{ __('personnel.bulk_help') }}</p>
@elseif ($rows === [])
    <p class="text-muted mb-0">{{ __('personnel.bulk_empty') }}</p>
@else
    <form method="POST" action="{{ route('personnel.qualifications.bulk.update') }}" data-qualif-bulk>
        @csrf
        <input type="hidden" name="competence" value="{{ $poste->PS_ID }}">
        @if ($sectionId !== null)<input type="hidden" name="section" value="{{ $sectionId }}">@endif
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle ob-binder-table" style="font-size:var(--font-size-sm);">
                <thead>
                    <tr>
                        <th>{{ __('personnel.bulk_col_member') }}</th>
                        <th>{{ __('personnel.bulk_col_section') }}</th>
                        <th class="text-center">{{ __('personnel.bulk_main') }}</th>
                        <th class="text-center">{{ __('personnel.bulk_secondary') }}</th>
                        <th class="text-center">{{ __('personnel.bulk_none') }}</th>
                        @if ((int) $poste->PS_EXPIRABLE === 1)<th>{{ __('personnel.col_expiration') }}</th>@endif
                    </tr>
                </thead>
                <tbody>
                    @foreach ($rows as $r)
                        <tr data-row>
                            <td>{{ $r['name'] }}<input type="hidden" name="rows[{{ $r['id'] }}][changed]" value="1" disabled data-changed></td>
                            <td>{{ $r['section'] }}</td>
                            @foreach ([1, 2, 0] as $v)
                                <td class="text-center">
                                    <input type="radio" class="form-check-input" name="rows[{{ $r['id'] }}][val]" value="{{ $v }}" @checked($r['val'] === $v) @disabled(! $r['editable'])
                                           aria-label="{{ $r['name'] }}: {{ __($v === 1 ? 'personnel.bulk_main' : ($v === 2 ? 'personnel.bulk_secondary' : 'personnel.bulk_none')) }}">
                                </td>
                            @endforeach
                            @if ((int) $poste->PS_EXPIRABLE === 1)
                                <td><input type="date" class="form-control form-control-sm" style="max-width:160px;" name="rows[{{ $r['id'] }}][expiration]" value="{{ $r['expiration'] }}" @disabled(! $r['editable']) aria-label="{{ $r['name'] }}: {{ __('personnel.col_expiration') }}"></td>
                            @endif
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="d-flex justify-content-end mt-2">
            <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1"></i>{{ __('common.save') }}</button>
        </div>
    </form>
@endif
</div>

@endsection

@push('scripts')
@vite('resources/js/ob-qualif-bulk.js')
@endpush
