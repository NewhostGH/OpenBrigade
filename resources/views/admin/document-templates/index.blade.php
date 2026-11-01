@extends('layout.app')

@section('title', __('convention.templates.title') . ' | ' . config('app.name'))

@section('content')
<x-ob-breadcrumb :items="[
    ['label' => __('admin.administration')], {{-- i18n-ignore --}}
    ['label' => __('convention.templates.title')],
]"/>

@include('admin.document-templates._tabs', ['active' => 'conventions'])

<div class="mx-3 mt-3">
    <x-ob-card :title="__('convention.templates.title')" icon="file-signature">
        <p class="text-muted" style="font-size:var(--font-size-sm);">{{ __('convention.templates.intro') }}</p>
        <table class="table table-sm table-hover align-middle mb-0" style="font-size:var(--font-size-sm);">
            <thead class="table-light">
                <tr>
                    <th>{{ __('convention.templates.col_name') }}</th>
                    <th>{{ __('convention.templates.col_updated') }}</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($templates as $t)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $t->name }}</div>
                            <div class="text-muted" style="font-size:var(--font-size-xs);">{{ __('convention.templates.used_for.'.$t->key) }}</div>
                        </td>
                        <td class="text-nowrap">{{ $t->updated_at ? \Carbon\Carbon::parse($t->updated_at)->format('d/m/Y H:i') : '' }}</td>
                        <td class="text-end">
                            <a href="{{ route('admin.document-templates.edit', $t->key) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-pen me-1"></i>{{ __('convention.templates.edit') }}</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-ob-card>
</div>
@endsection
