<?php

namespace App\View\Components;

use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;
use App\Services\ListSearch\ListPreferenceService;
use App\Services\ListSearch\ListSearchService;
use App\Services\SectionScopeService;
use Illuminate\Http\Request;
use Illuminate\View\Component;
use Illuminate\View\View;

/**
 * List search (UI plan D2.2): criteria rows as index cards clipped above the
 * sheet, the column picker as a strip of paper tabs, and saved searches as
 * book markers in a side panel.
 *
 *   <x-ob-list-search :list="$searchList" :action="route('vehicle.index')"
 *       :export-xls-url="route('vehicle.export.xls')" :export-csv-url="…" :export-pdf-url="…">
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

    /** @var list<array{key: string, label: string, shown: bool}> */
    public array $columns = [];

    /** @var list<\stdClass> */
    public array $saved = [];

    /** @var list<array{format: string, icon: string, url: string}> */
    public array $exports = [];

    public string $key;

    public ?string $sort;

    public ?string $dir;

    /** Current path + query, where saving and picking come back to. */
    public string $back;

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
    ) {
        // Exports follow the current search and sort (the list applies them).
        $keep = array_filter([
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
                'label' => __($field->label),
                'type' => $field->type,
                'ops' => collect($field->operators())->mapWithKeys(fn ($op) => [$op => __("list_search.op_{$op}")])->all(),
                'options' => $field->type === ListField::BOOL
                    ? ['1' => __('list_search.yes'), '0' => __('list_search.no')]
                    : collect($field->options)->map(fn ($label) => __($label))->all(),
            ];
        }

        $this->rows = $search->criteria($list, $request);

        $shown = $prefs->columns($list, $pid);
        $all = $search->fieldMap($list);
        foreach ($shown as $k) {
            $this->columns[] = ['key' => $k, 'label' => __($all[$k]->label), 'shown' => true];
        }
        foreach ($all as $k => $field) {
            if (! in_array($k, $shown, true)) {
                $this->columns[] = ['key' => $k, 'label' => __($field->label), 'shown' => false];
            }
        }

        $this->saved = $prefs->savedSearches($list, $pid, $scope->baseVisibleSectionIds());
        $this->sort = is_string($request->input('sort')) ? $request->input('sort') : null;
        $this->dir = $request->input('dir') === 'desc' ? 'desc' : ($this->sort ? 'asc' : null);
        $this->back = '/'.ltrim($request->path(), '/').($request->getQueryString() ? '?'.$request->getQueryString() : '');
    }

    public function render(): View
    {
        return view('components.ob-list-search');
    }
}
