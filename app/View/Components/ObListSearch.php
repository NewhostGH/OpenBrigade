<?php

/*
 * OpenBrigade
 * Copyright (C) 2026 Maximilian NEU
 *
 * This program is free software; you can redistribute it and/or modify
 * it under the terms of the GNU General Public License as published by
 * the Free Software Foundation; either version 2 of the License, or
 * (at your option) any later version.
 *
 * This program is distributed in the hope that it will be useful,
 * but WITHOUT ANY WARRANTY; without even the implied warranty of
 * MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
 * GNU General Public License for more details.
 *
 * You should have received a copy of the GNU General Public License
 * along with this program; if not, see <https://www.gnu.org/licenses/>.
 */

namespace App\View\Components;

use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;
use App\Services\ListSearch\ListPreferenceService;
use App\Services\ListSearch\ListSearchService;
use App\Services\SectionScopeService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * List search (UI plan D2.2): criteria rows as index cards clipped above the
 * sheet, the column picker as a strip of paper tabs, and saved searches as
 * book markers in a side panel.
 *
 *   <x-ob-list-search :list="$searchList" :action="route('vehicle.index')"
 *       :export-xls-url="route('vehicle.export.xls')" :export-csv-url="…" :export-pdf-url="…"
 *       :keep="['alert']">
 *       <x-ob-commandbar …>…</x-ob-commandbar>
 *   </x-ob-list-search>
 *
 * The criteria form is a GET on $action; the list's controller applies it
 * with ListSearchService::apply() and reads the columns with
 * ListPreferenceService::columns().
 */
class ObListSearch extends Component
{
    /** @var list<array{key: string, label: string, type: string, ops: array<string, string>, options: array<string, string>}> */
    public array $fields = [];

    /** @var list<array{f: string, o: string, v: string, l: string}> */
    public array $rows = [];

    /** @var list<string> active criteria in words, for the folded card */
    public array $summary = [];

    /** @var list<array{key: string, label: string, shown: bool}> */
    public array $columns = [];

    /** @var list<\stdClass> */
    public array $saved = [];

    /** @var list<array{format: string, icon: string, url: string}> */
    public array $exports = [];

    public string $key;

    /** Search bar text. */
    public string $quick = '';

    public ?string $sort;

    public ?string $dir;

    /** Current path + query, where saving and picking come back to. */
    public string $back;

    /** « Effacer »: the list with no criteria at all (`cs=1`: defaults off), page params kept. */
    public string $clearUrl;

    /** @var array<string, string> page params carried by the form and the exports */
    public array $kept = [];

    public function __construct(
        Request $request,
        ListSearchService $search,
        ListPreferenceService $prefs,
        SectionScopeService $scope,
        public ListDefinition $list,
        public string $action,
        ?string $exportXlsUrl = null,
        ?string $exportCsvUrl = null,
        ?string $exportPdfUrl = null,
        array $keep = [],
        public bool $columnsTab = true,
    ) {
        $this->quick = $search->quick($request);
        // Page params outside the search (a toggle, a period…) survive a search.
        foreach (array_unique([...$keep, 'perPage']) as $name) {
            $value = $request->input($name);
            if (is_scalar($value) && (string) $value !== '') {
                $this->kept[$name] = (string) $value;
            }
        }
        // Exports follow the current search and sort (the list applies them).
        // `cs=1` (criteria set by the user) is kept: it turns the list's default criteria off.
        $keep = $this->kept + ($request->has('cs') ? ['cs' => 1] : []) + array_filter([
            'q' => $this->quick,
            'c' => $request->input('c'),
            'sort' => $request->input('sort'),
            'dir' => $request->input('dir'),
        ], fn ($v) => $v !== null && $v !== '' && $v !== []);
        foreach (['xls' => [$exportXlsUrl, 'fa-file-excel'], 'csv' => [$exportCsvUrl, 'fa-file-csv'], 'pdf' => [$exportPdfUrl, 'fa-file-pdf']] as $format => [$url, $icon]) {
            if ($url !== null && $url !== '') {
                $glue = str_contains($url, '?') ? '&' : '?';
                $this->exports[] = [
                    'format' => $format,
                    'icon' => $icon,
                    'url' => $url.($keep ? $glue.http_build_query($keep) : ''),
                ];
            }
        }

        $this->key = $list->key();
        $pid = (int) auth()->user()?->P_ID;

        foreach ($list->fields() as $field) {
            if (! $field->searchable) {
                continue;
            }
            $this->fields[] = [
                'key' => $field->key,
                'label' => $search->fieldName($list, $field),
                'type' => $field->type,
                'ops' => collect($field->operators())->mapWithKeys(fn ($op) => [$op => __("list_search.op_{$op}")])->all(),
                'options' => $field->type === ListField::BOOL
                    ? ['1' => __('list_search.yes'), '0' => __('list_search.no')]
                    : collect($field->options)->map(fn ($label) => self::label((string) $label))->all(),
            ];
        }

        $this->rows = $search->criteria($list, $request);
        $byKey = collect($this->fields)->keyBy('key');
        foreach ($this->rows as $i => $row) {
            $field = $byKey[$row['f']] ?? null;
            if ($field === null) {
                continue;
            }
            $value = match (true) {
                in_array($row['o'], ['empty', 'not_empty'], true) => '',
                isset($field['options'][$row['v']]) => trim($field['options'][$row['v']], " \u{00A0}"),
                $field['type'] === ListField::DATE => Carbon::parse($row['v'])->format('d/m/Y'),
                default => '« '.$row['v'].' »',
            };
            $this->summary[] = trim(($i > 0 ? __('list_search.link_'.$row['l']).' ' : '')
                .$field['label'].' '.($field['ops'][$row['o']] ?? $row['o']).' '.$value);
        }

        if ($this->quick !== '') {
            array_unshift($this->summary, __('list_search.quick_summary', ['q' => $this->quick]));
        }

        $shown = $prefs->columns($list, $pid);
        $all = $search->fieldMap($list);
        foreach ($shown as $k) {
            $this->columns[] = ['key' => $k, 'label' => $search->fieldName($list, $all[$k]), 'shown' => true];
        }
        foreach ($all as $k => $field) {
            if ($field->showable && ! in_array($k, $shown, true)) {
                $this->columns[] = ['key' => $k, 'label' => $search->fieldName($list, $field), 'shown' => false];
            }
        }

        $this->saved = $prefs->savedSearches($list, $pid, $scope->baseVisibleSectionIds());
        $this->sort = is_string($request->input('sort')) ? $request->input('sort') : null;
        $this->dir = $request->input('dir') === 'desc' ? 'desc' : ($this->sort ? 'asc' : null);
        $this->clearUrl = $action.(str_contains($action, '?') ? '&' : '?').http_build_query($this->kept + ['cs' => 1]);
        $this->back = '/'.ltrim($request->path(), '/').($request->getQueryString() ? '?'.$request->getQueryString() : '');
    }

    /**
     * A label is a translation key or plain text (a DB value such as a type name
     * or a log level): plain text that happens to name a lang file (« error »)
     * would come back as an array.
     */
    private static function label(string $label): string
    {
        $text = __($label);

        return is_string($text) ? $text : $label;
    }

    public function render(): View
    {
        return view('components.ob-list-search');
    }
}
