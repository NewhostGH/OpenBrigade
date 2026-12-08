{{--
    ob-period-icon: the icon of a part of the day, shared by Disponibilités and Repos.

    Props
    ─────
    code   string   Period code (M, AM, S, N) or 'J' (day rest) / 'N' (night rest).
    Slot            none. Unknown codes fall back to the code's first letter.
--}}
@props(['code'])

@php
    $icon = ['M' => 'cloud-sun', 'AM' => 'sun', 'J' => 'sun', 'S' => 'cloud-moon', 'N' => 'moon'][strtoupper((string) $code)] ?? null;
@endphp
@if ($icon)
    <i class="fas fa-{{ $icon }} ob-period-icon" aria-hidden="true"></i>
@else
    <span class="ob-period-icon" aria-hidden="true">{{ mb_substr((string) $code, 0, 1) }}</span>
@endif
