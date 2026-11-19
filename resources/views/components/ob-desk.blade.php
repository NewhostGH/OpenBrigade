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
    ob-desk: the activity seen from above. An oak desk with every document
    scattered over it; a click lifts one on top, full size (« sur le dessus »),
    Esc or « Remettre sur le bureau » puts it back. The desk keeps its shape
    and scales as one picture; it can go full screen. Behaviour in ob-desk.js.
    On narrow screens the desk becomes a list of cards, a document opens full
    screen.

    Props
    ─────
    label    string  Accessible name of the desk.
    Slot             The documents (<x-ob-desk-doc>), in reading order.
    panes            Named slot: one <x-ob-desk-pane> per document.

    The open document has its URL (#key); a hash naming an element inside a
    pane (#section-log) opens that pane. Folded documents are kept per browser
    in localStorage.
--}}
@props(['label' => null])

<div {{ $attributes->class(['ob-desk']) }} data-ob-desk @if ($label) aria-label="{{ $label }}" role="region" @endif>
    <button type="button" class="ob-desk-fullscreen" data-desk-fullscreen
            data-label-on="{{ __('common.desk_fullscreen') }}" data-label-off="{{ __('common.desk_fullscreen_exit') }}">
        <i class="fas fa-expand" aria-hidden="true"></i><span>{{ __('common.desk_fullscreen') }}</span>
    </button>
    <div class="ob-desk-mat">
        {{-- Operations-room clutter, decor only. --}}
        <div class="ob-desk-props" aria-hidden="true">
            <span class="ob-desk-prop ob-desk-prop-mug"></span>
            <span class="ob-desk-prop ob-desk-prop-radio"><span></span></span>
            <span class="ob-desk-prop ob-desk-prop-pen"></span>
            <span class="ob-desk-prop ob-desk-prop-pen ob-desk-prop-pen-red"></span>
            <span class="ob-desk-prop ob-desk-prop-ruler"></span>
        </div>
        {{ $slot }}
    </div>
    <div class="ob-desk-top">{{ $panes ?? '' }}</div>
</div>
