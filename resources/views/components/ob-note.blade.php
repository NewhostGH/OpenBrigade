{{--
    ob-note: sticky note pinned on the page, for explanations (UI migration plan §2).

    Props
    ─────
    title   string|null   Bold first line.
    Slot                  The explanation.
--}}

@props(['title' => null])

<aside {{ $attributes->merge(['class' => 'ob-note']) }}>
    <i class="fas fa-thumbtack ob-note-pin" aria-hidden="true"></i>
    @if ($title)
        <p class="ob-note-title">{{ $title }}</p>
    @endif
    {{ $slot }}
</aside>
