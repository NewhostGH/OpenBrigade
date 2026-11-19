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
    ob-desk-pane: a document of <x-ob-desk> brought forward. Either the slot
    (the document itself) or `embed`: a page of the app shown inside the desk
    (?embed=1, loaded on first open), so nothing on the desk leaves the page;
    with `embed`, the slot (if any) comes above the page.

    Props: key, label, icon, embed (URL, optional).
    head (slot, optional): controls in the title bar, between the title and « back ».
--}}
@props(['key', 'label', 'icon' => 'fa-file', 'embed' => null])

<section {{ $attributes->class(['ob-desk-pane', 'ob-desk-pane-'.$key, 'ob-desk-pane-embed' => $embed]) }} data-desk-pane="{{ $key }}"
         role="dialog" aria-labelledby="desk-title-{{ $key }}" hidden>
    <header class="ob-desk-pane-head">
        <h2 class="ob-desk-pane-title" id="desk-title-{{ $key }}"><i class="fas {{ $icon }} me-2" aria-hidden="true"></i>{{ $label }}</h2>
        @isset($head)<div class="ob-desk-pane-tools">{{ $head }}</div>@endisset
        <button type="button" class="ob-desk-back" data-desk-close><i class="fas fa-times me-1" aria-hidden="true"></i>{{ __('common.desk_back') }}</button>
    </header>
    {{ $slot }}
    @if ($embed)
        @php $src = $embed.(str_contains($embed, '?') ? '&' : '?').'embed=1'; @endphp
        <iframe class="ob-desk-frame" data-src="{{ $src }}" title="{{ $label }}"></iframe>
    @endif
</section>
