{{--
    ob-logbook: bound logbook, one ruled line per entry (main courante, history).

    Props
    ─────
    entries   iterable   Rows with time, text (escaped) and optional author.
    empty     string     Shown when there is no entry.
    Slot                 Optional extra content after the entries (e.g. the entry form).
--}}
@props(['entries' => [], 'empty' => null])

<div {{ $attributes->class(['ob-logbook']) }}>
    @forelse ($entries as $entry)
        <div class="ob-log-row">
            <span class="ob-log-time">{{ data_get($entry, 'time') }}</span>
            <span class="ob-log-text">{{ data_get($entry, 'text') }}</span>
            <span class="text-muted small">{{ data_get($entry, 'author') }}</span>
        </div>
    @empty
        @if ($empty)
            <p class="ob-log-row mb-0"><span></span><span class="ob-log-text fst-italic">{{ $empty }}</span></p>
        @endif
    @endforelse
    {{ $slot }}
</div>
