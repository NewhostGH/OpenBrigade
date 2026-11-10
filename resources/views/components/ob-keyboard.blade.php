{{--
    ob-keyboard: the key board of the vehicle bay. One rail of hooks per state;
    each key hangs on its hook with a tag (name, small line under it) and opens
    its record. A state with no key shows empty hooks.

    Props
    ─────
    label   string  Accessible name of the board.
    rails   array   [['label' => 'Opérationnel', 'tone' => 'ok'|'warn'|'off',
                      'keys' => [['label' => 'VSAV 1', 'sub' => 'AB-123-CD', 'url' => '…'], …]], …]
--}}
@props(['label', 'rails' => []])

<section {{ $attributes->class(['ob-keyboard']) }} aria-label="{{ $label }}">
    @foreach ($rails as $rail)
        <div class="ob-keyrail ob-keyrail-{{ $rail['tone'] ?? 'ok' }}">
            <h2 class="ob-keyrail-plate">{{ $rail['label'] }}<span class="ob-keyrail-n">{{ count($rail['keys']) }}</span></h2>
            <ul class="ob-keyrail-hooks">
                @forelse ($rail['keys'] as $key)
                    <li class="ob-keyhook">
                        <a class="ob-key" href="{{ $key['url'] }}">
                            <span class="ob-key-ring" aria-hidden="true"></span>
                            <span class="ob-key-tag">
                                <span class="ob-key-name">{{ $key['label'] }}</span>
                                @if (! empty($key['sub']))<span class="ob-key-sub">{{ $key['sub'] }}</span>@endif
                            </span>
                        </a>
                    </li>
                @empty
                    @for ($i = 0; $i < 3; $i++)<li class="ob-keyhook is-empty" aria-hidden="true"></li>@endfor
                @endforelse
            </ul>
        </div>
    @endforeach
</section>
