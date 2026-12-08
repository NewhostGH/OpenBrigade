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
{{--
    ob-delete-button: Inline DELETE form with a confirmation prompt.

    Confirmation is handled globally by resources/js/ob-confirm.js
    (data-confirm), so messages are never interpolated into inline JS.

    Props
    ─────
    action    string   Form action URL.
    confirm   string   Confirmation message (omit to submit directly).
    label     string   Visible text next to the icon (default: icon only).
    disabled  bool     Disable the button (e.g. item still in use).
    size      string   Bootstrap button size suffix (default 'sm').
--}}

@props([
    'action',
    'confirm' => null,
    'label' => null,
    'disabled' => false,
    'size' => 'sm',
])

<form method="POST" action="{{ $action }}" class="d-inline" @if ($confirm) data-confirm="{{ $confirm }}" @endif>
    @csrf
    @method('DELETE')
    <button type="submit" {{ $attributes->class(['btn', 'btn-'.$size, 'btn-outline-danger']) }}
            @disabled($disabled) @if (! $label) title="{{ __('common.delete') }}" aria-label="{{ __('common.delete') }}" @endif>
        <i class="fas fa-trash" aria-hidden="true"></i>@if ($label) <span class="ms-1">{{ $label }}</span>@endif
    </button>
</form>
