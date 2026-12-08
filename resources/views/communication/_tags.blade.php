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
{{-- Tags inserted at the cursor of the message editor (ob-notification-editor.js, [data-ob-tag]). --}}
<div class="{{ $class }}-tags" role="group" aria-label="{{ __('message.compose_tags') }}">
    <span class="{{ $class }}-tags-title"><i class="fas fa-tags" aria-hidden="true"></i> {{ __('message.compose_tags') }}</span>
    @foreach (\App\Support\Notifications\NotificationCatalogue::COMMON_TAGS as $tag)
        <button type="button" class="{{ $class }}-tag" data-ob-tag="##{{ $tag }}##">{{ __('notification.tag')[$tag] ?? $tag }}</button>
    @endforeach
</div>
