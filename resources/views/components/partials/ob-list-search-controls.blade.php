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
{{-- Operator + value of one criteria row, by field type. --}}
<select class="form-select form-select-sm" name="c[{{ $i }}][o]" aria-label="{{ __('list_search.operator') }}" data-ob-ls-op>
    @foreach ($field['ops'] as $opKey => $opLabel)
        <option value="{{ $opKey }}" @selected($opKey === $op)>{{ $opLabel }}</option>
    @endforeach
</select>
@if ($field['options'] !== [])
    <select class="form-select form-select-sm" name="c[{{ $i }}][v]" aria-label="{{ __('list_search.value') }}" data-ob-ls-value>
        @foreach ($field['options'] as $optKey => $optLabel)
            <option value="{{ $optKey }}" @selected((string) $optKey === (string) $value)>{{ $optLabel }}</option>
        @endforeach
    </select>
@else
    <input class="form-control form-control-sm" name="c[{{ $i }}][v]" value="{{ $value }}" aria-label="{{ __('list_search.value') }}" data-ob-ls-value
        type="{{ match ($field['type']) { 'number' => 'number', 'date' => 'date', default => 'text' } }}">
@endif
