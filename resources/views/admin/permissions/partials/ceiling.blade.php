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
{{-- Section deny-list editor. Vars: $sections, $sectionId, $selected, $featuresByCategory,
     $ownDenied, $parentDenied, $obsolete --}}
@php $obsolete = $obsolete ?? []; @endphp
<div class="ob-hab-sketch ob-hab-ceiling">

    {{-- Section tree: a handwritten list, the chosen section circled --}}
    <nav class="ob-hab-tree" aria-label="{{ __('admin.permissions.ceiling_sections') }}">
        <h2 class="ob-hab-h"><i class="fas fa-sitemap" aria-hidden="true"></i>{{ __('admin.permissions.ceiling_sections') }}</h2>
        @foreach ($sections as $s)
            <a href="{{ route('admin.permissions', ['tab' => 'ceiling', 'section' => $s->S_ID]) }}"
               @class(['ob-hab-tree-item', 'is-current' => (int) $s->S_ID === (int) $sectionId, 'is-child' => (int) $s->S_PARENT > 0])>
                <i class="fas fa-{{ (int) $s->S_PARENT < 0 ? 'sitemap' : ((int) $s->S_PARENT === 0 ? 'building' : 'angle-right') }} fa-fw" aria-hidden="true"></i>{{ $s->S_DESCRIPTION }}
            </a>
        @endforeach
    </nav>

    {{-- Ceiling editor for the selected section --}}
    <div class="ob-hab-ceiling-main">
        <div>
            <h2 class="ob-hab-h"><i class="fas fa-layer-group" aria-hidden="true"></i>{{ __('admin.permissions.ceiling_title', ['section' => $selected->S_DESCRIPTION ?? __('common.empty_value')]) }}</h2>
            <p class="ob-hab-hint mb-3">
                {!! __('admin.permissions.ceiling_hint') !!}
            </p>

            @if (! $selected)
                <div class="text-muted">{{ __('admin.permissions.ceiling_select') }}</div>
            @else
                <div class="ob-hab-matrix-scroll">
                    <table class="ob-hab-table">
                        <thead>
                            <tr>
                                <th class="ob-hab-feat-head">{{ __('admin.permissions.feature_col') }}</th>
                                <th class="ob-hab-colhead" style="min-width:90px;writing-mode:horizontal-tb;transform:none;">{{ __('admin.permissions.ceiling_allowed_col') }}</th>
                            </tr>
                        </thead>
                        @foreach ($featuresByCategory as $category => $features)
                            <tbody data-hab-cat>
                                <tr class="ob-hab-cat-row">
                                    <td colspan="2">
                                        <i class="fas fa-chevron-down ob-hab-chevron me-1"></i>{{ $category ?: __('admin.general') }}
                                        <span class="text-muted ms-1" style="font-weight:400;text-transform:none;">({{ $features->count() }})</span>
                                    </td>
                                </tr>
                                @foreach ($features as $f)
                                    @php
                                        $locked      = in_array((int) $f->F_ID, $parentDenied, true);
                                        $allowedHere = ! $locked && ! in_array((int) $f->F_ID, $ownDenied, true);
                                        $isObsolete  = in_array((int) $f->F_ID, $obsolete, true);
                                    @endphp
                                    <tr class="ob-hab-feat {{ $locked ? 'ob-hab-row-capped' : '' }}">
                                        <td class="ob-hab-feat-cell" title="{{ $f->F_DESCRIPTION }}">
                                            {{ $f->F_LIBELLE }}
                                            <span class="text-muted ms-1" style="font-size:10px;">#{{ $f->F_ID }}</span>
                                            @if ($f->F_FLAG)<span class="ob-badge ob-badge-bloqued ms-1" style="font-size:9px;">{{ __('admin.permissions.badge_sensitive') }}</span>@endif
                                            @if ($isObsolete)<span class="ob-badge ob-badge-archive ms-1" style="font-size:9px;" title="{{ __('admin.permissions.obsolete_title') }}">{{ __('admin.permissions.badge_obsolete') }}</span>@endif
                                        </td>
                                        <td class="ob-hab-cell">
                                            @if ($locked)
                                                <i class="fas fa-lock text-muted" title="{{ __('admin.permissions.ceiling_locked_title') }}"></i>
                                            @else
                                                <form method="POST" action="{{ route('admin.permissions.ceiling.toggle') }}" style="margin:0;">
                                                    @csrf
                                                    <input type="hidden" name="section_id" value="{{ $sectionId }}">
                                                    <input type="hidden" name="feature_id" value="{{ $f->F_ID }}">
                                                    <input type="hidden" name="allow" value="{{ $allowedHere ? '0' : '1' }}">
                                                    <input class="form-check-input ob-hab-auto" type="checkbox"
                                                           style="cursor:pointer;" {{ $allowedHere ? 'checked' : '' }}>
                                                </form>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        @endforeach
                    </table>
                </div>
            @endif
        </div>
    </div>
</div>
