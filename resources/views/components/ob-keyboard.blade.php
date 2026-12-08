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
    ob-keyboard: the key board of the vehicle bay: is the key on its hook?
    One rail of hooks per state; a key hangs with a tag of one fixed size (name,
    small line, who holds it) and one of four key drawings (`model`, 0-3).
    The board folds behind its header; the choice is kept in the browser
    (localStorage, `store`). A key that may move is dragged onto another rail, or moved
    with its own button (keyboard and touch). Each move is one POST
    (resources/js/ob-keyboard.js); the board is then redrawn from the server.

    Props
    ─────
    label    string  Name of the board (also its header).
    store    string  localStorage key of the folded state.
    moveUrl  string  URL of a move with `{id}` for the key's id (POST {out: bool}).
    failed   string  Message when a move cannot be saved.
    showRail string  Label of the eye of a hidden rail, `:rail` replaced by the rail's name.
    hideRail string  Label of the eye of a shown rail.
    A rail with `fold` => true starts hidden until the user chooses (state per rail in localStorage).
    rails    array   [['key' => 'out'|'in'|…, 'label', 'tone' => ok|warn|off, 'drop' => bool,
                       'fold' => bool, 'keys' => [['id', 'label', 'sub', 'url', 'by' => ?,
                       'byUrl' => ?, 'model' => 0-3, 'move' => ['to' => rail key, 'label', 'aria'] | null], …]], …]
--}}
@props(['label', 'store' => 'obKeyboardFolded', 'rails' => [], 'moveUrl' => null, 'failed' => '', 'showRail' => ':rail', 'hideRail' => ':rail'])

<section {{ $attributes->class(['ob-keyboard']) }} aria-label="{{ $label }}" data-ob-keyboard data-store="{{ $store }}"
         @if ($moveUrl) data-move-url="{{ $moveUrl }}" @endif data-failed="{{ $failed }}">
    <button type="button" class="ob-keyboard-head" data-keyboard-fold aria-expanded="true">
        <span class="ob-keyboard-title">{{ $label }}</span>
        @foreach ($rails as $rail)
            <span class="ob-keyboard-count ob-keyboard-count-{{ $rail['tone'] ?? 'ok' }}">{{ count($rail['keys']) }} {{ mb_strtolower($rail['label']) }}</span>
        @endforeach
        <i class="fas fa-chevron-up ob-keyboard-chevron" aria-hidden="true"></i>
    </button>
    <div class="ob-keyboard-rails">
    @foreach ($rails as $rail)
        <div class="ob-keyrail ob-keyrail-{{ $rail['tone'] ?? 'ok' }}" data-rail="{{ $rail['key'] }}" @if ($rail['fold'] ?? false) data-fold-default @endif @if ($rail['drop'] ?? false) data-key-drop="{{ $rail['key'] }}" @endif>
            <h2 class="ob-keyrail-plate">{{ $rail['label'] }}<span class="ob-keyrail-n">{{ count($rail['keys']) }}</span>
                <button type="button" class="ob-keyrail-eye" data-rail-eye data-show="{{ str_replace(':rail', $rail['label'], $showRail) }}" data-hide="{{ str_replace(':rail', $rail['label'], $hideRail) }}" aria-pressed="true"><i class="fas fa-eye" aria-hidden="true"></i></button>
            </h2>
            <ul class="ob-keyrail-hooks">
                @forelse ($rail['keys'] as $key)
                    <li class="ob-keyhook">
                        <div class="ob-key" data-key="{{ $key['id'] }}" @if ($key['move'] ?? null) draggable="true" data-move-to="{{ $key['move']['to'] }}" @endif>
                            <span class="ob-key-head" aria-hidden="true"><span class="ob-key-ring"></span></span>
                            <span class="ob-key-tag">
                                <x-ob-key-model :model="(int) ($key['model'] ?? 0)" />
                                <a class="ob-key-name" href="{{ $key['url'] }}" draggable="false">{{ $key['label'] }}</a>
                                @if (! empty($key['sub']))<span class="ob-key-sub">{{ $key['sub'] }}</span>@endif
                                @if (! empty($key['by']))
                                    @if (! empty($key['byUrl']))<a class="ob-key-by" href="{{ $key['byUrl'] }}" draggable="false">{{ $key['by'] }}</a>
                                    @else<span class="ob-key-by">{{ $key['by'] }}</span>@endif
                                @endif
                                @if ($key['move'] ?? null)
                                    <button type="button" class="ob-key-move" data-key-move="{{ $key['move']['to'] }}" aria-label="{{ $key['move']['aria'] }}">{{ $key['move']['label'] }}</button>
                                @endif
                            </span>
                        </div>
                    </li>
                @empty
                    @for ($i = 0; $i < 3; $i++)<li class="ob-keyhook is-empty" aria-hidden="true"></li>@endfor
                @endforelse
            </ul>
        </div>
    @endforeach
    </div>
</section>
