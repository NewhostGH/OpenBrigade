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
use App\Http\Requests\SaveBillableElementRequest;
use App\Models\BillableElement;
use App\Models\BillableElementType;
use App\Services\ListSearch\Lists\BillableElementList;
use App\Services\SectionScopeService;
use App\Support\Money;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Billable elements (legacy element_facturable.php): per-section catalogue of
 * invoice lines with a default price. Permission 29 (Comptabilité) is checked
 * on the route for the active section and again for the row's own section.
 */
class BillableElementController extends Controller
{
    use UsesListSearch;

    public function __construct(private readonly SectionScopeService $scope) {}

    public function index(Request $request, BillableElementList $list): View
    {
        $sectionId = null;

        $query = BillableElement::query()->with(['type', 'section']);
        $this->scope->apply($query, 'S_ID', $sectionId, subsections: false);
        $this->listSearch($query, $list, $request, fn ($q) => $q->orderBy('TEF_CODE')->orderBy('EF_NAME'));
        $types = BillableElementType::query()->orderBy('TEF_NAME')->get();
        $currency = Money::symbol();

        return view('billable-element.index', [
            'items' => $query->get(),
            'types' => $types,
            'sectionId' => $sectionId,
            'defaultSectionId' => $this->scope->defaultSectionId(),
            'currency' => $currency,
            'searchList' => $list,
            'columns' => $this->columns($list, $currency),
        ]);
    }

    /** @return list<array<string,mixed>> */
    private function columns(BillableElementList $list, string $currency): array
    {
        $all = [
            ['key' => 'type', 'sortField' => 'type', 'label' => __('billable_element.col_type'), 'type' => 'text',
                'value' => fn ($e) => data_get($e, 'type.TEF_NAME', $e->TEF_CODE)],
            ['key' => 'name', 'sortField' => 'name', 'label' => __('billable_element.col_name'), 'type' => 'text',
                'value' => fn ($e) => $e->EF_NAME],
            ['key' => 'price', 'sortField' => 'price', 'label' => __('billable_element.col_price'), 'type' => 'html',
                'value' => fn ($e) => '<span class="ob-price">'.e(number_format($e->EF_PRICE, 2, ',', ' ').' '.$currency).'</span>',
                'exportValue' => fn ($e) => number_format($e->EF_PRICE, 2, ',', '')],
        ];
        array_unshift($all, ['key' => 'section', 'sortField' => 'section', 'label' => __('billable_element.col_section'), 'type' => 'text',
            'value' => fn ($e) => data_get($e, 'section.S_CODE', __('common.empty_value'))]);

        return $this->shownColumns($list, $all);
    }

    public function store(SaveBillableElementRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['S_ID'] = $this->authorizedSection($data['S_ID'] ?? null);

        BillableElement::create($data);

        return $this->backToList($data['S_ID'])->with('success', __('billable_element.created'));
    }

    public function update(SaveBillableElementRequest $request, BillableElement $billableElement): RedirectResponse
    {
        $this->authorizeSection($billableElement->S_ID);
        $data = $request->validated();
        $data['S_ID'] = $this->authorizedSection($data['S_ID'] ?? $billableElement->S_ID);

        $billableElement->update($data);

        return $this->backToList($data['S_ID'])->with('success', __('billable_element.updated'));
    }

    public function destroy(BillableElement $billableElement): RedirectResponse
    {
        $sectionId = $this->authorizeSection($billableElement->S_ID);
        $billableElement->delete();

        return $this->backToList($sectionId)->with('success', __('billable_element.deleted'));
    }

    /** A submitted target section, forced inside the visible set, then authorized. */
    private function authorizedSection(?int $sectionId): int
    {
        return $this->authorizeSection($this->scope->coerce($sectionId) ?? 0);
    }

    /** Abort unless the section is visible to the user and grants F_ID 29 there. */
    private function authorizeSection(int $sectionId): int
    {
        abort_unless(
            $this->scope->allows($sectionId) && auth()->user()->hasPermissionInSection(29, $sectionId),
            403
        );

        return $sectionId;
    }

    private function backToList(int $sectionId): RedirectResponse
    {
        return redirect()->route('billable-element.index');
    }
}
