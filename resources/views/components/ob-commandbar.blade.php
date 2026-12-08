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
    ob-commandbar: Table card wrapper + footer bar.

    Renders the outer card (ob-commandbar-wrap), a <form> for bulk actions,
    and a footer with selection count, action buttons, and pagination.

    The bulk form is a standalone, empty <form id="{tableId}_form"> placed
    before the table: row checkboxes, footer buttons and hidden fields join
    it with the form="" attribute, so forms inside rows (accept, delete…)
    are never nested in it (a nested form is dropped by the browser and its
    button would submit the bulk form instead). `wrap` keeps the old
    behaviour for whole-table edit forms such as dues, whose rows hold no
    forms of their own.

    Props
    ─────
    tableId      string   id of the associated <x-ob-table>
    total        int|null Total row count shown next to pagination
    totalLabel   string   Singular label, e.g. 'personne' → 'personnes'

    perPage      int|null Lines per page: shows the per-page select at the far right
    perPageOptions array  Choices for it (default 25, 50, 100, 200, 500)

    Slots
    ─────
    (default)    The <x-ob-table> component
    actions      Mass actions: shown in the « Actions » dropdown panel next to the selection count
    tools        Other footer buttons that are not mass actions (e.g. a sheet's « Enregistrer »)
    pagination   {{ $items->links() }}, shown in the footer right area
    hidden       Hidden <input> fields needed for form submission
--}}

@props([
    'tableId',
    'total'        => null,
    'totalLabel'   => 'résultat',
    'action'       => '',
    'showSelCount' => true,
    'wrap'         => false,
    'perPage'      => null,
    'perPageOptions' => [25, 50, 100, 200, 500],
])

<div class="ob-commandbar-wrap">
    @if ($perPage !== null)
    {{-- Lines per page: its own GET form (the select joins it with form=), so it also works
         when the table sits in an edit form; the search, sort and page params are kept. --}}
    <form id="{{ $tableId }}_perPage" method="GET" hidden>
        @include('components.partials.ob-list-search-hidden', ['except' => ['perPage']])
    </form>
    @endif
    @if ($wrap)
    <form id="{{ $tableId }}_form" method="POST" @if($action) action="{{ $action }}" @endif>
        @csrf
    @else
    <form id="{{ $tableId }}_form" method="POST" @if($action) action="{{ $action }}" @endif hidden>
        @csrf
        @if (isset($hidden) && !$hidden->isEmpty())
            {{ $hidden }}
        @endif
    </form>
    @endif

        {{-- The table (default slot) --}}
        {{ $slot }}

        {{-- Footer bar --}}
        <div class="ob-commandbar noprint">

            <div class="ob-commandbar-left">
                @if (isset($actions) && trim((string) $actions) !== '')
                <div class="dropdown dropup ob-commandbar-actions">
                    <button type="button" class="btn btn-sm btn-light dropdown-toggle" data-bs-toggle="dropdown"
                        data-bs-auto-close="outside" aria-expanded="false">
                        <i class="fas fa-list-check me-1" aria-hidden="true"></i>{{ __('components.mass_actions') }}
                    </button>
                    <div class="dropdown-menu ob-commandbar-actions-panel">
                        {{ $actions }}
                    </div>
                </div>
                @endif
                @if ($showSelCount)
                <span class="ob-commandbar-count">
                    <span id="{{ $tableId }}_selCount">0</span> {{ __('components.selected_count') }}
                </span>
                @endif
                @if (isset($tools) && trim((string) $tools) !== '')
                    {{ $tools }}
                @endif
            </div>

            <div class="ob-commandbar-right">
                @if (isset($pagination) && !$pagination->isEmpty())
                    {{ $pagination }}
                @endif
                @if ($total !== null)
                <span class="ob-commandbar-total">
                    {{ number_format($total, 0, ',', "\u{202F}") }}&nbsp;{{ $totalLabel }}{{ $total > 1 ? 's' : '' }}
                </span>
                @endif
                @if ($perPage !== null)
                <select name="perPage" form="{{ $tableId }}_perPage" class="form-select form-select-sm w-auto"
                    onchange="this.form.submit()" aria-label="{{ __('components.per_page') }}">
                    @foreach ($perPageOptions as $n)
                        <option value="{{ $n }}" @selected((int) $perPage === (int) $n)>{{ __('components.per_page_option', ['n' => $n]) }}</option>
                    @endforeach
                </select>
                <noscript><button type="submit" form="{{ $tableId }}_perPage" class="btn btn-sm btn-light">{{ __('components.per_page_apply') }}</button></noscript>
                @endif
            </div>

        </div>

    @if ($wrap)
        @if (isset($hidden) && !$hidden->isEmpty())
            {{ $hidden }}
        @endif
    </form>
    @endif
</div>
