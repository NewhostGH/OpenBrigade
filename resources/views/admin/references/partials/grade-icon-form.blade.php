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
@php $hasIcon = $g->G_ICON && str_starts_with($g->G_ICON, 'grades/') && \Illuminate\Support\Facades\Storage::disk('public')->exists($g->G_ICON); @endphp
<div class="d-flex gap-1 align-items-center">
    <form method="POST" action="{{ route('admin.references.grade.icon.upload', $g->G_GRADE) }}" enctype="multipart/form-data" class="d-flex gap-1 align-items-center">
        @csrf
        <input type="file" name="icon" class="form-control form-control-sm" accept="image/png,image/jpeg,image/gif,image/webp" style="max-width:140px;" aria-label="{{ __('admin.references.grade.col_change') }} {{ $g->G_GRADE }}">
        <button type="submit" class="btn btn-sm btn-outline-primary py-0 px-1" title="{{ __('common.upload') }}" aria-label="{{ __('common.upload') }}"><i class="fas fa-upload fa-xs" aria-hidden="true"></i></button>
    </form>
    @if($hasIcon)
        <form method="POST" action="{{ route('admin.references.grade.icon.destroy', $g->G_GRADE) }}" data-confirm="{{ __('admin.references.grade.delete_confirm', ['grade' => $g->G_GRADE]) }}">
            @csrf @method('DELETE')
            <button type="submit" class="btn btn-sm btn-outline-danger py-0 px-1" title="{{ __('common.change_image') }}" aria-label="{{ __('common.change_image') }}"><i class="fas fa-image fa-xs" aria-hidden="true"></i></button>
        </form>
    @endif
</div>
