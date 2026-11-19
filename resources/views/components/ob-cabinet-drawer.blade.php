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
    ob-cabinet-drawer: one drawer of <x-ob-cabinet>: a front with a name tag
    (and a count) and a handle; pressing the front slides the tray open above it.

    Props
    ─────
    id      string|int   Drawer id (unique in the cabinet; kept in sessionStorage).
    label   string       Text of the name tag.
    count   int|null     Small count on the tag (hidden when 0 or null).
    fixed   bool         Always open, cannot be shut (search results).
    front   array        Extra attributes of the front (drag and drop hooks…).
    Slot                 The tray's content; wrap loose content in <div class="ob-cab-pane">.
--}}
@props(['id' => null, 'label', 'count' => null, 'fixed' => false, 'front' => []])

<section @class(['ob-cab-unit', 'is-open' => $fixed]) @if ($fixed) data-cab-fixed @else data-cab-unit="{{ $id }}" @endif>
    <div class="ob-cab-tray"><div class="ob-cab-tray-in">{{ $slot }}</div></div>
    <div class="ob-cab-front"
         @if ($fixed) aria-hidden="true" @else role="button" tabindex="0" data-cab-toggle="{{ $id }}" aria-expanded="false" @endif
         @foreach ($front as $name => $value) {{ $name }}="{{ $value }}" @endforeach>
        <span class="ob-cab-tag">{{ $label }}@if ((int) $count > 0 || ($fixed && $count !== null))<span class="ob-cab-n">{{ $count }}</span>@endif</span>
        <span class="ob-cab-handle" aria-hidden="true"></span>
    </div>
</section>
