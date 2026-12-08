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
    ob-table: Universal data table (no outer card, no form, no controls bar).

    Every column is always shown. On a narrow page (under 992 px of page width)
    a row becomes a block of « label  value » lines, one per column (ob-table.css):
    never hide a column by screen size.

    The outer card + form is provided by <x-ob-commandbar>; criteria, columns
    and exports by <x-ob-list-search> (UI plan D2).

    Props
    ─────
    columns          array    Column-definition arrays (see schema below)
    items            mixed    Paginated or plain collection
    storageKey       string   localStorage key for column-visibility state
    currentOrder     string   Active sort field (for sort arrows)
    rowUrlPattern    string   Pattern for row click, e.g. '/personnel/{P_ID}'
    rowActions       array    Per-row action-button definitions
    showSelect       bool     Render checkbox column
    selectIdField    string   Model field for checkbox value   (default: P_ID)
    selectEmailField string   Model field for data-email on checkbox
    tableId          string   HTML id for <table>              (default: obTable)
    emptyText        string   Empty-state message
    rowModal         Closure  fn($row) → ['target' => '#modalId', 'data-x' => …]: a click on the row opens that modal (fires `ob:row-modal` on the row first, so the page can fill it); extra keys become attributes of the row
    reorder          array    Drag-to-reorder rows: ['url' => POST url, 'id' => fn($row), 'group' => fn($row) (rows move inside their group), 'field' => key sent for the group (default category)]

    Column definition keys
    ──────────────────────
    key           string    data-col attribute + localStorage visibility key
    label         string    Column header text
    type          string    text | image | avatar | badge | date | bool | html
    value         callable  fn($item) → rendered value
    exportable    bool      Include in XLS/CSV export            (default: true)
    exportValue   callable  fn($item) → override used only in exports
    alwaysVisible bool      Exclude from col-toggle dropdown     (default: false)
    default       bool      Default visibility in localStorage   (default: true)
    cardShow      bool      Show in card mode                    (default: false)
    sortField     string    DB field for ORDER BY, makes header clickable
    thWidth       string    Inline width on <th>, e.g. '40px'
    badgeMap      array     For badge type: ['RAW' => ['Label', 'css-class']]
    imageAlt      callable  fn($item) → alt text
    imageClass    string    CSS class(es) on <img>
    imageError    string    Inline onerror value
    imageLazy     bool      Add loading="lazy"                   (default: true)

    Row-action definition keys
    ──────────────────────────
    url    string   URL pattern, e.g. '/personnel/{P_ID}/edit'
    icon   string   FontAwesome class
    title  string   Button tooltip
    class  string   Bootstrap btn variant  (default: btn-outline-secondary)
    target string   Optional link target
--}}

@props([
    'columns'          => [],
    'items',
    'storageKey'       => 'obTableCols',
    'currentOrder'     => null,
    'rowUrlPattern'    => null,
    'rowActions'       => [],
    'showSelect'       => false,
    'selectIdField'    => 'P_ID',
    'selectEmailField' => null,
    'tableId'          => 'obTable',
    'emptyText'        => null,
    'reorder'          => null,
    'rowModal'         => null,
])

@php
    $toggleCols  = array_values(array_filter($columns, fn($c) => !($c['alwaysVisible'] ?? false)));
    $colCount    = count($columns)
                 + ($showSelect ? 1 : 0)
                 + (count($rowActions) > 0 ? 1 : 0);
    $colDefaults = count($toggleCols)
        ? array_combine(
            array_column($toggleCols, 'key'),
            array_map(fn($c) => (bool)($c['default'] ?? true), $toggleCols)
          )
        : [];
@endphp

{{-- Container carries the JS configuration via data-* attributes --}}
<div data-ob-table
     data-ob-table-id="{{ $tableId }}"
     data-ob-storage-key="{{ $storageKey }}"
     data-ob-col-defaults="{{ e(json_encode((object)$colDefaults)) }}"
     @if ($showSelect) data-ob-select @endif
     @if (true)        data-ob-card-toggle @endif>

    {{-- ── Table ──────────────────────────────────────────────────────────── --}}
    <div class="table-responsive">
    <table id="{{ $tableId }}" class="ob-table ob-table-stack" @if ($reorder) data-ob-reorder="{{ $reorder['url'] }}" data-ob-reorder-field="{{ $reorder['field'] ?? 'category' }}" @endif>
        <thead>
            <tr>
                @if ($showSelect)
                <th class="ob-select-col" style="width:28px;">
                    <input type="checkbox" data-check-all title="{{ __('components.select_all_title') }}" aria-label="{{ __('components.select_all_title') }}">
                </th>
                @endif

                @foreach ($columns as $col)
                @php
                    $alwaysVis = $col['alwaysVisible'] ?? false;
                    $sortField = $col['sortField'] ?? null;
                    $isActive  = $sortField && $currentOrder === $sortField;
                    $thClass   = $sortField ? 'sortable' : '';
                    $thStyle   = ($sortField ? 'cursor:pointer;' : '')
                               . (isset($col['thWidth']) ? 'width:' . $col['thWidth'] . ';' : '');
                @endphp
                <th data-col="{{ $col['key'] }}"
                    @if ($alwaysVis) data-always="1" @endif
                    @if ($thClass)   class="{{ $thClass }}" @endif
                    @if ($thStyle)   style="{{ $thStyle }}" @endif
                    @if ($sortField) data-sort="{{ $sortField }}" @endif>
                    {{ $col['label'] }}
                    @if ($sortField)
                        <i class="fas fa-sort{{ $isActive ? '-down' : '' }} sort-icon{{ $isActive ? ' active' : '' }} ms-1"></i>
                    @endif
                </th>
                @endforeach

                @if (count($rowActions) > 0)
                <th style="width:{{ count($rowActions) * 38 }}px;"></th>
                @endif
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $item)
            @php
                $rowUrl = null;
                if ($rowUrlPattern) {
                    $rowUrl = preg_replace_callback(
                        '/\{([^}]+)\}/',
                        fn($m) => $item->{$m[1]} ?? '',
                        $rowUrlPattern
                    );
                }
            @endphp
            @php
                $modalAttrs = $rowModal ? ($rowModal)($item) : [];
            @endphp
            <tr @if ($rowUrl) data-href="{{ $rowUrl }}" @endif @if ($modalAttrs) data-row-modal="{{ $modalAttrs['target'] }}" @foreach (array_diff_key($modalAttrs, ['target' => 1]) as $attr => $val) {{ $attr }}="{{ is_array($val) ? json_encode($val, JSON_UNESCAPED_UNICODE) : $val }}" @endforeach @endif @if ($reorder) draggable="true" data-reorder-id="{{ ($reorder['id'])($item) }}" data-reorder-group="{{ ($reorder['group'])($item) }}" @endif>

                @if ($showSelect)
                <td class="ob-select-col" onclick="event.stopPropagation()">
                    {{-- A row without a key (e.g. a folder among documents) cannot be ticked. --}}
                    @if (($item->{$selectIdField} ?? '') !== '' && ($item->{$selectIdField} ?? null) !== null)
                    <input type="checkbox" name="ids[]" form="{{ $tableId }}_form"
                           class="{{ $tableId }}-row-check" aria-label="{{ __('components.select_row') }}"
                           value="{{ $item->{$selectIdField} }}"
                           @if ($selectEmailField) data-email="{{ $item->{$selectEmailField} ?? '' }}" @endif>
                    @endif
                </td>
                @endif

                @foreach ($columns as $col)
                @php
                    $cardShow = $col['cardShow'] ?? false;
                    $tdClass  = $cardShow ? 'card-show' : '';
                    $rawVal = is_callable($col['value'])
                        ? ($col['value'])($item)
                        : ($item->{$col['value']} ?? '');
                @endphp
                <td data-col="{{ $col['key'] }}" data-label="{{ $col['label'] }}"
                    @if ($tdClass) class="{{ $tdClass }}" @endif>

                    @switch($col['type'] ?? 'text')

                        @case('avatar')
                            <img src="{{ $rawVal }}" alt=""
                                 class="{{ $col['imageClass'] ?? 'ob-avatar-sm' }}"
                                 loading="lazy">
                            @break

                        @case('image')
                            @php
                                $imgAlt = isset($col['imageAlt'])
                                    ? (is_callable($col['imageAlt'])
                                        ? ($col['imageAlt'])($item)
                                        : ($item->{$col['imageAlt']} ?? ''))
                                    : '';
                            @endphp
                            <img src="{{ $rawVal }}"
                                 alt="{{ $imgAlt }}"
                                 class="{{ $col['imageClass'] ?? '' }}"
                                 @if (isset($col['imageError'])) onerror="{{ $col['imageError'] }}" @endif
                                 @if ($col['imageLazy'] ?? true) loading="lazy" @endif>
                            @break

                        @case('badge')
                            @php
                                $mapped   = $col['badgeMap'][$rawVal] ?? null;
                                $badgeLbl = $mapped[0] ?? $rawVal;
                                $badgeCls = $mapped[1] ?? 'ob-badge';
                            @endphp
                            <span class="ob-badge {{ $badgeCls }}">{{ $badgeLbl }}</span>
                            @break

                        @case('date')
                            {{ $rawVal instanceof \Carbon\Carbon
                                ? $rawVal->format('d/m/Y')
                                : ($rawVal ? \Carbon\Carbon::parse($rawVal)->format('d/m/Y') : __('common.empty_value')) }}
                            @break

                        @case('bool')
                            {!! $rawVal
                                ? '<i class="fas fa-check text-success"></i>'
                                : '<span class="text-muted">'.__('common.empty_value').'</span>' !!}
                            @break

                        @case('html')
                            {!! $rawVal !!}
                            @break

                        @default
                            {{ $rawVal !== null && $rawVal !== '' ? $rawVal : __('common.empty_value') }}

                    @endswitch
                </td>
                @endforeach

                @if (count($rowActions) > 0)
                <td class="ob-row-actions" onclick="event.stopPropagation()">
                    @foreach ($rowActions as $act)
                    @php
                        $actUrl = preg_replace_callback(
                            '/\{([^}]+)\}/',
                            fn($m) => $item->{$m[1]} ?? '',
                            $act['url']
                        );
                    @endphp
                    <a href="{{ $actUrl }}"
                       class="btn btn-sm {{ $act['class'] ?? 'btn-outline-secondary' }} py-0 px-1"
                       title="{{ $act['title'] ?? '' }}" aria-label="{{ $act['title'] ?? '' }}"
                       @if (!empty($act['target'])) target="{{ $act['target'] }}" @endif
                       onclick="event.stopPropagation()">
                        <i class="{{ $act['icon'] ?? '' }} fa-xs"></i>
                    </a>
                    @endforeach
                </td>
                @endif

            </tr>
            @empty
            <tr>
                <td colspan="{{ $colCount }}">
                    <div class="ob-table-empty">{{ $emptyText ?? __('components.empty_text') }}</div>
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>
    </div>

</div>

@if ($reorder)
@once
@push('scripts')
<script>
/* Drag to reorder (x-ob-table `reorder`): rows move inside their group, the new order is posted. */
document.querySelectorAll('table[data-ob-reorder]').forEach(function (table) {
    var dragged = null;
    table.querySelectorAll('tbody tr[data-reorder-id]').forEach(function (row) {
        row.addEventListener('dragstart', function () { dragged = row; row.style.opacity = '0.4'; });
        row.addEventListener('dragend', function () { row.style.opacity = ''; });
        row.addEventListener('dragover', function (e) { e.preventDefault(); });
        row.addEventListener('drop', function (e) {
            e.preventDefault();
            if (!dragged || dragged === row || dragged.dataset.reorderGroup !== row.dataset.reorderGroup) { return; }
            var rect = row.getBoundingClientRect();
            row.parentNode.insertBefore(dragged, (e.clientY - rect.top) > rect.height / 2 ? row.nextSibling : row);
            var group = row.dataset.reorderGroup;
            var order = Array.from(table.querySelectorAll('tr[data-reorder-group="' + group + '"]')).map(function (r) { return r.dataset.reorderId; });
            var body = { order: order };
            body[table.dataset.obReorderField] = group;
            fetch(table.dataset.obReorder, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content, 'Accept': 'application/json' },
                body: JSON.stringify(body),
            });
        });
    });
});
</script>
@endpush
@endonce
@endif
