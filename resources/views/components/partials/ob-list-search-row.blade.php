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
{{-- One criteria line of ob-list-search, written on the index card. --}}
<fieldset class="ob-ls-row" data-ob-ls-card>
    <legend class="visually-hidden">{{ __('list_search.criterion', ['n' => is_int($i) ? $i + 1 : '']) }}</legend>
    <select class="form-select form-select-sm ob-ls-link" name="c[{{ $i }}][l]" aria-label="{{ __('list_search.link') }}">
        <option value="and" @selected($row['l'] === 'and')>{{ __('list_search.link_and') }}</option>
        <option value="or" @selected($row['l'] === 'or')>{{ __('list_search.link_or') }}</option>
    </select>
    <select class="form-select form-select-sm" name="c[{{ $i }}][f]" aria-label="{{ __('list_search.field') }}" data-ob-ls-fieldsel>
        @foreach ($fields as $field)
            <option value="{{ $field['key'] }}" @selected($field['key'] === $row['f'])>{{ $field['label'] }}</option>
        @endforeach
    </select>
    <span class="ob-ls-controls" data-ob-ls-controls>
        @foreach ($fields as $field)
            @if ($field['key'] === $row['f'])
                @include('components.partials.ob-list-search-controls', ['field' => $field, 'op' => $row['o'], 'value' => $row['v'], 'i' => $i])
            @endif
        @endforeach
    </span>
    <button type="button" class="btn btn-sm btn-link ob-ls-remove" data-ob-ls-remove aria-label="{{ __('list_search.remove') }}">
        <i class="fas fa-xmark" aria-hidden="true"></i>
    </button>
</fieldset>
