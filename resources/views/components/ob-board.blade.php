{{--
    ob-board: magnetic planning board (enamel, aluminium frame, marker tray).

    Props
    ─────
    title   string        Printed on the board.
    hint    string|null   Small line beside the title (how to use it).
    Slot                  The board grid (magnets: .ob-magnet, slots, .ob-dot status).
--}}
@props(['title', 'hint' => null])

<section {{ $attributes->class(['ob-board']) }} aria-label="{{ $title }}">
    <div class="ob-board-head">
        <span class="ob-board-title">{{ $title }}</span>
        @if ($hint)<span class="ob-board-hint">{{ $hint }}</span>@endif
    </div>
    <div class="ob-board-scroll">{{ $slot }}</div>
    <div class="ob-board-tray" aria-hidden="true">
        <span class="ob-pen" style="--pen: var(--ob-red-ink)"></span>
        <span class="ob-pen" style="--pen: var(--ob-ink)"></span>
        <span class="ob-pen" style="--pen: var(--ob-ok-ink)"></span>
        <span class="ob-eraser"></span>
    </div>
</section>
