{{--
    ob-cork: corkboard holding index cards joined by red string (org charts).
    Nest <ul class="ob-org"><li><x-ob-index …/> <ul>…</ul></li></ul> inside.
--}}
<div {{ $attributes->class(['ob-cork']) }}>{{ $slot }}</div>
