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

@section('title', ($message ? __('message.board_edit') : __('message.board_new_' . $kind)) . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[
    ['label' => __('message.breadcrumb'), 'url' => route('news.index', ['tab' => \App\Http\Controllers\MessageController::tabOf($kind)])],
    ['label' => $message ? __('message.board_edit') : __('message.board_new_' . $kind)],
]"/>

<div class="mx-3 mt-3">
    <x-ob-card :title="$message ? __('message.board_edit') : __('message.board_new_' . $kind)" icon="{{ $kind === 'consigne' ? 'clipboard-list' : 'newspaper' }}" body-class="p-3">
        @if (! $message && $sections === [])
            <p class="text-muted mb-0">{{ __('message.board_no_section') }}</p>
        @else
            <form method="POST" enctype="multipart/form-data" action="{{ $message ? route('message.update', $message->M_ID) : route('message.store') }}">
                @csrf
                @if ($message) @method('PUT') @endif
                <x-ob-form-errors class="mb-3"/>
                <div class="row g-3">
                    @if (! $message)
                        <div class="col-md-4">
                            <label class="form-label form-label-sm" for="mkind">{{ __('message.board_kind') }}</label>
                            <select id="mkind" name="kind" class="form-select form-select-sm" onchange="location.href='{{ route('news.index', ['modal' => 'add']) }}&kind=' + this.value">
                                @foreach ($kinds as $k)
                                    <option value="{{ $k }}" @selected($k === $kind)>{{ __('message.board_kind_' . $k) }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-8">
                            <label class="form-label form-label-sm" for="msection">{{ __('message.board_section') }}</label>
                            <select id="msection" name="section" class="form-select form-select-sm" required>
                                @foreach ($sections as $s)
                                    <option value="{{ $s['S_ID'] }}" @selected((int) old('section', auth()->user()->P_SECTION) === (int) $s['S_ID'])>{{ str_repeat('  ', (int) $s['depth']) }}{{ $s['S_CODE'] }}{{ ! empty($s['S_DESCRIPTION']) ? \App\Support\Typography::dash() . $s['S_DESCRIPTION'] : '' }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif
                    <div class="col-md-8">
                        <label class="form-label form-label-sm" for="mtitle">{{ __('message.board_title') }} <span class="text-danger">*</span></label>
                        <input id="mtitle" type="text" name="title" maxlength="50" required class="form-control form-control-sm" value="{{ old('title', $message->M_OBJET ?? '') }}">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label form-label-sm" for="mtype">{{ __('message.board_type') }}</label>
                        <select id="mtype" name="type" class="form-select form-select-sm">
                            @foreach ($types as $t)
                                <option value="{{ $t->TM_ID }}" @selected((int) old('type', $message->TM_ID ?? 0) === (int) $t->TM_ID)>{{ ucfirst($t->TM_LIBELLE) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label form-label-sm" for="mtext">{{ __('message.board_text') }} <span class="text-danger">*</span></label>
                        <textarea id="mtext" name="text" rows="8" maxlength="1500" required class="form-control form-control-sm">{{ old('text', $text) }}</textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label form-label-sm" for="mduration">{{ __('message.board_duration') }}</label>
                        <div class="input-group input-group-sm">
                            <input id="mduration" type="number" name="duration" min="0" max="3650" class="form-control" value="{{ old('duration', $message->M_DUREE ?? 7) }}">
                            <span class="input-group-text">{{ __('message.board_duration_days') }}</span>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label form-label-sm" for="mfile">{{ __('message.board_file') }}</label>
                        <input id="mfile" type="file" name="file" class="form-control form-control-sm">
                        @if ($message && $message->M_FILE)
                            <div class="form-check mt-1" style="font-size:var(--font-size-xs);">
                                <input class="form-check-input" type="checkbox" name="remove_file" value="1" id="mremove">
                                <label class="form-check-label" for="mremove">{{ __('message.board_file_current', ['name' => $message->M_FILE]) }} · {{ __('message.board_file_remove') }}</label>
                            </div>
                        @endif
                    </div>
                    @if (! $message)
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="notify" value="1" id="mnotify" @checked(old('notify'))>
                                <label class="form-check-label" for="mnotify">{{ __('message.board_notify') }}</label>
                            </div>
                            <div class="form-text">{{ __('message.board_notify_hint') }}</div>
                        </div>
                    @endif
                </div>
                <div class="d-flex justify-content-end gap-2 mt-3">
                    <a href="{{ route('news.index', ['tab' => \App\Http\Controllers\MessageController::tabOf($kind)]) }}" class="btn btn-sm btn-outline-secondary">{{ __('common.cancel') }}</a>
                    <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-save me-1"></i>{{ __('common.save') }}</button>
                </div>
            </form>
        @endif
    </x-ob-card>
</div>

@endsection
