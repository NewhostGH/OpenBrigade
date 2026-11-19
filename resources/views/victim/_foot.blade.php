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
{{-- Bottom actions: « Supprimer » (own form, hidden) then « Enregistrer ». $save / $delete = form ids. --}}
@props(['save' => null, 'delete' => null])
@if ($save || $delete)
    <div class="d-flex justify-content-end gap-2 mt-3">
        @if ($delete)
            <button type="submit" form="{{ $delete }}" class="btn btn-sm btn-outline-danger"><i class="fas fa-trash me-1" aria-hidden="true"></i>{{ __('common.delete') }}</button>
        @endif
        @if ($save)
            <button type="submit" form="{{ $save }}" class="btn btn-sm btn-primary"><i class="fas fa-save me-1" aria-hidden="true"></i>{{ __('common.save') }}</button>
        @endif
    </div>
@endif
