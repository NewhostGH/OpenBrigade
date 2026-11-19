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
@if (! $item->CF_USER_VISIBLE)
    <span class="ob-badge ob-badge-bloqued">{{ __('admin.references.custom_field.badge_hidden') }}</span>
@elseif (! $item->CF_USER_MODIFIABLE)
    <span class="ob-badge ob-badge-int">{{ __('admin.references.custom_field.badge_readonly') }}</span>
@else
    <span class="ob-badge ob-badge-actif">{{ __('admin.references.custom_field.badge_editable') }}</span>
@endif
@if ($item->CF_NUMERIC)
    <span class="ob-badge ob-badge-int">{{ __('admin.references.custom_field.badge_numeric') }}</span>
@endif
@if ($item->CF_TYPE !== 'checkbox' && $item->CF_MAXLENGTH > 0)
    <span class="text-muted ms-1">{{ __('admin.references.custom_field.badge_max', ['n' => $item->CF_MAXLENGTH]) }}</span>
@endif
