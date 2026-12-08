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
{{-- Tri-state allow / deny / neutral selector (auto-submits).
     Vars: $action (post URL), $hidden (name => value map), $current ('allow'|'deny'|null) --}}
<form method="POST" action="{{ $action }}" style="margin:0;">
    @csrf
    @foreach ($hidden as $name => $value)
        <input type="hidden" name="{{ $name }}" value="{{ $value }}">
    @endforeach
    <select name="effect" class="ob-hab-effect ob-hab-effect-{{ $current ?: 'none' }} ob-hab-auto" aria-label="{{ __('admin.permissions.select_aria') }}">
        <option value="" {{ $current === null ? 'selected' : '' }}>·</option>
        <option value="allow" {{ $current === 'allow' ? 'selected' : '' }}>{{ __('admin.permissions.opt_allow') }}</option>
        <option value="deny" {{ $current === 'deny' ? 'selected' : '' }}>{{ __('admin.permissions.opt_deny') }}</option>
    </select>
</form>
