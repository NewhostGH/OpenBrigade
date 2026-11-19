{{--
    OpenBrigade
    Copyright (C) 2026 Maximilian NEU

    This program is free software; you can redistribute it and/or modify
    it under the terms of the GNU General Public License as published by
    the Free Software Foundation; either version 2 of the License, or
    (at your option) any later version.

    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
    GNU General Public License for more details.

    You should have received a copy of the GNU General Public License
    along with this program; if not, see <https://www.gnu.org/licenses/>.
--}}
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
