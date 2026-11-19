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
@extends('layout.app')

@section('title', __('convention.templates.title') . ' | ' . config('app.name'))

@section('content')
<x-ob-breadcrumb :items="[
    ['label' => __('admin.administration')], {{-- i18n-ignore --}}
    ['label' => __('admin.references.title')],
]"/>

@include('admin.document-templates._tabs', ['active' => 'conventions'])

<div class="mx-3 mt-3">
    <x-ob-card :title="__('convention.templates.title')" icon="file-signature">
        <x-slot:actions>
            <form method="GET" action="{{ route('admin.document-templates.index') }}" class="d-flex align-items-center gap-2">
                <label for="dmSection" class="small text-muted mb-0">{{ __('document_model.section') }}</label>
                <select id="dmSection" name="section" class="form-select form-select-sm" onchange="this.form.submit()">
                    @foreach ($sections as $s)
                        <option value="{{ $s->S_ID }}" @selected($section === (int) $s->S_ID)>{{ str_repeat("\u{00A0}\u{00A0}\u{00A0}", $s->depth) }}{{ $s->depth > 0 ? '└ ' : '' }}{{ $s->S_CODE }} · {{ $s->S_DESCRIPTION }}</option>
                    @endforeach
                </select>
            </form>
        </x-slot:actions>
        <p class="text-muted" style="font-size:var(--font-size-sm);">{{ __('document_model.intro') }}</p>
        <table class="table table-sm table-hover align-middle mb-0" style="font-size:var(--font-size-sm);">
            <thead class="table-light">
                <tr>
                    <th>{{ __('convention.templates.col_name') }}</th>
                    <th>{{ __('document_model.col_source') }}</th>
                    <th>{{ __('convention.templates.col_updated') }}</th>
                    <th><span class="visually-hidden">{{ __('common.actions') }}</span></th>
                </tr>
            </thead>
            <tbody>
                @foreach ($rows as $r)
                    <tr>
                        <td class="fw-semibold">{{ $r->label }}</td>
                        <td>
                            @if ($r->own)
                                <span class="badge text-bg-primary">{{ __('document_model.source_own') }}</span>
                            @elseif ($r->from !== null)
                                {{ __('document_model.source_inherited', ['from' => $sectionNames[$r->from] ?? $r->from]) }}
                            @else
                                <span class="text-muted">{{ __('document_model.source_default') }}</span>
                            @endif
                        </td>
                        <td class="text-nowrap">{{ ($r->model->updated_at ?? null) ? \Carbon\Carbon::parse($r->model->updated_at)->format('d/m/Y H:i') : '' }}</td>
                        <td class="text-end text-nowrap">
                            <a href="{{ route('admin.document-templates.preview', [$r->type, 'section' => $section]) }}" target="_blank" rel="noopener" class="btn btn-sm btn-light" title="{{ __('document_model.preview') }}" aria-label="{{ __('document_model.preview') }}"><i class="fas fa-file-pdf" aria-hidden="true"></i></a>
                            <a href="{{ route('admin.document-templates.index', ['section' => $section, 'modal' => 'edit', 'item' => $r->type]) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-pen me-1" aria-hidden="true"></i>{{ __('convention.templates.edit') }}</a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </x-ob-card>
</div>
@endsection
