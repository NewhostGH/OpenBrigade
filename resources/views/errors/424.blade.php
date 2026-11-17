@extends(\App\Support\ErrorPage::layout(424))

@section('title', \App\Support\ErrorPage::meta(424)['title'].' · '.config('app.name'))

@section('content')
    @include('errors.partials.content', ['code' => 424])
@endsection
