{{-- Tags inserted at the cursor of the message editor (ob-notification-editor.js, [data-ob-tag]). --}}
<div class="{{ $class }}-tags" role="group" aria-label="{{ __('message.compose_tags') }}">
    <span class="{{ $class }}-tags-title"><i class="fas fa-tags" aria-hidden="true"></i> {{ __('message.compose_tags') }}</span>
    @foreach (\App\Support\Notifications\NotificationCatalogue::COMMON_TAGS as $tag)
        <button type="button" class="{{ $class }}-tag" data-ob-tag="##{{ $tag }}##">{{ __('notification.tag')[$tag] ?? $tag }}</button>
    @endforeach
</div>
