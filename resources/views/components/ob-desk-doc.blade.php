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
    ob-desk-doc: one object lying on <x-ob-desk>. Its look comes from its key
    (.ob-desk-doc-<key> in ob-desk.css); the slot draws what is on it (names on
    the clipboard, lines of the logbook…), decor only: the title button opens
    the matching <x-ob-desk-pane>.

    Props: key, label, icon (Font Awesome name), count (int, optional).
--}}
@props(['key', 'label', 'icon' => 'fa-file', 'count' => null])

<article {{ $attributes->class(['ob-desk-doc', 'ob-desk-doc-'.$key]) }} data-desk-doc="{{ $key }}">
    <h3 class="ob-desk-doc-title">
        <button type="button" class="ob-desk-doc-open" data-desk-open="{{ $key }}" aria-haspopup="dialog">
            <i class="fas {{ $icon }} fa-fw" aria-hidden="true"></i>{{ $label }}
        </button>
        @if ($count)
            <span class="ob-desk-doc-count">{{ $count }}</span>
        @endif
    </h3>
    <div class="ob-desk-doc-face" aria-hidden="true">{{ $slot }}</div>
    <button type="button" class="ob-desk-fold" data-desk-fold="{{ $key }}" aria-pressed="false"
            aria-label="{{ __('common.desk_fold') }} : {{ $label }}" title="{{ __('common.desk_fold') }}"
            data-label-fold="{{ __('common.desk_fold') }}" data-label-unfold="{{ __('common.desk_unfold') }}">
        <i class="fas fa-chevron-up" aria-hidden="true"></i>
    </button>
</article>
