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
{{--
    ob-theme-slider: 3-position physical slider « Jour · Système · Nuit » (UI plan D1.1).
    Native radios (arrow keys move the knob); js/ob-sidebar.js applies the choice at once
    (public/js/ob-theme.js) and saves it through POST /preferences/ui (pref 17).

    Props
    ─────
    value   string   Current preference: transition, auto or nuit (default: the shared $themePref).
--}}
@props(['value' => null])
@php
    $current = $value ?? ($themePref ?? 'auto');
    $positions = ['transition' => 'sun', 'auto' => 'circle-half-stroke', 'nuit' => 'moon'];
    $name = 'ob-theme-'.Str::random(6);
@endphp

<fieldset {{ $attributes->class('ob-theme-slider') }} data-url="{{ route('preferences.ui') }}">
    <legend class="visually-hidden">{{ __('components.theme_slider_label') }}</legend>
    <div class="ob-theme-slider-track">
        @foreach ($positions as $theme => $icon)
            <label class="ob-theme-slider-stop" data-theme-choice="{{ $theme }}">
                <input type="radio" name="{{ $name }}" value="{{ $theme }}" @checked($current === $theme)>
                <i class="fas fa-{{ $icon }}" aria-hidden="true"></i>
                <span>{{ __('components.theme_slider_'.$theme) }}</span>
            </label>
        @endforeach
        <span class="ob-theme-slider-knob" aria-hidden="true"></span>
    </div>
</fieldset>
