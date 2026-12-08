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
    ob-list-search: criteria cards, column tabs and saved-search markers above a list sheet.
    Data comes from App\View\Components\ObListSearch.
--}}
<div class="ob-ls" data-ob-ls="{{ $key }}">
<div class="ob-ls-main">
    {{-- ── Criteria: one index card clipped to the sheet; commands on top,
         one criterion per dotted line below. ───────────────────────────── --}}
    <form method="GET" action="{{ $action }}" class="ob-ls-card" role="search" aria-label="{{ __('list_search.criteria') }}">
        <i class="fas fa-paperclip ob-ls-clip" aria-hidden="true"></i>
        <input type="hidden" name="cs" value="1">
        @foreach ($kept as $name => $value)
            <input type="hidden" name="{{ $name }}" value="{{ $value }}">
        @endforeach
        @if ($sort)
            <input type="hidden" name="sort" value="{{ $sort }}">
            <input type="hidden" name="dir" value="{{ $dir }}">
        @endif
        <div class="ob-ls-card-head">
            <label class="ob-ls-search">
                <i class="fas fa-magnifying-glass" aria-hidden="true"></i>
                <input type="search" name="q" value="{{ $quick }}" placeholder="{{ __('list_search.quick_placeholder') }}" aria-label="{{ __('list_search.quick_placeholder') }}" autocomplete="off">
            </label>
            @if ($rows !== [] || $quick !== '')
                <a class="btn btn-sm btn-link" href="{{ $clearUrl }}">{{ __('list_search.clear') }}</a>
            @endif
            <button type="submit" class="btn btn-sm btn-primary">
                <i class="fas fa-magnifying-glass me-1" aria-hidden="true"></i>{{ __('list_search.search') }}
            </button>
            <button type="button" class="btn btn-sm btn-outline-secondary" data-ob-ls-panel-toggle
                aria-expanded="false" aria-controls="ob-ls-panel-{{ $key }}">
                <i class="fas fa-bookmark me-1" aria-hidden="true"></i>{{ __('list_search.saved') }}
                <span class="badge text-bg-secondary ms-1">{{ count($saved) }}</span>
            </button>
        </div>
        {{-- D2.8: folded once criteria are set; the summary line shows the list is filtered. --}}
        <details class="ob-ls-body" data-ob-ls-body @if ($rows === []) open @endif>
            <summary class="ob-ls-summary">
                @if ($summary !== [])
                    <i class="fas fa-filter me-1" aria-hidden="true"></i><strong>{{ __('list_search.filtered') }}</strong>
                    <span class="ob-ls-summary-text">{{ implode(' · ', $summary) }}</span>
                @else
                    <span class="ob-ls-summary-text">{{ __('list_search.no_criteria') }}</span>
                @endif
                <span class="ob-ls-summary-edit">{{ __('list_search.edit_criteria') }}</span>
            </summary>
            <div class="ob-ls-form-head" aria-hidden="true">
                <span>{{ __('list_search.link_short') }}</span>
                <span>{{ __('list_search.field') }}</span>
                <span>{{ __('list_search.operator') }}</span>
                <span>{{ __('list_search.value') }}</span>
            </div>
            <div class="ob-ls-rows" data-ob-ls-cards>
                @foreach ($rows as $i => $row)
                    @include('components.partials.ob-list-search-row', ['i' => $i, 'row' => $row])
                @endforeach
            </div>
        </details>
        {{-- « + »: add a criterion, on the last ruled line of the slip. --}}
        <button type="button" class="ob-ls-add" data-ob-ls-add title="{{ __('list_search.add_criterion') }}" aria-label="{{ __('list_search.add_criterion') }}">
            <i class="fas fa-plus" aria-hidden="true"></i>
        </button>
    </form>

    {{-- One template per field: operator select + value control, cloned on field change. --}}
    @foreach ($fields as $field)
        <template data-ob-ls-field="{{ $field['key'] }}">
            @include('components.partials.ob-list-search-controls', ['field' => $field, 'op' => null, 'value' => '', 'i' => '__i__'])
        </template>
    @endforeach
    <template data-ob-ls-new>
        @include('components.partials.ob-list-search-row', ['i' => '__i__', 'row' => ['f' => $fields[0]['key'] ?? '', 'o' => '', 'v' => '', 'l' => 'and']])
    </template>

    {{-- ── Columns: divider tabs hanging from the top edge of the sheet ──── --}}
    <form method="POST" action="{{ route('list-search.columns', $key) }}" class="ob-ls-tabs" data-ob-ls-columns>
        @csrf
        <input type="hidden" name="back" value="{{ $back }}">
        @php $shownCount = count(array_filter($columns, fn ($c) => $c['shown'])); @endphp
        @if ($columnsTab)
        <div class="ob-ls-cols" data-ob-ls-cols>
            <button type="button" class="ob-ls-tab ob-ls-cols-btn" data-ob-ls-cols-toggle
                aria-expanded="false" aria-controls="ob-ls-cols-panel-{{ $key }}">
                <i class="fas fa-table-columns" aria-hidden="true"></i>
                {{ __('list_search.columns_button') }}
                <span class="ob-ls-cols-count">{{ __('list_search.columns_count', ['shown' => $shownCount, 'total' => count($columns)]) }}</span>
            </button>
            <button type="submit" name="reset" value="1" class="ob-ls-tab ob-ls-cols-reset"
                title="{{ __('list_search.columns_reset') }}" aria-label="{{ __('list_search.columns_reset') }}">
                <i class="fas fa-rotate-left" aria-hidden="true"></i>
            </button>
            {{-- Name tags, one per column: a coloured band = shown, grey = hidden. --}}
            <div class="ob-ls-cols-panel" id="ob-ls-cols-panel-{{ $key }}" hidden>
                <span class="visually-hidden" id="ob-ls-cols-{{ $key }}">{{ __('list_search.columns') }}</span>
                <ul class="ob-ls-col-list" aria-labelledby="ob-ls-cols-{{ $key }}">
                    @foreach ($columns as $col)
                        <li class="ob-ls-col" draggable="true" data-key="{{ $col['key'] }}">
                            <input type="hidden" name="order[]" value="{{ $col['key'] }}">
                            <span class="ob-ls-grip" aria-hidden="true"><i class="fas fa-grip-horizontal"></i></span>
                            <label>
                                <input type="checkbox" class="ob-ls-tick" name="show[]" value="{{ $col['key'] }}" @checked($col['shown'])
                                    aria-keyshortcuts="Alt+ArrowLeft Alt+ArrowRight"><i class="fas fa-eye ob-ls-eye-on" aria-hidden="true"></i><i class="fas fa-eye-slash ob-ls-eye-off" aria-hidden="true"></i>
                                <span class="ob-ls-col-name">{{ $col['label'] }}</span>
                            </label>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>
        @endif
        @if ($exports !== [])
            {{-- Out tray: exports of what the sheet shows (search, sort, columns). --}}
            <span class="ob-ls-out" role="group" aria-label="{{ __('list_search.export') }}">
                @foreach ($exports as $export)
                    <a class="ob-ls-tab ob-ls-out-tab" href="{{ $export['url'] }}"
                        title="{{ __('list_search.export_'.$export['format']) }}" aria-label="{{ __('list_search.export_'.$export['format']) }}">
                        <i class="fas {{ $export['icon'] }}" aria-hidden="true"></i>
                        <span aria-hidden="true">{{ strtoupper($export['format']) }}</span>
                    </a>
                @endforeach
            </span>
            {{-- Narrow page: the same exports in one dropdown (the strip would wrap and float). --}}
            <details class="ob-ls-out-menu">
                <summary class="ob-ls-tab ob-ls-out-tab">
                    <i class="fas fa-file-export" aria-hidden="true"></i>
                    <span>{{ __('list_search.export') }}</span>
                    <i class="fas fa-caret-down" aria-hidden="true"></i>
                </summary>
                <div class="ob-ls-out-list">
                    @foreach ($exports as $export)
                        <a href="{{ $export['url'] }}"><i class="fas {{ $export['icon'] }}" aria-hidden="true"></i> {{ __('list_search.export_'.$export['format']) }}</a>
                    @endforeach
                </div>
            </details>
        @endif
    </form>
    {{ $slot }}
</div>

    {{-- ── Saved searches: book markers on a sheet, in a side panel ──────── --}}
    <aside class="ob-ls-panel" id="ob-ls-panel-{{ $key }}" aria-label="{{ __('list_search.saved') }}" hidden>
        <div class="ob-ls-paper">
        <div class="ob-ls-panel-head">
            <h2 class="h6 m-0">{{ __('list_search.saved') }}</h2>
            <button type="button" class="btn btn-sm btn-link" data-ob-ls-new-toggle aria-expanded="false" aria-controls="ob-ls-save-{{ $key }}"
                title="{{ __('list_search.save_title') }}" aria-label="{{ __('list_search.save_title') }}">
                <i class="fas fa-plus" aria-hidden="true"></i>
            </button>
            <button type="button" class="btn btn-sm btn-link" data-ob-ls-pin aria-pressed="false" title="{{ __('list_search.pin') }}" aria-label="{{ __('list_search.pin') }}">
                <i class="fas fa-thumbtack" aria-hidden="true"></i>
            </button>
            <button type="button" class="btn btn-sm btn-link" data-ob-ls-panel-close title="{{ __('list_search.close') }}" aria-label="{{ __('list_search.close') }}">
                <i class="fas fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
        @if ($saved === [])
            <p class="ob-ls-empty">{{ __('list_search.saved_none') }}</p>
        @else
            <ul class="ob-ls-markers">
                @foreach ($saved as $s)
                    <li class="ob-ls-marker @if ($s->is_default) is-default @endif">
                        @if ($s->mine)
                            <form method="POST" action="{{ route('list-search.star', [$key, $s->id]) }}" class="d-inline">
                                @csrf
                                <input type="hidden" name="back" value="{{ $back }}">
                                <button type="submit" class="btn btn-sm btn-link p-0 ob-ls-star" aria-pressed="{{ $s->is_default ? 'true' : 'false' }}"
                                    aria-label="{{ __('list_search.make_default_for', ['name' => $s->name]) }}" title="{{ __('list_search.make_default') }}">
                                    <i class="fas fa-star" aria-hidden="true"></i>
                                </button>
                            </form>
                        @endif
                        <a href="{{ route('list-search.apply', [$key, $s->id, 'back' => $back]) }}" data-ob-ls-pick data-ob-post>{{ $s->name }}</a>
                        @if ($s->share !== 'none')
                            <span class="ob-ls-tag" title="{{ __('list_search.shared') }}"><i class="fas fa-share-nodes" aria-hidden="true"></i><span class="visually-hidden">{{ __('list_search.shared') }}</span></span>
                        @endif
                        @if ($s->mine)
                            <form method="POST" action="{{ route('list-search.destroy', [$key, $s->id]) }}" class="d-inline">
                                @csrf @method('DELETE')
                                <input type="hidden" name="back" value="{{ $back }}">
                                <button type="submit" class="btn btn-sm btn-link p-0" aria-label="{{ __('list_search.delete', ['name' => $s->name]) }}">
                                    <i class="fas fa-trash-can" aria-hidden="true"></i>
                                </button>
                            </form>
                        @endif
                    </li>
                @endforeach
            </ul>
        @endif
        <form method="POST" action="{{ route('list-search.store', $key) }}" class="ob-ls-save" id="ob-ls-save-{{ $key }}" hidden>
            @csrf
            <input type="hidden" name="back" value="{{ $back }}">
            @foreach ($rows as $i => $row)
                @foreach ($row as $part => $v)
                    <input type="hidden" name="c[{{ $i }}][{{ $part }}]" value="{{ $v }}">
                @endforeach
            @endforeach
            @if ($sort)
                <input type="hidden" name="sort" value="{{ $sort }}">
                <input type="hidden" name="dir" value="{{ $dir }}">
            @endif
            <label class="form-label" for="ob-ls-name-{{ $key }}">{{ __('list_search.name') }}</label>
            <input type="text" class="form-control form-control-sm" id="ob-ls-name-{{ $key }}" name="name" maxlength="100" required>
            <label class="form-label mt-2" for="ob-ls-share-{{ $key }}">{{ __('list_search.share') }}</label>
            <select class="form-select form-select-sm" id="ob-ls-share-{{ $key }}" name="share">
                @foreach (['none', 'section', 'all'] as $share)
                    <option value="{{ $share }}">{{ __('list_search.share_'.$share) }}</option>
                @endforeach
            </select>
            <div class="form-check mt-2">
                <input class="form-check-input" type="checkbox" name="with_columns" value="1" id="ob-ls-cols-keep-{{ $key }}">
                <label class="form-check-label" for="ob-ls-cols-keep-{{ $key }}">{{ __('list_search.columns') }}</label>
            </div>
            <button type="submit" class="btn btn-sm btn-primary mt-2">{{ __('list_search.save') }}</button>
        </form>
        </div>
    </aside>
</div>
