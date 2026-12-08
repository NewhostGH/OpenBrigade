@extends($obLayout ?? 'layout.app')

@section('title', __('replacement.new') . ' | ' . config('app.name'))

@section('content')
<x-ob-breadcrumb :items="[
    ['label' => __('replacement.breadcrumb'), 'url' => route('replacement.index')],
    ['label' => __('replacement.new')],
]"/>

{{-- A carbon-copy request slip (ob-fiche.css): numbered boxes, answers typed
     on the lines, the substitute picked among name tags, a stamp to send. --}}
<div class="mx-2 mx-sm-3 mt-3 mb-4">
@include('replacement._slip')
</div>
@endsection
