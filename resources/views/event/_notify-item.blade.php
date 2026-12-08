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
{{-- One entry of the activity "Notifier" menu (event/show). --}}
<i class="fas fa-{{ $item['icon'] }} me-2"></i>{{ __('event.notify_'.$action) }}
@if ($item['flag'])
    <span class="ob-badge ob-badge-actif ms-1">{{ __('event.notify_already_sent') }}</span>
@endif
<div class="text-muted text-wrap" style="font-size:var(--font-size-xs);">
    {{ $item['enabled'] ? __('event.notify_'.$action.'_hint') : $item['unavailable'] }}
</div>
