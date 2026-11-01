@extends('layout.app')

@section('title', __('chat.title') . ' | ' . config('app.name'))

@section('content')

<x-ob-breadcrumb :items="[['label' => __('chat.title')]]"/>

<div class="row g-3 mx-2 mt-2" data-chat
     data-url="{{ route('chat.messages') }}" data-post="{{ route('chat.store') }}"
     data-delete="{{ $canDelete ? route('chat.destroy', 0) : '' }}"
     data-confirm="{{ __('chat.delete_confirm') }}" data-error="{{ __('chat.error') }}">
    <div class="col-lg-9">
        <x-ob-card :title="__('chat.title')" icon="comments" body-class="p-0">
            <div class="ob-chat-log p-3" data-chat-log role="log" aria-live="polite" style="height:60vh;overflow-y:auto;font-size:var(--font-size-sm);">
                <p class="text-muted mb-0" data-chat-empty>{{ __('chat.empty') }}</p>
            </div>
            <form class="d-flex gap-2 p-3 border-top" data-chat-form>
                <label class="visually-hidden" for="chatText">{{ __('chat.placeholder') }}</label>
                <input id="chatText" type="text" maxlength="500" autocomplete="off" required class="form-control form-control-sm" placeholder="{{ __('chat.placeholder') }}">
                <button type="submit" class="btn btn-sm btn-primary"><i class="fas fa-paper-plane me-1"></i>{{ __('chat.send') }}</button>
            </form>
        </x-ob-card>
    </div>
    <div class="col-lg-3">
        <x-ob-card :title="__('chat.online')" icon="user-friends" body-class="p-3">
            <ul class="list-unstyled mb-0" data-chat-online style="font-size:var(--font-size-sm);"></ul>
        </x-ob-card>
        <p class="text-muted mt-2" style="font-size:var(--font-size-xs);">{{ __('chat.help', ['count' => \App\Services\ChatService::KEEP]) }}</p>
    </div>
</div>

@endsection

@push('scripts')
@vite('resources/js/ob-chat.js')
@endpush
