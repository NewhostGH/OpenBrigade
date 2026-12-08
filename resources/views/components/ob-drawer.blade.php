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
    ob-drawer: filing drawer, hanging-folder tabs on top; the chosen folder
    slides forward (ob-objects.js). Tabs are links (one URL each) or, with
    `local`, switch panes in the page ([data-folder-pane="key"]).

    Props
    ─────
    tabs     array    [key => ['label' => …, 'url' => …?, 'count' => int?]]
    active   string   Key of the open folder.
    label    string   Text on the drawer label (front).
    local    bool     Tabs switch panes instead of loading a page.
    pressboard bool   Grey pressboard (activity dossier) instead of manila.
    hash     bool     With `local`: each folder gets its URL (#key), and a hash
                      naming an element inside a pane opens that pane.
    Slot              The open folder's content (or every pane, when local).
--}}
@props(['tabs' => [], 'active' => null, 'label' => null, 'local' => false, 'pressboard' => false, 'hash' => false])

<div {{ $attributes->class(['ob-drawer', 'ob-dossier' => $pressboard]) }} @if ($local) data-ob-drawer @if ($hash) data-ob-drawer-url @endif @endif>
    <div class="ob-folder-tabs" role="{{ $local ? 'tablist' : 'navigation' }}">
        @foreach ($tabs as $key => $tab)
            @if ($local)
                <button type="button" class="ob-folder-tab {{ $key === $active ? 'active' : '' }}" role="tab" data-folder="{{ $key }}"
                        aria-selected="{{ $key === $active ? 'true' : 'false' }}">{{ $tab['label'] }}@if (! empty($tab['count']))<span class="ob-folder-count">{{ $tab['count'] }}</span>@endif</button>
            @else
                <a class="ob-folder-tab {{ $key === $active ? 'active' : '' }}" href="{{ $tab['url'] }}" @if ($key === $active) aria-current="page" @endif>{{ $tab['label'] }}@if (! empty($tab['count']))<span class="ob-folder-count">{{ $tab['count'] }}</span>@endif</a>
            @endif
        @endforeach
    </div>
    <div class="ob-folder">{{ $slot }}</div>
    @if ($label)
        <div class="ob-drawer-front" aria-hidden="true"><span class="ob-drawer-label">{{ $label }}</span><span class="ob-drawer-handle"></span></div>
    @endif
</div>
