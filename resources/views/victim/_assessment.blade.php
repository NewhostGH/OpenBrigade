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
{{-- PSE / PSSP assessment form built from bilan_victime_category / _param / _values. --}}
@if (! $victim)
    <p class="text-muted p-3 mb-0">{{ __('victim.save_first') }}</p>
@else
    <form id="victimAssessForm" method="POST" action="{{ route('victim.assessment', [$victim->VI_ID, $page]) }}" class="p-3">
        @csrf @method('PUT')
        <p class="text-muted" style="font-size:var(--font-size-xs);">{{ __('victim.assessment_hint') }}</p>
        <fieldset @disabled(! $canManage)>
            @foreach ($sections as $section)
                <h3 class="h6 mt-3 border-bottom pb-1">{{ $section['title'] }}</h3>
                <div class="row g-2">
                    @foreach ($section['fields'] as $f)
                        @php $name = 'bilan[' . $f['id'] . ']'; $fid = 'b' . $page . $f['id']; @endphp
                        <div class="{{ $f['type'] === 'textarea' ? 'col-12' : 'col-md-6' }}">
                            @if ($f['type'] === 'checkbox')
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" name="{{ $name }}" value="1" id="{{ $fid }}" @checked($f['value'] === '1')>
                                    <label class="form-check-label" for="{{ $fid }}" title="{{ $f['comment'] }}">{{ $f['title'] }}</label>
                                </div>
                            @elseif ($f['type'] === 'radio')
                                <span class="form-label form-label-sm d-block" title="{{ $f['comment'] }}">{{ $f['title'] }}</span>
                                @foreach (['Oui' => __('victim.yes'), 'Non' => __('victim.no')] as $val => $lab)
                                    <div class="form-check form-check-inline">
                                        <input type="radio" class="form-check-input" name="{{ $name }}" value="{{ $val }}" id="{{ $fid . $val }}" @checked($f['value'] === $val)>
                                        <label class="form-check-label" for="{{ $fid . $val }}">{{ $lab }}</label>
                                    </div>
                                @endforeach
                            @else
                                <label class="form-label form-label-sm" for="{{ $fid }}" title="{{ $f['comment'] }}">{{ $f['title'] }}</label>
                                @if ($f['type'] === 'dropdown')
                                    <select name="{{ $name }}" id="{{ $fid }}" class="form-select form-select-sm">
                                        <option value="">{{ __('victim.choose') }}</option>
                                        @foreach ($f['options'] as $idx => $text)
                                            <option value="{{ $idx }}" @selected((string) $f['value'] === (string) $idx)>{{ $text }}</option>
                                        @endforeach
                                    </select>
                                @elseif ($f['type'] === 'textarea')
                                    <textarea name="{{ $name }}" id="{{ $fid }}" rows="3" maxlength="250" class="form-control form-control-sm">{{ $f['value'] }}</textarea>
                                @else
                                    <input name="{{ $name }}" id="{{ $fid }}" maxlength="250" class="form-control form-control-sm" value="{{ $f['value'] }}"
                                           @if ($f['type'] === 'time') type="time" @elseif (in_array($f['type'], ['numeric', 'float'], true)) type="number" step="{{ $f['type'] === 'float' ? '0.1' : '1' }}" @else type="text" @endif
                                           @readonly($f['type'] === 'readonlytext')>
                                @endif
                            @endif
                        </div>
                    @endforeach
                </div>
            @endforeach
        </fieldset>
    </form>
@endif
