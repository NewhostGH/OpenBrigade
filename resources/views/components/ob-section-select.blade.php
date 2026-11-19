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
{{-- Scoped section dropdown: see App\View\Components\ObSectionSelect. --}}
@if($multiSite)
<select {{ $attributes->merge(['class' => 'form-select form-select-sm', 'aria-label' => __('components.section_label')]) }}
        name="{{ $name }}"
        @if($autoSubmit) onchange="this.form.submit()" @endif
        @if($required) required @endif>

    @if($allLabel !== null)
        {{-- "All" sentinel is empty (parsed to SectionScopeService::ALL); 0 is the real root section --}}
        <option value="" @selected($selected === null)>{{ $allLabel }}</option>
    @endif

    @foreach($options as $opt)
        <option value="{{ $opt['id'] }}" style="{{ $opt['style'] }}" @selected($selected === $opt['id'])>
            {{ $opt['label'] }}
        </option>
    @endforeach
</select>
@endif
