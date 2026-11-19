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
@php
    $cat = $g->G_CATEGORY;
    $hasIcon = $g->G_ICON && str_starts_with($g->G_ICON, 'grades/') && \Illuminate\Support\Facades\Storage::disk('public')->exists($g->G_ICON);
    $staticExt = null;
    if (! $hasIcon) {
        foreach (['svg', 'png'] as $ext) {
            if (file_exists(public_path("images/grades/{$cat}_{$g->G_GRADE}.{$ext}"))) {
                $staticExt = $ext;
                break;
            }
        }
    }
@endphp
@if($hasIcon)
    <img src="{{ \Illuminate\Support\Facades\Storage::url($g->G_ICON) }}" alt="{{ $g->G_GRADE }}" width="32" height="32" style="object-fit:contain;">
@elseif($staticExt)
    <img src="{{ asset("images/grades/{$cat}_{$g->G_GRADE}.{$staticExt}") }}" alt="{{ $g->G_GRADE }}" width="32" height="32" style="object-fit:contain;">
@else
    <i class="fas fa-medal text-muted" aria-hidden="true"></i>
@endif
