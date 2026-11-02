{{--
    ob-flap: split-flap counter. Thousands are spaced; ob-objects.js flips the
    digits that change when data-value is updated.

    Props
    ─────
    value   int|string   The number.
    label   string|null  Read by screen readers (the digits are decorative).
--}}
@props(['value' => 0, 'label' => null])

@php $digits = number_format((int) $value, 0, '', ' '); @endphp
<span {{ $attributes->class(['ob-flap']) }} data-ob-flap data-value="{{ (int) $value }}" role="img" aria-label="{{ trim(($label ? $label.' : ' : '').$digits) }}">
    @foreach (mb_str_split($digits) as $char)
        <span @class(['ob-flap-gap' => $char === ' ']) aria-hidden="true">{{ $char === ' ' ? '' : $char }}</span>
    @endforeach
</span>
