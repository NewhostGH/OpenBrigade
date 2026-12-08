@extends('layout.app')

@section('title', __('admin.references.custom_field.title') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('admin.administration')],
    ['label' => __('admin.references.title'), 'url' => route('admin.references')],
    ['label' => __('admin.references.custom_field.title')],
]"/>

<div class="mx-3 mt-3">

    <p class="text-muted small mb-3">{{ __('admin.references.custom_field.intro') }}</p>

    {{-- Add form --}}
    <x-ob-card class="mb-3" :title="__('admin.references.custom_field.new_title')" icon="plus" body-class="p-3">
        <form method="POST" action="{{ route('admin.references.custom-field.store') }}">
            @csrf
            <x-ob-form-errors class="mb-3"/>
            @include('admin.references.partials.custom-field-form', ['field' => null])
        </form>
    </x-ob-card>

    {{-- List; each row opens its own edit form below it --}}
    <x-ob-card :title="__('admin.references.custom_field.list_title', ['count' => $items->count()])" icon="list-alt" body-class="table-responsive">
        <table class="table table-sm table-hover mb-0 align-middle small">
            <thead class="table-light">
                <tr>
                    <th class="text-center">{{ __('admin.references.custom_field.col_order') }}</th>
                    <th>{{ __('admin.references.custom_field.col_entity') }}</th>
                    <th>{{ __('admin.references.custom_field.col_title') }}</th>
                    <th>{{ __('admin.references.custom_field.col_type') }}</th>
                    <th>{{ __('admin.references.custom_field.col_options') }}</th>
                    <th>{{ __('admin.references.custom_field.col_usage') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            @forelse ($items as $item)
                <tr>
                    <td class="text-center text-muted">{{ $item->CF_ORDER }}</td>
                    <td>{{ $entities[$item->CF_ENTITY] ?? $item->CF_ENTITY }}</td>
                    <td>
                        <span class="fw-semibold">{{ $item->CF_TITLE }}</span>
                        @if ($item->CF_COMMENT)
                            <div class="text-muted">{{ $item->CF_COMMENT }}</div>
                        @endif
                    </td>
                    <td>{{ __('admin.references.custom_field.type_'.$item->CF_TYPE) }}</td>
                    <td>
                        @if (! $item->CF_USER_VISIBLE)
                            <span class="ob-badge ob-badge-bloqued">{{ __('admin.references.custom_field.badge_hidden') }}</span>
                        @elseif (! $item->CF_USER_MODIFIABLE)
                            <span class="ob-badge ob-badge-int">{{ __('admin.references.custom_field.badge_readonly') }}</span>
                        @else
                            <span class="ob-badge ob-badge-actif">{{ __('admin.references.custom_field.badge_editable') }}</span>
                        @endif
                        @if ($item->CF_NUMERIC)
                            <span class="ob-badge ob-badge-int">{{ __('admin.references.custom_field.badge_numeric') }}</span>
                        @endif
                        @if ($item->CF_TYPE !== 'checkbox' && $item->CF_MAXLENGTH > 0)
                            <span class="text-muted ms-1">{{ __('admin.references.custom_field.badge_max', ['n' => $item->CF_MAXLENGTH]) }}</span>
                        @endif
                    </td>
                    <td class="text-muted">{{ __('admin.references.custom_field.usage', ['count' => $item->nb_used]) }}</td>
                    <td class="text-end text-nowrap">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="collapse"
                                data-bs-target="#cf-edit-{{ $item->CF_ID }}" aria-expanded="false"
                                title="{{ __('admin.references.custom_field.edit') }}" aria-label="{{ __('admin.references.custom_field.edit') }}">
                            <i class="fas fa-pen"></i>
                        </button>
                        <x-ob-delete-button :action="route('admin.references.custom-field.destroy', $item->CF_ID)"
                            :confirm="__('admin.references.custom_field.delete_confirm', ['name' => $item->CF_TITLE, 'count' => $item->nb_used])"/>
                    </td>
                </tr>
                <tr class="collapse" id="cf-edit-{{ $item->CF_ID }}">
                    <td colspan="7" class="ob-inset p-3">
                        <form method="POST" action="{{ route('admin.references.custom-field.update', $item->CF_ID) }}">
                            @csrf @method('PATCH')
                            @include('admin.references.partials.custom-field-form', ['field' => $item])
                        </form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted py-4">{{ __('admin.references.custom_field.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </x-ob-card>
</div>

@endsection
