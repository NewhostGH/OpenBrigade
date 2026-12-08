@extends('layout.app')

@section('title', 'Types de garde | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('admin.administration')], {{-- i18n-ignore --}}
    ['label' => 'Paramétrage', 'url' => route('admin.references')],
    ['label' => __('duty.title_types')],
]"/>

<div class="mx-3 mt-3">

    <x-ob-card class="mb-3" icon="shield-alt" body-class="table-responsive">
        <x-slot:title>{{ __('duty.title_types') }} ({{ $items->count() }})</x-slot:title>
        <x-slot:actions>
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#createModal">
                <i class="fas fa-plus me-1"></i> {{ __('duty.new_type') }}
            </button>
        </x-slot:actions>
        <table class="table table-sm table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width:32px;" class="text-center">#</th>
                    <th>{{ __('duty.col_name') }}</th>
                    <th style="width:80px;" class="text-center">{{ __('duty.col_day') }}</th>
                    <th style="width:80px;" class="text-center">{{ __('duty.col_night') }}</th>
                    <th style="width:120px;" class="text-center">{{ __('duty.col_persons_jn') }}</th>
                    <th style="width:100px;" class="text-center">{{ __('duty.col_vehicles') }}</th>
                    <th style="width:70px;" class="text-center">{{ __('duty.col_default') }}</th>
                    <th style="width:100px;"></th>
                </tr>
            </thead>
            <tbody>
            @forelse($items as $item)
                <tr>
                    <td class="text-center text-muted align-middle" style="font-size:var(--font-size-xs);">{{ $item->EQ_ORDER }}</td>
                    <td class="align-middle fw-semibold" style="font-size:var(--font-size-sm);">
                        {{ $item->EQ_NOM }}
                        @if($item->EQ_LIEU)
                            <div class="text-muted fw-normal" style="font-size:var(--font-size-xs);">
                                <i class="fas fa-map-marker-alt me-1"></i>{{ $item->EQ_LIEU }}
                            </div>
                        @endif
                    </td>
                    <td class="text-center align-middle">
                        @if($item->EQ_JOUR)
                            <i class="fas fa-sun text-warning" title="{{ __('duty.active_day') }}"></i>
                            <div class="text-muted" style="font-size:var(--font-size-xs);">
                                {{ substr($item->EQ_DEBUT1 ?? '', 0, 5) }}-{{ substr($item->EQ_FIN1 ?? '', 0, 5) }}
                            </div>
                        @else
                            <i class="fas fa-minus text-muted"></i>
                        @endif
                    </td>
                    <td class="text-center align-middle">
                        @if($item->EQ_NUIT)
                            <i class="fas fa-moon text-primary" title="{{ __('duty.active_night') }}"></i>
                            <div class="text-muted" style="font-size:var(--font-size-xs);">
                                {{ substr($item->EQ_DEBUT2 ?? '', 0, 5) }}-{{ substr($item->EQ_FIN2 ?? '', 0, 5) }}
                            </div>
                        @else
                            <i class="fas fa-minus text-muted"></i>
                        @endif
                    </td>
                    <td class="text-center align-middle" style="font-size:var(--font-size-sm);">
                        {{ $item->EQ_PERSONNEL1 ?? 0 }} / {{ $item->EQ_PERSONNEL2 ?? 0 }}
                    </td>
                    <td class="text-center align-middle">
                        @if($item->EQ_VEHICULES)
                            <i class="fas fa-check text-success"></i>
                        @else
                            <i class="fas fa-minus text-muted"></i>
                        @endif
                    </td>
                    <td class="text-center align-middle">
                        @if($item->EQ_DEFAULT)
                            <i class="fas fa-star text-warning" title="{{ __('duty.default_type') }}"></i>
                        @endif
                    </td>
                    <td class="text-end align-middle">
                        <button type="button" class="btn btn-sm btn-outline-secondary me-1"
                                data-bs-toggle="modal"
                                data-bs-target="#editModal{{ $item->EQ_ID }}"
                                title="{{ __('common.edit') }}">
                            <i class="fas fa-edit"></i>
                        </button>
                        <x-ob-delete-button :action="route('duty.types.destroy', $item->EQ_ID)" :confirm="__('duty.confirm_delete_type', ['name' => $item->EQ_NOM])"/>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center text-muted py-4">
                        {{ __('duty.empty_types') }}
                    </td>
                </tr>
            @endforelse
            </tbody>
        </table>
    </x-ob-card>
</div>

{{-- ── Create modal ──────────────────────────────────────────────────────────── --}}
<div class="modal fade" id="createModal" tabindex="-1" aria-labelledby="createModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('duty.types.store') }}">
                @csrf
                <div class="modal-header py-2">
                    <h6 class="modal-title" id="createModalLabel">
                        <i class="fas fa-plus me-1"></i> {{ __('duty.modal_create_title') }}
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    @include('duty.partials.type-form', ['item' => null, 'nextOrder' => $nextOrder])
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="fas fa-plus me-1"></i> {{ __('common.create') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- ── Edit modals ───────────────────────────────────────────────────────────── --}}
@foreach($items as $item)
<div class="modal fade" id="editModal{{ $item->EQ_ID }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content">
            <form method="POST" action="{{ route('duty.types.update', $item->EQ_ID) }}">
                @csrf @method('PATCH')
                <div class="modal-header py-2">
                    <h6 class="modal-title">
                        <i class="fas fa-edit me-1"></i> {{ __('duty.modal_edit_title', ['name' => $item->EQ_NOM]) }}
                    </h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    @include('duty.partials.type-form', ['item' => $item, 'nextOrder' => $nextOrder])
                </div>
                <div class="modal-footer py-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">{{ __('common.cancel') }}</button>
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="fas fa-save me-1"></i> {{ __('common.save') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endforeach

@endsection
