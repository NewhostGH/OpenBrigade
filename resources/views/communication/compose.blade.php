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

    <x-ob-card :title="__('message.compose_title')" icon="paper-plane">
        @if ($canSms)
            <x-slot:actions>
                <a href="{{ route('communication.sms-history') }}" class="btn btn-sm btn-light"><i class="fas fa-history me-1"></i>{{ __('message.compose_sms_history') }}</a>
            </x-slot:actions>
        @endif

        <x-ob-form-errors />

        <div class="mb-3">
            <div class="d-flex justify-content-between">
                <label class="form-label" for="recipientSearch">{{ __('message.compose_recipients') }} <span class="text-muted" data-recipient-count></span></label>
                <button type="button" class="btn btn-link btn-sm p-0" data-recipient-clear>{{ __('message.compose_clear') }}</button>
            </div>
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
            <div class="form-text">{{ __('message.compose_limits', ['mail' => $limits['mail'], 'sms' => $limits['sms']]) }}</div>
        </div>

        <div class="mb-3 d-flex gap-3 align-items-center">
            <span class="form-label mb-0">{{ __('message.compose_mode') }}</span>
            <div class="form-check form-check-inline mb-0">
                <input class="form-check-input" type="radio" name="mode" id="modeMail" value="mail" @checked(old('mode', 'mail') === 'mail')>
                <label class="form-check-label" for="modeMail"><i class="fas fa-envelope me-1"></i>{{ __('message.compose_mode_mail') }}</label>
            </div>
            <div class="form-check form-check-inline mb-0">
                <input class="form-check-input" type="radio" name="mode" id="modeSms" value="sms" @checked(old('mode') === 'sms') @disabled(! $canSms)>
                <label class="form-check-label" for="modeSms"><i class="fas fa-sms me-1"></i>{{ __('message.compose_mode_sms') }}</label>
            </div>
        </div>

        <div data-mode-panel="mail">
            <div class="mb-3">
                <label class="form-label" for="composeSubject">{{ __('message.compose_subject') }}</label>
                <input type="text" class="form-control form-control-sm" id="composeSubject" name="subject" maxlength="255" value="{{ old('subject', $subject) }}">
            </div>
            <span class="form-label d-block">{{ __('message.compose_body') }}</span>
            <x-ob-html-editor name="body_html" :value="old('body_html', $body)" :height="260" />
            <div class="form-text">{{ __('message.compose_tags_hint') }}</div>
        </div>

        @if ($canSms)
            <div data-mode-panel="sms" class="d-none">
                <div class="d-flex justify-content-between">
                    <label class="form-label" for="smsText">{{ __('message.compose_sms_text') }}</label>
                    <span class="text-muted" style="font-size:var(--font-size-sm);"><span data-sms-count>0</span> / {{ $limits['smsChars'] }} {{ __('message.compose_sms_chars') }}</span>
                </div>
                <textarea class="form-control" id="smsText" name="sms_text" rows="4" maxlength="{{ $limits['smsChars'] }}">{{ old('sms_text') }}</textarea>
                <div class="form-text text-warning"><i class="fas fa-coins me-1"></i>{{ __('message.compose_sms_cost') }}</div>
            </div>
        @endif

        <div class="text-end mt-3">
            <button type="submit" class="btn btn-sm btn-success"><i class="fas fa-paper-plane me-1"></i>{{ __('message.compose_send') }}</button>
        </div>
    </x-ob-card>
</form>
@endsection

@push('scripts')
<script type="module" src="{{ Vite::asset('resources/js/ob-notification-editor.js') }}"></script>
<script type="module" src="{{ Vite::asset('resources/js/ob-message-compose.js') }}"></script>
@endpush
