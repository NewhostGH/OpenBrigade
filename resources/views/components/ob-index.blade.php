{{--
    ob-index: index card pinned on cork.

    Props
    ─────
    title   string   First line, in ink.
    tilt    string   Small rotation, e.g. '-1deg' (default none).
    fold    bool     Add a button that folds the card's children (next <ul>).
    Slot             Card lines.
--}}
@props(['title', 'tilt' => null, 'fold' => false])

<div {{ $attributes->class(['ob-index']) }} @if ($tilt) style="--tilt: {{ $tilt }}" @endif>
    <i class="fas fa-thumbtack ob-note-pin" aria-hidden="true"></i>
    <div class="ob-index-title">{{ $title }}</div>
    {{ $slot }}
    @if ($fold)
        <button type="button" class="btn btn-sm btn-link p-0" data-ob-fold aria-expanded="true" aria-label="{{ __('components.fold_children') }}">
            <i class="fas fa-chevron-up" aria-hidden="true"></i>
        </button>
    @endif
</div>
