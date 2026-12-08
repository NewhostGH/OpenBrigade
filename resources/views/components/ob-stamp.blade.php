{{--
    ob-stamp: rubber stamp for a state ("Clôturé", "Validé"), UI plan phase 4.

    Props
    ─────
    tone    string   red (default) | ok | ink
    thump   bool     Stamp down once (the state just became true).
    Slot             The word, from lang/fr.
--}}
@props(['tone' => 'red', 'thump' => false])

<span {{ $attributes->class(['ob-stamp', 'ob-stamp-ok' => $tone === 'ok', 'ob-stamp-ink' => $tone === 'ink', 'ob-thump' => $thump]) }}>{{ $slot }}</span>
