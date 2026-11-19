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

@section('title', __('message.compose_title') . ' | ' . config('app.name'))

@section('content')
<x-ob-breadcrumb :items="[['label' => __('message.compose_title')]]"/>

<form method="POST" action="{{ route('communication.compose.send') }}" class="mx-3 mt-3" id="composeForm"
      data-search-url="{{ route('communication.compose.search') }}"
      data-max-mail="{{ $limits['mail'] }}" data-max-sms="{{ $limits['sms'] }}" data-confirm-above="{{ $limits['confirm'] }}"
      data-confirm-mail="{{ __('message.compose_confirm_mail') }}" data-confirm-sms="{{ __('message.compose_confirm_sms') }}"
      data-too-many="{{ __('message.compose_too_many') }}" data-empty="{{ __('message.compose_empty') }}"
      data-no-email="{{ __('message.compose_no_email') }}" data-no-phone="{{ __('message.compose_no_phone') }}"
      data-no-result="{{ __('message.compose_no_result') }}" data-remove="{{ __('common.delete') }}"
      data-count-0="{{ trans_choice('message.compose_count', 0) }}" data-count-1="{{ trans_choice('message.compose_count', 1) }}"
      data-count-n="{{ trans_choice('message.compose_count', 2, ['count' => '__N__']) }}">
    @csrf

    @unless ($mailAllowed)
        <div class="alert alert-warning py-2" style="font-size:var(--font-size-sm);"><i class="fas fa-exclamation-triangle me-1"></i>{{ __('message.compose_mail_disabled') }}</div>
    @endunless

    <x-ob-form-errors />

    {{-- A spread of the yellow pages: boxed listings with a name cell and a banded cell. --}}
    <div class="ob-book">
        <section class="ob-book-page">
            <h2 class="ob-book-chapter"><span>01 -</span> {{ __('message.compose_chapter_to') }}</h2>

            <div class="ob-book-entry">
                <div class="ob-book-card-head">
                    <label class="ob-book-label" for="recipientSearch">{{ __('message.compose_recipients') }}</label>
                    <span class="ob-book-card-tag"><i class="fas fa-users" aria-hidden="true"></i> <span data-recipient-count></span>
                        <button type="button" class="btn btn-link btn-sm p-0" data-recipient-clear>{{ __('message.compose_clear') }}</button></span>
                </div>
                <div class="ob-book-card-body">
                    <div class="form-control d-flex flex-wrap gap-1 align-items-center position-relative" style="min-height:2.4rem;" data-recipient-box>
                        @foreach ($recipients as $r)
                            <span class="ob-badge ob-badge-int d-inline-flex align-items-center gap-1" data-recipient="{{ $r->P_ID }}"
                                  data-has-email="{{ $r->has_email ? 1 : 0 }}" data-has-phone="{{ $r->has_phone ? 1 : 0 }}">
                                <input type="hidden" name="recipients[]" value="{{ $r->P_ID }}">
                                {{ $r->label }}
                                @unless ($r->has_email)
                                    <i class="fas fa-exclamation-circle text-warning" title="{{ __('message.compose_no_email') }}"></i>
                                @endunless
                                <button type="button" class="btn-close" style="font-size:.55rem;" aria-label="{{ __('common.delete') }}" data-recipient-remove></button>
                            </span>
                        @endforeach
                        <input type="search" id="recipientSearch" class="border-0 flex-grow-1" style="outline:none; min-width:12rem;" autocomplete="off"
                               placeholder="{{ __('message.compose_search') }}">
                        <div class="dropdown-menu w-100" style="max-height:260px; overflow:auto; top:100%; left:0;" data-recipient-results></div>
                    </div>
                </div>
            </div>

            <div class="ob-book-entry">
                <div class="ob-book-card-head">
                    <span class="ob-book-label">{{ __('message.compose_mode') }}</span>
                    <span class="ob-book-card-tag"><i class="fas fa-paper-plane" aria-hidden="true"></i></span>
                </div>
                <div class="ob-book-card-body d-flex flex-wrap gap-3">
                    <div class="form-check form-check-inline mb-0">
                        <input class="form-check-input" type="radio" name="mode" id="modeMail" value="mail" @checked(old('mode', 'mail') === 'mail')>
                        <label class="form-check-label" for="modeMail"><i class="fas fa-envelope me-1" aria-hidden="true"></i>{{ __('message.compose_mode_mail') }}</label>
                    </div>
                    <div class="form-check form-check-inline mb-0">
                        <input class="form-check-input" type="radio" name="mode" id="modeSms" value="sms" @checked(old('mode') === 'sms') @disabled(! $canSms)>
                        <label class="form-check-label" for="modeSms"><i class="fas fa-sms me-1" aria-hidden="true"></i>{{ __('message.compose_mode_sms') }}</label>
                    </div>
                </div>
            </div>

            <p class="ob-book-note">{{ __('message.compose_limits', ['mail' => $limits['mail'], 'sms' => $limits['sms']]) }}</p>
            <footer class="ob-book-pagefoot"><span class="ob-book-folio">1</span><small>{{ config('app.name') }} · {{ now()->format('d/m/Y') }}</small></footer>
        </section>

        <section class="ob-book-page">
            <h2 class="ob-book-chapter"><span>02 -</span> {{ __('message.compose_chapter_content') }}</h2>

            <div data-mode-panel="mail">
                <div class="ob-book-entry">
                    <div class="ob-book-card-head">
                        <label class="ob-book-label" for="composeSubject">{{ __('message.compose_subject') }}</label>
                        <span class="ob-book-card-tag"><i class="fas fa-pen" aria-hidden="true"></i></span>
                    </div>
                    <div class="ob-book-card-body">
                        <input type="text" class="form-control form-control-sm" id="composeSubject" name="subject" maxlength="255" value="{{ old('subject', $subject) }}">
                    </div>
                </div>
                <div class="ob-book-entry">
                    <div class="ob-book-card-head">
                        <span class="ob-book-label">{{ __('message.compose_body') }}</span>
                        <span class="ob-book-card-tag"><i class="fas fa-envelope" aria-hidden="true"></i></span>
                    </div>
                    <div class="ob-book-card-body">
                        <x-ob-html-editor name="body_html" :value="old('body_html', $body)" :height="260" />
                        @include('communication._tags', ['class' => 'ob-book'])
                    </div>
                </div>
            </div>

            @if ($canSms)
                <div data-mode-panel="sms" class="d-none ob-book-entry">
                    <div class="ob-book-card-head">
                        <label class="ob-book-label" for="smsText">{{ __('message.compose_sms_text') }}</label>
                        <span class="ob-book-card-tag"><i class="fas fa-sms" aria-hidden="true"></i> <span data-sms-count>0</span> / {{ $limits['smsChars'] }}</span>
                    </div>
                    <div class="ob-book-card-body">
                        <textarea class="form-control" id="smsText" name="sms_text" rows="4" maxlength="{{ $limits['smsChars'] }}">{{ old('sms_text') }}</textarea>
                        <div class="ob-book-note"><i class="fas fa-coins me-1" aria-hidden="true"></i>{{ __('message.compose_sms_cost') }}</div>
                    </div>
                </div>
            @endif

            <div class="ob-book-foot">
                <button type="submit" class="btn ob-book-send"><i class="fas fa-paper-plane me-1" aria-hidden="true"></i>{{ __('message.compose_send') }}</button>
            </div>
            <footer class="ob-book-pagefoot"><span class="ob-book-folio">2</span><small>{{ config('app.name') }} · {{ now()->format('d/m/Y') }}</small></footer>
        </section>
    </div>
</form>
@endsection

@push('scripts')
<script type="module" src="{{ Vite::asset('resources/js/ob-notification-editor.js') }}"></script>
<script type="module" src="{{ Vite::asset('resources/js/ob-message-compose.js') }}"></script>
@endpush
