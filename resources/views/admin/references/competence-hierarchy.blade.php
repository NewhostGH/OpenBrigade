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

@section('title', __('admin.references.competence_hierarchy.title') . ' | ' . config('app.name'))

@section('content')

@php
    $ct = 'admin.references.competence_hierarchy.';
    $yesNo = ['oui' => [__('list_search.yes'), 'ob-badge-pres'], 'non' => [__('list_search.no'), 'ob-badge-archive']];
@endphp


<x-ob-ref-crud id="chTable"
    :title="__($ct.'title')"
    :parent="[['label' => __('admin.administration')], ['label' => __('admin.references.title'), 'url' => route('admin.references')]]"
    :rows="$hierarchies"
    :columns="[
        ['key' => 'code', 'label' => __('admin.references.col_code'), 'type' => 'text', 'value' => fn ($h) => $h->PH_CODE],
        ['key' => 'name', 'label' => __('admin.references.col_description'), 'type' => 'text', 'value' => fn ($h) => $h->PH_NAME],
        ['key' => 'hide', 'label' => __($ct.'cb_hide'), 'type' => 'badge', 'value' => fn ($h) => $h->PH_HIDE_LOWER ? 'oui' : 'non', 'badgeMap' => $yesNo],
        ['key' => 'expiry', 'label' => __($ct.'cb_expiry'), 'type' => 'badge', 'value' => fn ($h) => $h->PH_UPDATE_LOWER_EXPIRY ? 'oui' : 'non', 'badgeMap' => $yesNo],
        ['key' => 'mandatory', 'label' => __($ct.'cb_mandatory'), 'type' => 'badge', 'value' => fn ($h) => $h->PH_UPDATE_MANDATORY ? 'oui' : 'non', 'badgeMap' => $yesNo],
        ['key' => 'members', 'label' => __($ct.'col_competences'), 'type' => 'text', 'value' => fn ($h) => ($members[$h->PH_CODE] ?? collect())->pluck('TYPE')->implode(', ')],
    ]"
    :fields="[
        ['name' => 'PH_CODE', 'label' => __($ct.'form_code'), 'maxlength' => 12, 'required' => true, 'create_only' => true, 'placeholder' => __($ct.'ph_code'), 'help' => __('admin.references.code_pattern_title')],
        ['name' => 'PH_NAME', 'label' => __($ct.'form_name'), 'maxlength' => 60, 'required' => true, 'placeholder' => __($ct.'ph_name')],
        ['name' => 'PH_HIDE_LOWER', 'label' => __($ct.'cb_hide'), 'type' => 'checkbox', 'default' => true],
        ['name' => 'PH_UPDATE_LOWER_EXPIRY', 'label' => __($ct.'cb_expiry'), 'type' => 'checkbox', 'default' => true],
        ['name' => 'PH_UPDATE_MANDATORY', 'label' => __($ct.'cb_mandatory'), 'type' => 'checkbox'],
    ]"
    :store-url="route('admin.references.competence-hierarchy.store')"
    :update-url="fn ($h) => route('admin.references.competence-hierarchy.update', $h->PH_CODE)"
    :destroy-url="fn ($h) => route('admin.references.competence-hierarchy.destroy', $h->PH_CODE)"
    :values="fn ($h) => ['PH_NAME' => $h->PH_NAME, 'PH_HIDE_LOWER' => (int) $h->PH_HIDE_LOWER, 'PH_UPDATE_LOWER_EXPIRY' => (int) $h->PH_UPDATE_LOWER_EXPIRY, 'PH_UPDATE_MANDATORY' => (int) $h->PH_UPDATE_MANDATORY]"
    :edit-link="['label' => __($ct.'col_competences'), 'icon' => 'id-badge', 'target' => fn ($h) => '#members-'.$h->PH_CODE]"
    :confirm="fn ($h) => __($ct.'delete_confirm', ['code' => $h->PH_CODE])"
    :labels="['new' => __($ct.'new_title'), 'empty' => __($ct.'empty')]"/>

{{-- The competences of each hierarchy: chips to remove, one line to add. --}}
@foreach($hierarchies as $h)
    @php $rows = $members[$h->PH_CODE] ?? collect(); @endphp
    <div class="modal fade" id="members-{{ $h->PH_CODE }}" tabindex="-1" aria-hidden="true" data-ob-url="modal=view-members&item={{ $h->PH_CODE }}">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title"><i class="fas fa-id-badge me-2" aria-hidden="true"></i>{{ __($ct.'col_competences') }} · {{ $h->PH_CODE }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button>
                </div>
                <div class="modal-body">
                    <div class="d-flex flex-wrap gap-1 mb-3">
                        @forelse($rows as $m)
                            <form method="POST" action="{{ route('admin.references.competence-hierarchy.member.remove', [$h->PH_CODE, $m->PS_ID]) }}"
                                  class="ob-badge ob-badge-int d-inline-flex align-items-center gap-1 m-0" title="{{ $m->DESCRIPTION }}"
                                  data-confirm="{{ __($ct.'member_remove_confirm') }}">
                                @csrf @method('DELETE')
                                <span class="text-muted">{{ __($ct.'member_level_short') }}{{ $m->PH_LEVEL }}</span>
                                <span>{{ $m->TYPE }}</span>
                                <button type="submit" class="btn-close btn-close-white" style="font-size:0.5rem;line-height:1;" aria-label="{{ __('common.delete') }} {{ $m->TYPE }}"></button>
                            </form>
                        @empty
                            <span class="text-muted">{{ __($ct.'members_none') }}</span>
                        @endforelse
                    </div>
                    @if($available->isNotEmpty())
                        <form method="POST" action="{{ route('admin.references.competence-hierarchy.member.add', $h->PH_CODE) }}" class="d-flex gap-1 align-items-center">
                            @csrf
                            <select name="PS_ID" class="form-select form-select-sm" required aria-label="{{ __($ct.'member_choose') }}">
                                <option value="">{{ __($ct.'member_choose') }}</option>
                                @foreach($available->groupBy('EQ_NOM') as $team => $items)
                                    <optgroup label="{{ $team }}">
                                        @foreach($items as $p)
                                            <option value="{{ $p->PS_ID }}">{{ $p->TYPE }} - {{ $p->DESCRIPTION }}</option>
                                        @endforeach
                                    </optgroup>
                                @endforeach
                            </select>
                            <input type="number" name="PH_LEVEL" value="1" min="1" max="99" required class="form-control form-control-sm" style="width:72px;"
                                   title="{{ __($ct.'member_level') }}" aria-label="{{ __($ct.'member_level') }}">
                            <button type="submit" class="btn btn-sm btn-primary" title="{{ __('common.add') }}" aria-label="{{ __('common.add') }}"><i class="fas fa-plus" aria-hidden="true"></i></button>
                        </form>
                    @else
                        <span class="text-muted">{{ __($ct.'all_assigned') }}</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endforeach

@endsection
