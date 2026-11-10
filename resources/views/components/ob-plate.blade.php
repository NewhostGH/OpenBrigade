{{--
    ob-plate: a vehicle number plate (white plate, blue band on the left).
    Slot = the registration. Shown as typed; nothing when empty.
--}}
<span {{ $attributes->class(['ob-plate']) }}>{{ $slot }}</span>
