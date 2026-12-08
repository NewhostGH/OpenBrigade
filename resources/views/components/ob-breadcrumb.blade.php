{{-- ob-breadcrumb: older name of <x-ob-pagebar> (same props and slot). --}}
@props(['items' => []])

<x-ob-pagebar :items="$items" {{ $attributes }}>{{ $slot ?? '' }}</x-ob-pagebar>
