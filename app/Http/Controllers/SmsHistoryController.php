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

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\UsesListSearch;
use App\Services\ListSearch\Lists\SmsHistoryList;
use App\Services\SectionScopeService;
use App\Services\SmsHistoryService;
use App\Support\Typography;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * SMS history: native successor to legacy `histo_sms.php` ("Historique SMS").
 * Read-only listing gated by permission 23 (send SMS) and section-scoped
 * through {@see SectionScopeService}.
 */
class SmsHistoryController extends Controller
{
    use UsesListSearch;

    public function __construct(
        private readonly SmsHistoryService $service,
        private readonly SectionScopeService $scope,
    ) {}

    public function index(Request $request, SmsHistoryList $list): View
    {
        $sectionId = $this->scope->sectionFilter($request);
        // Old links may still carry ?from= / ?to=; the list search « Date » replaces them.
        [$from, $to] = $request->hasAny(['from', 'to']) ? $this->parseRange($request) : [null, null];
        $perPage = $this->perPage($request);

        $items = $this->service->history($sectionId, $from, $to, $perPage,
            fn ($q) => $this->listSearch($q, $list, $request, fn ($q) => $q->orderByDesc('s.S_DATE')));

        return view('communication.sms-history', [
            'items' => $items,
            'searchList' => $list,
            'perPage' => $perPage,
            'columns' => $this->shownColumns($list, $this->columns()),
        ]);
    }

    /**
     * Display columns for the SMS history table (ob-table schema).
     *
     * @return array<int,array<string,mixed>>
     */
    private function columns(): array
    {
        return [
            ['key' => 'name', 'sortField' => 'name', 'label' => __('communication.sms_col_name'), 'type' => 'html', 'alwaysVisible' => true,
                'value' => fn ($r) => '<a href="'.route('personnel.show', $r->P_ID).'" class="text-decoration-none fw-semibold">'
                    .e(mb_strtoupper($r->P_NOM ?? '').' '.Str::ucfirst(mb_strtolower($r->P_PRENOM ?? ''))).'</a>'],
            ['key' => 'section', 'sortField' => 'section', 'label' => __('communication.sms_col_section'), 'type' => 'text',
                'value' => fn ($r) => $r->recipient_section ?: __('common.empty_value')],
            ['key' => 'date', 'sortField' => 'date', 'label' => __('communication.sms_col_date'), 'type' => 'text',
                'value' => fn ($r) => $r->S_DATE ? Carbon::parse($r->S_DATE)->format('d/m/Y H:i') : __('common.empty_value')],
            ['key' => 'nb', 'sortField' => 'nb', 'label' => __('communication.sms_col_nb'), 'type' => 'text',
                'value' => fn ($r) => (int) $r->S_NB],
            ['key' => 'account', 'sortField' => 'account', 'label' => __('communication.sms_col_account'), 'type' => 'text',
                'value' => fn ($r) => Typography::join($r->account_code ?? '', $r->S_PROVIDER ?? '') ?: __('common.empty_value')],
            ['key' => 'text', 'sortField' => 'text', 'label' => __('communication.sms_col_text'), 'type' => 'text',
                'value' => fn ($r) => $r->S_TEXTE ?? ''],
        ];
    }

    /**
     * Resolve the inclusive date range, defaulting to the current calendar
     * year. Malformed dates fall back to that default; an inverted range is
     * swapped so the query never silently returns nothing.
     *
     * @return array{0:string,1:string}
     */
    private function parseRange(Request $request): array
    {
        $from = $this->parseDate($request->input('from'), Carbon::create(now()->year, 1, 1));
        $to = $this->parseDate($request->input('to'), Carbon::create(now()->year, 12, 31));

        if ($from > $to) {
            [$from, $to] = [$to, $from];
        }

        return [$from, $to];
    }

    private function parseDate(mixed $value, Carbon $default): string
    {
        $value = is_string($value) ? trim($value) : '';
        if ($value === '') {
            return $default->toDateString();
        }

        foreach (['Y-m-d', 'd/m/Y'] as $fmt) {
            try {
                return Carbon::createFromFormat($fmt, $value)->toDateString();
            } catch (\Exception) {
                // try the next accepted format
            }
        }

        return $default->toDateString();
    }
}
