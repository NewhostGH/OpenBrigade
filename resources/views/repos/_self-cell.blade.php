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
{{-- One day of one's own month: the day and night rest toggles. $row, $day, $c come from the page. --}}
@php $c = $row->cells[$day['key']]; @endphp
<div class="ob-repos-cell">
    @if($row->editable)
        <label class="ob-repos-toggle {{ $c['jourSuggested'] ? 'is-suggested' : '' }}" title="{{ __('repos.col_day_rest') }}">
            <input type="checkbox" name="jour[{{ $row->P_ID }}][]" value="{{ $day['key'] }}" aria-label="{{ __('repos.col_day_rest') }} · {{ $row->name }} · {{ $day['key'] }}" @checked($c['jour'])>
            <span><x-ob-period-icon code="J" /></span>
        </label>
        <label class="ob-repos-toggle ob-repos-toggle--night {{ $c['nuitSuggested'] ? 'is-suggested' : '' }}" title="{{ __('repos.col_night_rest') }}">
            <input type="checkbox" name="nuit[{{ $row->P_ID }}][]" value="{{ $day['key'] }}" aria-label="{{ __('repos.col_night_rest') }} · {{ $row->name }} · {{ $day['key'] }}" @checked($c['nuit'])>
            <span><x-ob-period-icon code="N" /></span>
        </label>
    @else
        @if($c['jour'])<span class="ob-repos-badge"><x-ob-period-icon code="J" /></span>@endif
        @if($c['nuit'])<span class="ob-repos-badge ob-repos-badge--night"><x-ob-period-icon code="N" /></span>@endif
    @endif
</div>
