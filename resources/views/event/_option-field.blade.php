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
{{-- One registration option's field (name O{EO_ID}). Expects $opt, $saved (current value or null), $fid (input id). --}}
@if($opt->EO_TYPE === 'checkbox')
    <div class="form-check">
        <input class="form-check-input" type="checkbox" name="O{{ $opt->EO_ID }}" value="1" id="{{ $fid }}" @checked($saved == '1')>
        <label class="form-check-label" for="{{ $fid }}">{{ __('common.yes') }}</label>
    </div>
@elseif($opt->EO_TYPE === 'text')
    <input type="text" id="{{ $fid }}" name="O{{ $opt->EO_ID }}" class="form-control form-control-sm" maxlength="255" value="{{ $saved }}">
@elseif($opt->EO_TYPE === 'textnum')
    <input type="number" id="{{ $fid }}" name="O{{ $opt->EO_ID }}" class="form-control form-control-sm" style="width:100px" value="{{ $saved }}">
@elseif($opt->EO_TYPE === 'date')
    <input type="text" id="{{ $fid }}" name="O{{ $opt->EO_ID }}" class="form-control form-control-sm" style="width:140px" placeholder="JJ-MM-AAAA" value="{{ $saved }}"> {{-- i18n-ignore: date format pattern, not prose --}}
@elseif($opt->EO_TYPE === 'hour')
    <input type="text" id="{{ $fid }}" name="O{{ $opt->EO_ID }}" class="form-control form-control-sm" style="width:90px" placeholder="HH:mm" value="{{ $saved }}"> {{-- i18n-ignore: time format pattern, not prose --}}
@elseif($opt->EO_TYPE === 'dropdown')
    <select id="{{ $fid }}" name="O{{ $opt->EO_ID }}" class="form-select form-select-sm" style="max-width:250px">
        @foreach($opt->dropdown_choices as $dc)
            <option value="{{ $dc->EOD_ID }}" @selected((string)$saved === (string)$dc->EOD_ID)>{{ $dc->EOD_TEXTE }}</option>
        @endforeach
    </select>
@endif
