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
    Mass actions of a list, inside the footer « Actions » panel:
    « Modifier la sélection » (one field, one value) and « Supprimer la sélection ».
    Its controls join the table's bulk form ({tableId}_form, where the row
    checkboxes are) and post to /lists/{key}/bulk.
    @include('components.partials.ob-list-bulk', ['list' => $searchList, 'tableId' => 'materielTable'])
--}}
@php
    /** @var \App\Services\ListSearch\ListDefinition&\App\Services\ListSearch\HasBulkActions $list */
    $obBulkSearch = app(\App\Services\ListSearch\ListSearchService::class);
    $obBulkForm = $tableId.'_form';
    $obBulkOn = $list instanceof \App\Services\ListSearch\HasBulkActions && auth()->user()->hasPermission($list->bulkPermission());
    $obBulkFields = $obBulkOn ? $list->bulkFields() : [];
    $obBulkLabel = function (string $l): string { $t = __($l); return is_string($t) ? $t : $l; };
@endphp
@if ($obBulkOn)
<div class="ob-bulk" data-ob-bulk>
    <input type="hidden" name="back" value="{{ request()->getRequestUri() }}" form="{{ $obBulkForm }}">
    @if ($obBulkFields !== [])
        <details class="ob-bulk-edit">
            <summary class="btn btn-sm btn-light"><i class="fas fa-pen me-1" aria-hidden="true"></i>{{ __('components.bulk_edit') }}</summary>
            <label class="form-label small mb-0 mt-2" for="{{ $tableId }}_bulkField">{{ __('components.bulk_edit_field') }}</label>
            <select id="{{ $tableId }}_bulkField" name="field" form="{{ $obBulkForm }}" class="form-select form-select-sm" data-ob-bulk-field>
                @foreach ($obBulkFields as $f)
                    <option value="{{ $f->key }}">{{ $obBulkSearch->fieldName($list, $f) }}</option>
                @endforeach
            </select>
            <span class="form-label small d-block mb-0 mt-2">{{ __('components.bulk_edit_value') }}</span>
            @foreach ($obBulkFields as $i => $f)
                <div data-ob-bulk-value="{{ $f->key }}" @if ($i > 0) hidden @endif>
                    @if ($f->options !== [] || $f->type === \App\Services\ListSearch\ListField::BOOL)
                        <select name="value[{{ $f->key }}]" form="{{ $obBulkForm }}" class="form-select form-select-sm"
                            aria-label="{{ __('components.bulk_edit_value') }}" @if ($i > 0) disabled @endif>
                            @if ($f->type === \App\Services\ListSearch\ListField::BOOL)
                                <option value="1">{{ __('list_search.yes') }}</option>
                                <option value="0">{{ __('list_search.no') }}</option>
                            @else
                                <option value="">{{ __('common.empty_value') }}</option>
                                @foreach ($f->options as $v => $l)
                                    <option value="{{ $v }}">{{ trim($obBulkLabel((string) $l), " \u{00A0}") }}</option>
                                @endforeach
                            @endif
                        </select>
                    @else
                        <input name="value[{{ $f->key }}]" form="{{ $obBulkForm }}" class="form-control form-control-sm"
                            aria-label="{{ __('components.bulk_edit_value') }}" @if ($i > 0) disabled @endif
                            type="{{ match ($f->type) { 'number' => 'number', 'date' => 'date', default => 'text' } }}">
                    @endif
                </div>
            @endforeach
            <button type="submit" form="{{ $obBulkForm }}" name="bulk" value="update" class="btn btn-sm btn-primary mt-2"
                formaction="{{ route('list-search.bulk', $list->key()) }}">{{ __('components.bulk_edit_apply') }}</button>
        </details>
    @endif
    <button type="submit" form="{{ $obBulkForm }}" name="bulk" value="delete" class="btn btn-sm btn-outline-danger"
        formaction="{{ route('list-search.bulk', $list->key()) }}" data-confirm="{{ method_exists($list, 'bulkDeleteLabel') ? __($list->bulkDeleteLabel().'_confirm') : __('components.bulk_delete_confirm') }}">
        <i class="fas fa-trash me-1" aria-hidden="true"></i>{{ method_exists($list, 'bulkDeleteLabel') ? __($list->bulkDeleteLabel()) : __('components.bulk_delete') }}
    </button>
</div>
@endif
