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

@section('title', __('chat.title') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[['label' => __('chat.title')]]"/>

<div class="ob-tome mx-3 mt-3" data-chat
     data-url="{{ route('chat.messages') }}" data-post="{{ route('chat.store') }}"
     data-rooms-url="{{ route('chat.rooms') }}" data-search-url="{{ route('chat.search') }}"
     data-delete="{{ $canDelete ? route('chat.destroy', 0) : '' }}"
     data-rooms="{{ json_encode($rooms) }}" data-room="{{ request('room') }}"
     data-general="{{ __('chat.general') }}" data-sections="{{ __('chat.sections') }}" data-direct-title="{{ __('chat.direct') }}" data-online-count="{{ __('chat.online_count') }}"
     data-empty="{{ __('chat.empty') }}" data-no-direct="{{ __('chat.no_direct') }}" data-no-result="{{ __('chat.search_none') }}"
     data-confirm="{{ __('chat.delete_confirm') }}" data-error="{{ __('chat.error') }}">
    <div class="ob-tome-cover">
        <div class="ob-tome-block">
            <header class="ob-tome-bar">
                <button type="button" class="ob-tome-back" data-chat-back hidden>
                    <i class="fas fa-arrow-left" aria-hidden="true"></i> {{ __('chat.back') }}
                </button>
                <span class="ob-tome-online" data-chat-online hidden></span>
            </header>

            {{-- Summary: contents on the left page, a new conversation on the right page. --}}
            <div class="ob-tome-spread" data-view="summary">
                <section class="ob-tome-page" aria-labelledby="chatToc">
                    <h2 id="chatToc" class="ob-tome-heading">{{ __('chat.toc') }}</h2>
                    <div data-chat-toc></div>
                </section>
                <section class="ob-tome-page" aria-labelledby="chatNew">
                    <h2 id="chatNew" class="ob-tome-heading">{{ __('chat.new') }}</h2>
                    <label class="visually-hidden" for="chatSearch">{{ __('chat.search_label') }}</label>
                    <input id="chatSearch" type="search" class="ob-diary-input" autocomplete="off" data-chat-search placeholder="{{ __('chat.search_placeholder') }}">
                    <div data-chat-results></div>
                </section>
            </div>

            {{-- A conversation: my words on the left page, the answers on the right page. --}}
            <div class="ob-tome-spread ob-tome-room" data-view="room" hidden>
                <div class="ob-tome-heads">
                    <h2 class="ob-tome-heading">{{ __('chat.mine') }}</h2>
                    <h2 class="ob-tome-heading" data-chat-peer></h2>
                </div>
                <div class="ob-chat-log ob-diary" data-chat-log role="log" aria-live="polite"></div>
                <form class="ob-diary-form" id="chatForm" data-chat-form>
                    <label class="visually-hidden" for="chatText">{{ __('chat.placeholder') }}</label>
                    <textarea id="chatText" rows="2" maxlength="{{ \App\Services\ChatService::MAX }}" required class="ob-diary-input ob-diary-compose" placeholder="{{ __('chat.placeholder') }}"></textarea>
                </form>
                <div class="ob-diary-foot">
                    <div class="ob-diary-send-row">
                        <span class="ob-diary-count" data-chat-count data-max="{{ \App\Services\ChatService::MAX }}">0/{{ \App\Services\ChatService::MAX }}</span>
                        <button type="submit" form="chatForm" class="ob-diary-send"><i class="fas fa-paper-plane me-1" aria-hidden="true"></i>{{ __('chat.send') }}</button>
                    </div>
                    <p class="ob-diary-help">{{ __('chat.help', ['count' => \App\Services\ChatService::KEEP]) }}</p>
                </div>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
@vite('resources/js/ob-chat.js')
@endpush
