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

    Slots
    ─────
    (default)    The <x-ob-table> component
    actions      Bulk-action buttons shown in the footer left area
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
])

<div class="ob-commandbar-wrap">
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
                @if ($showSelCount)
                <span class="ob-commandbar-count">
                    <span id="{{ $tableId }}_selCount">0</span> {{ __('components.selected_count') }}
                </span>
                @endif
                @if (isset($actions) && !$actions->isEmpty())
                    {{ $actions }}
                @endif
            </div>

            @if ((isset($pagination) && !$pagination->isEmpty()) || $total !== null)
            <div class="ob-commandbar-right">
                @if (isset($pagination) && !$pagination->isEmpty())
                    {{ $pagination }}
                @endif
                @if ($total !== null)
                <span class="text-muted" style="font-size:var(--font-size-xs); white-space:nowrap;">
                    {{ number_format($total) }}&nbsp;{{ $totalLabel }}{{ $total > 1 ? 's' : '' }}
                </span>
                @endif
            </div>
            @endif

        </div>

    @if ($wrap)
        @if (isset($hidden) && !$hidden->isEmpty())
            {{ $hidden }}
        @endif
    </form>
    @endif
</div>
