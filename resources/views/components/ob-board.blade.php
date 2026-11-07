{{--
    ob-board: magnetic planning board (enamel, aluminium frame, marker tray).

    Props
    ─────
    title   string        Printed on the board.
    hint    string|null   Small line beside the title (how to use it).
    eraser  bool          The eraser takes magnets dropped on it (they are wiped off).
    Slot                  The board grid (magnets: .ob-magnet, slots, .ob-dot status).
    actions (slot)        Commands at the right of the head (links, buttons).
--}}
@props(['title', 'hint' => null, 'eraser' => false])

<section {{ $attributes->class(['ob-board']) }} aria-label="{{ $title }}">
    <div class="ob-board-head">
        <span class="ob-board-title">{{ $title }}</span>
        @if ($hint)<span class="ob-board-hint">{{ $hint }}</span>@endif
        @isset($actions)<span class="ob-board-actions">{{ $actions }}</span>@endisset
    </div>
    <div class="ob-board-scroll">{{ $slot }}</div>
    <div class="ob-board-tray" @unless ($eraser) aria-hidden="true" @endunless>
        <span class="ob-pen" aria-hidden="true" style="--pen: var(--ob-red-ink)"></span>
        <span class="ob-pen" aria-hidden="true" style="--pen: var(--ob-ink)"></span>
        <span class="ob-pen" aria-hidden="true" style="--pen: var(--ob-ok-ink)"></span>
        @if ($eraser)
            <button type="button" class="ob-eraser" data-drop="{{ json_encode(['kind' => 'eraser']) }}" title="{{ __('duty.board_eraser') }}" aria-label="{{ __('duty.board_eraser') }}"></button>
        @else
            <span class="ob-eraser"></span>
        @endif
    </div>
</section>
