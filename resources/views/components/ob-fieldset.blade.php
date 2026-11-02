{{--
    ob-fieldset: printed-form group box, the legend sits on the frame (UI migration plan §3).

    Props
    ─────
    legend  string   Group title (from lang/fr).
    help    string   Optional line under the legend.
    Slot             The fields.
--}}

@props([
    'legend',
    'help' => null,
])

<fieldset {{ $attributes->merge(['class' => 'ob-fieldset']) }}>
    <legend>{{ $legend }}</legend>
    @if ($help)
        <p class="ob-fieldset-help">{{ $help }}</p>
    @endif
    {{ $slot }}
</fieldset>
