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

@section('title', __('message.alert_title') . ' | ' . config('app.name'))

@section('content')
<x-ob-breadcrumb :items="[['label' => __('message.alert_title')]]"/>

<form method="POST" action="{{ route('communication.alert.send') }}" class="mx-3 mt-3" id="alertForm"
      data-count-url="{{ route('communication.alert.count') }}"
      data-count-0="{{ trans_choice('message.alert_count', 0) }}" data-count-1="{{ trans_choice('message.alert_count', 1) }}"
      data-count-n="{{ trans_choice('message.alert_count', 2, ['count' => '__N__']) }}"
      data-confirm-mail="{{ __('message.compose_confirm_mail') }}" data-confirm-sms="{{ __('message.compose_confirm_sms') }}"
      data-empty="{{ __('message.alert_nobody') }}">
    @csrf

    @unless ($mailAllowed)
        <div class="alert alert-warning py-2" style="font-size:var(--font-size-sm);"><i class="fas fa-exclamation-triangle me-1"></i>{{ __('message.compose_mail_disabled') }}</div>
    @endunless

    <div class="ob-sign">
        <header class="ob-sign-head">
            <span class="ob-sign-icon"><i class="fas fa-triangle-exclamation" aria-hidden="true"></i></span>
            <span class="ob-sign-title">{{ __('message.alert_kicker') }}</span>
        </header>
        <div class="ob-sign-stripe" aria-hidden="true"></div>
        <div class="ob-sign-body">
        <p class="ob-sign-note">{{ __('message.alert_hint') }}</p>
        <x-ob-form-errors />

        <div class="ob-sign-entry"><div class="row g-3 align-items-end">
            <div class="col-md-5">
                <label class="ob-sign-label" for="alertSection">{{ __('message.alert_section') }}</label>
                <select class="form-select form-select-sm" id="alertSection" name="section" data-alert-filter>
                    @foreach ($sections as $s)
                        <option value="{{ $s['S_ID'] }}" @selected($s['S_ID'] === $section)>{{ str_repeat('· ', $s['depth']) }}{{ $s['label'] }}</option>
                    @endforeach
                </select>
            </div>
            @if ($competences->isNotEmpty())
                <div class="col-md-3">
                    <label class="ob-sign-label" for="alertCompetence">{{ __('message.alert_competence') }}</label>
                    <select class="form-select form-select-sm" id="alertCompetence" name="competence" data-alert-filter
                            title="{{ __('message.alert_competence_hint') }}">
                        <option value="">{{ __('message.alert_competence_all') }}</option>
                        @foreach ($competences as $family => $postes)
                            <optgroup label="{{ $family }}">
                                @foreach ($postes as $p)
                                    <option value="{{ $p->PS_ID }}" @selected((int) old('competence') === (int) $p->PS_ID)>{{ $p->DESCRIPTION }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
            @endif
            @if ($dates->isNotEmpty())
                <div class="col-md-2">
                    <label class="ob-sign-label" for="alertDate">{{ __('message.alert_date') }}</label>
                    <select class="form-select form-select-sm" id="alertDate" name="date" data-alert-filter>
                        <option value="">{{ __('message.alert_date_all') }}</option>
                        @foreach ($dates as $d)
                            <option value="{{ $d->format('Y-m-d') }}" @selected(old('date') === $d->format('Y-m-d'))>{{ $d->translatedFormat('D j M') }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div class="col-md-2">
                <span class="ob-badge ob-badge-int" style="font-size:var(--font-size-sm);" data-alert-count data-value="{{ $count }}">
                    <i class="fas fa-users me-1"></i>{{ trans_choice('message.alert_count', $count, ['count' => $count]) }}
                </span>
            </div>
        </div></div>

        <div class="ob-sign-entry d-flex gap-3 align-items-center">
            <span class="ob-sign-label mb-0">{{ __('message.compose_mode') }}</span>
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
            <div class="ob-sign-entry">
                <label class="ob-sign-label" for="alertSubject">{{ __('message.compose_subject') }}</label>
                <input type="text" class="form-control form-control-sm" id="alertSubject" name="subject" maxlength="255" value="{{ old('subject') }}">
            </div>
            <div class="ob-sign-entry">
                <span class="ob-sign-label">{{ __('message.compose_body') }}</span>
                <x-ob-html-editor name="body_html" :value="old('body_html', $body)" :height="240" />
                @include('communication._tags', ['class' => 'ob-sign'])
            </div>
        </div>

        @if ($canSms)
            <div data-mode-panel="sms" class="d-none ob-sign-entry">
                <div class="d-flex justify-content-between">
                    <label class="ob-sign-label" for="smsText">{{ __('message.compose_sms_text') }}</label>
                    <span class="text-muted" style="font-size:var(--font-size-sm);"><span data-sms-count>0</span> / {{ $smsChars }} {{ __('message.compose_sms_chars') }}</span>
                </div>
                <textarea class="form-control" id="smsText" name="sms_text" rows="4" maxlength="{{ $smsChars }}">{{ old('sms_text') }}</textarea>
                <div class="form-text text-warning"><i class="fas fa-coins me-1"></i>{{ __('message.compose_sms_cost') }}</div>
            </div>
        @endif

        <div class="ob-sign-foot">
            <button type="submit" class="btn ob-sign-send"><i class="fas fa-paper-plane me-1"></i>{{ __('message.compose_send') }}</button>
        </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script type="module" src="{{ Vite::asset('resources/js/ob-notification-editor.js') }}"></script>
<script type="module" src="{{ Vite::asset('resources/js/ob-alert.js') }}"></script>
@endpush
