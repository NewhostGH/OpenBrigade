@extends('layout.app')

@section('title', __('admin.references.team.title') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('admin.administration')],
    ['label' => __('admin.references.title'), 'url' => route('admin.references')],
    ['label' => __('admin.references.team.title')],
]"/>

<div class="mx-3 mt-3">

    {{-- Add form --}}
    <x-ob-card class="mb-3" :title="__('admin.references.team.new_title')" icon="plus" body-class="p-3">
        <form method="POST" action="{{ route('admin.references.team.store') }}">
            @csrf
            <x-ob-form-errors class="mb-3"/>
            <div class="row g-2 align-items-end">
                <div class="col">
                    <label class="form-label form-label-sm">{{ __('admin.references.col_name') }} <span class="text-danger">*</span></label>
                    <input type="text" name="EQ_NOM" value="{{ old('EQ_NOM') }}"
                           class="form-control form-control-sm" maxlength="50" required
                           placeholder="{{ __('admin.references.team.ph_name') }}">
                </div>
                <div class="col-auto">
                    <label class="form-label form-label-sm">{{ __('admin.references.col_order') }}</label>
                    <input type="number" name="EQ_ORDER" value="{{ old('EQ_ORDER', 10) }}"
                           class="form-control form-control-sm" min="0" max="9999" style="width:80px;" required>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-sm btn-primary">
                        <i class="fas fa-plus me-1"></i>{{ __('common.add') }}
                    </button>
                </div>
            </div>
        </form>
    </x-ob-card>

    {{-- List --}}
    <x-ob-card :title="__('admin.references.team.list_title', ['count' => $teams->count()])" icon="users" body-class="table-responsive">
        <x-slot:actions>
            <a href="{{ route('admin.references.position') }}" class="btn btn-sm btn-light">
                <i class="fas fa-list me-1"></i> {{ __('admin.references.team.see_skills') }}
            </a>
        </x-slot:actions>
        <table class="table table-sm table-hover mb-0">
            <thead class="table-light">
                <tr>
                    <th style="width:50px;">#</th>
                    <th>{{ __('admin.references.col_name') }}</th>
                    <th class="text-center" style="width:110px;">{{ __('admin.references.team.col_skills') }}</th>
                    <th style="width:80px;">{{ __('admin.references.col_order') }}</th>
                    <th style="width:60px;"></th>
                </tr>
            </thead>
            <tbody>
            @forelse($teams as $team)
                <tr>
                    <td class="align-middle text-muted" style="font-size:var(--font-size-sm);">{{ $team->EQ_ID }}</td>
                    <td class="align-middle" style="font-size:var(--font-size-sm);">
                        <form method="POST" action="{{ route('admin.references.team.update', $team->EQ_ID) }}"
                              class="d-flex gap-2 align-items-center">
                            @csrf @method('PATCH')
                            <input type="text" name="EQ_NOM" value="{{ $team->EQ_NOM }}"
                                   class="form-control form-control-sm" maxlength="50" required style="min-width:200px;">
                            <input type="number" name="EQ_ORDER" value="{{ $team->EQ_ORDER }}"
                                   class="form-control form-control-sm" min="0" max="9999" style="width:70px;" required>
                            <button type="submit" class="btn btn-sm btn-outline-primary flex-shrink-0" title="{{ __('common.save') }}" aria-label="{{ __('common.save') }}">
                                <i class="fas fa-save"></i>
                            </button>
                        </form>
                    </td>
                    <td class="text-center align-middle">
                        <a href="{{ route('admin.references.position', ['eq' => $team->EQ_ID]) }}"
                           class="ob-badge ob-badge-int text-decoration-none">{{ $team->NB_POSTES }}</a>
                    </td>
                    <td class="align-middle text-muted" style="font-size:var(--font-size-sm);">{{ $team->EQ_ORDER }}</td>
                    <td class="align-middle text-end">
                        <x-ob-delete-button :action="route('admin.references.team.destroy', $team->EQ_ID)" :confirm="__('admin.references.team.delete_confirm', ['name' => $team->EQ_NOM])" :disabled="$team->NB_POSTES > 0"/>
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">{{ __('admin.references.team.empty') }}</td></tr>
            @endforelse
            </tbody>
        </table>
    </x-ob-card>
</div>

@endsection
