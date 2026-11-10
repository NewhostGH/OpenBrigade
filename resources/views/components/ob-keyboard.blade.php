{{--
    ob-keyboard: the key board of the vehicle bay: is the key on its hook?
    One rail of hooks per state; a key hangs with a tag (name, small line,
    who holds it). A key that may move is dragged onto another rail, or moved
    with its own button (keyboard and touch). Each move is one POST
    (resources/js/ob-keyboard.js); the board is then redrawn from the server.

    Props
    ─────
    label    string  Accessible name of the board.
    moveUrl  string  URL of a move with `{id}` for the key's id (POST {out: bool}).
    failed   string  Message when a move cannot be saved.
    showAll  string  Summary of a folded rail, `:count` replaced.
    rails    array   [['key' => 'out'|'in'|…, 'label', 'tone' => ok|warn|off, 'drop' => bool,
                       'fold' => bool, 'keys' => [['id', 'label', 'sub', 'url', 'by' => ?,
                       'byUrl' => ?, 'move' => ['to' => rail key, 'label', 'aria'] | null], …]], …]
--}}
@props(['label', 'rails' => [], 'moveUrl' => null, 'failed' => '', 'showAll' => ':count'])

<section {{ $attributes->class(['ob-keyboard']) }} aria-label="{{ $label }}" data-ob-keyboard
         @if ($moveUrl) data-move-url="{{ $moveUrl }}" @endif data-failed="{{ $failed }}">
    @foreach ($rails as $rail)
        <div class="ob-keyrail ob-keyrail-{{ $rail['tone'] ?? 'ok' }}" data-rail="{{ $rail['key'] }}" @if ($rail['drop'] ?? false) data-key-drop="{{ $rail['key'] }}" @endif>
            <h2 class="ob-keyrail-plate">{{ $rail['label'] }}<span class="ob-keyrail-n">{{ count($rail['keys']) }}</span></h2>
            @if ($rail['fold'] ?? false)<details class="ob-keyrail-fold"><summary>{{ str_replace(':count', (string) count($rail['keys']), $showAll) }}</summary>@endif
            <ul class="ob-keyrail-hooks">
                @forelse ($rail['keys'] as $key)
                    <li class="ob-keyhook">
                        <div class="ob-key" data-key="{{ $key['id'] }}" @if ($key['move'] ?? null) draggable="true" data-move-to="{{ $key['move']['to'] }}" @endif>
                            <span class="ob-key-ring" aria-hidden="true"></span>
                            <span class="ob-key-tag">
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
            @if ($rail['fold'] ?? false)</details>@endif
        </div>
    @endforeach
</section>
