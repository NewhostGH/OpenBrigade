{{--
    Hidden inputs repeating the current query (criteria, sort, other toggles)
    for a footer toggle form, minus the params that form sets itself.
    @include('components.partials.ob-list-search-hidden', ['except' => ['position']])
--}}
@php
    $obLsPairs = [];
    $obLsWalk = function ($value, string $name) use (&$obLsWalk, &$obLsPairs): void {
        if (is_array($value)) {
            foreach ($value as $k => $v) {
                $obLsWalk($v, $name.'['.$k.']');
            }
        } elseif (is_scalar($value)) {
            $obLsPairs[] = [$name, (string) $value];
        }
    };
    foreach (\Illuminate\Support\Arr::except(request()->query(), array_merge($except ?? [], ['page'])) as $k => $v) {
        $obLsWalk($v, (string) $k);
    }
@endphp
@foreach ($obLsPairs as [$obLsName, $obLsValue])
    <input type="hidden" name="{{ $obLsName }}" value="{{ $obLsValue }}">
@endforeach
