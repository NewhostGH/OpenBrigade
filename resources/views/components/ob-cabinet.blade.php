{{--
    ob-cabinet: a filing cabinet whose drawers slide open (any number at once).
    Wood by default (Bibliothèque); `steel` for the office cabinet (Reporting).
    Put <x-ob-cabinet-drawer> inside. Behaviour: resources/js/ob-documents.js.

    Props
    ─────
    label    string|null  Accessible name of the cabinet.
    steel    bool         Office steel instead of wood.
    store    string|null  sessionStorage key of its open drawers (give each cabinet its own).
    open     array        Ids of the drawers open on arrival.
    current  mixed        Id of the drawer new things go to (library only).
--}}
@props(['label' => null, 'steel' => false, 'store' => null, 'open' => [], 'current' => null])

<div {{ $attributes->class(['ob-cab', 'ob-cab-steel' => $steel]) }} data-ob-cab
     data-open="{{ json_encode(array_values($open)) }}"
     @if ($store) data-store="{{ $store }}" @endif
     @if ($current !== null) data-current="{{ $current }}" @endif
     @if ($label) role="group" aria-label="{{ $label }}" @endif>
    {{ $slot }}
</div>
