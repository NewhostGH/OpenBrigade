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
        <div class="ob-idbadges">
            @foreach ($items as $p)
                <a href="{{ route('personnel.show', $p->P_ID) }}" class="ob-idbadge">
                    <img src="{{ $p->getAvatarUrl() }}" alt="{{ trim($p->P_PRENOM.' '.mb_strtoupper((string) $p->P_NOM)) }}" width="112" height="112" loading="lazy">
                    <span class="ob-idbadge-name">{{ $p->P_PRENOM }} {{ mb_strtoupper((string) $p->P_NOM) }}</span>
                    @if ($p->section)
                        <span class="ob-idbadge-meta">{{ $p->section->S_CODE }}</span>
                    @endif
                    @if ($p->groupe?->GP_DESCRIPTION)
                        <span class="ob-idbadge-meta">{{ $p->groupe->GP_DESCRIPTION }}</span>
                    @endif
                </a>
            @endforeach
        </div>
        {{ $items->links() }}
    @endif
</div>
@endsection
