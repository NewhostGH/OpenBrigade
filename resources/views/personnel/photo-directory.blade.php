@extends('layout.app')

@section('title', __('personnel.photo_directory').' | '.config('app.name'))

@section('content')
<x-ob-breadcrumb :items="[
    ['label' => vocab('personnel'), 'url' => route('personnel.index')],
    ['label' => __('personnel.photo_directory')],
]"/>

<div class="mx-3 mt-3">
    <form method="GET" action="{{ route('personnel.photo-directory') }}" class="d-flex gap-2 mb-3" role="search">
        <input type="search" name="q" value="{{ $search }}" class="form-control form-control-sm" style="max-width: 20rem"
               placeholder="{{ __('personnel.photo_directory_search') }}" aria-label="{{ __('personnel.photo_directory_search') }}">
        <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-search" aria-hidden="true"></i><span class="visually-hidden">{{ __('common.search') }}</span></button>
    </form>

    @if ($items->isEmpty())
        <p class="text-muted text-center py-5">{{ __('personnel.photo_directory_empty') }}</p>
    @else
        <div class="row g-2 mb-3">
            @foreach ($items as $p)
                <div class="col-6 col-sm-4 col-md-3 col-lg-2">
                    <a href="{{ route('personnel.show', $p->P_ID) }}" class="card text-center p-2 h-100 text-decoration-none text-body">
                        <img src="{{ $p->getAvatarUrl() }}" alt="" class="rounded-circle mb-2 mx-auto" width="72" height="72" style="object-fit: cover" loading="lazy">
                        <span class="fw-semibold small">{{ mb_strtoupper((string) $p->P_NOM) }}</span>
                        <span class="text-muted small">{{ $p->P_PRENOM }}</span>
                        @if ($p->section)
                            <span class="text-muted small">{{ $p->section->S_CODE }}</span>
                        @endif
                    </a>
                </div>
            @endforeach
        </div>
        {{ $items->links() }}
    @endif
</div>
@endsection
