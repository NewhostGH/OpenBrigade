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

use App\Http\Controllers\Concerns\FormModals;
use App\Http\Controllers\Concerns\UsesListSearch;
use App\Services\CompanyService;
use App\Services\ListSearch\Lists\CompanyList;
use App\Services\TableExportService;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use stdClass;

class CompanyController extends Controller
{
    use FormModals;
    use UsesListSearch;

    public function __construct(private readonly CompanyService $companies) {}

    // ── Add / edit / delete (#120, legacy ins_company.php / upd_company.php) ──

    public function create(Request $request): View
    {
        $sections = $this->companies->sections($request->user());
        abort_if($sections->isEmpty(), 403);

        return view('company.form', ['company' => null, 'editable' => true, 'canDelete' => false, 'roles' => [], 'candidates' => collect(),
            'canRoles' => false, 'sections' => $sections] + $this->companies->lookups(null));
    }

    public function store(Request $request): RedirectResponse
    {
        $id = $this->companies->save(null, $this->validated($request), $request->user());

        return redirect()->route('company.edit', $id)->with('success', __('company.saved'));
    }

    public function edit(Request $request, int $id): View
    {
        $user = $request->user();
        $company = $this->find($id);
        $editable = $this->companies->canEdit($user, $company);
        abort_unless($editable || $user->hasPermissionInSection(29, (int) $company->S_ID), 403);
        $canRoles = $this->companies->canManageRoles($user, $company);
        $sections = $this->companies->sections($user);
        if ($sections->where('S_ID', $company->S_ID)->isEmpty()) {
            $sections = DB::table('section')->where('S_ID', $company->S_ID)->get(['S_ID', 'S_CODE', 'S_DESCRIPTION'])->merge($sections);
        }

        return view('company.form', [
            'company' => $company, 'editable' => $editable, 'canDelete' => $this->companies->canDelete($user, $company),
            'roles' => (int) $company->C_ID > 0 ? $this->companies->roles($company) : [], 'canRoles' => $canRoles,
            'candidates' => $canRoles ? $this->companies->roleCandidates($company) : collect(), 'sections' => $sections,
        ] + $this->companies->lookups($company));
    }

    public function update(Request $request, int $id): RedirectResponse
    {
        $company = $this->find($id);
        abort_unless($this->companies->canEdit($request->user(), $company), 403);
        $this->companies->save($company, $this->validated($request, $company), $request->user());

        return redirect()->route('company.edit', $id)->with('success', __('company.saved'));
    }

    public function roles(Request $request, int $id): RedirectResponse
    {
        $company = $this->find($id);
        abort_unless($this->companies->canManageRoles($request->user(), $company), 403);
        $data = $request->validate(['roles' => ['nullable', 'array'], 'roles.*' => ['nullable', 'integer', Rule::exists('pompier', 'P_ID')]]);
        $this->companies->saveRoles($company, $data['roles'] ?? []);

        return redirect()->route('company.edit', $id)->with('success', __('company.roles_saved'));
    }

    public function destroy(Request $request, int $id): RedirectResponse
    {
        $company = $this->find($id);
        abort_unless($this->companies->canDelete($request->user(), $company), 403);
        $this->companies->delete($company);

        return redirect()->route('company.index')->with('success', __('company.deleted'));
    }

    private function find(int $id): stdClass
    {
        $company = $this->companies->company($id);
        abort_if($company === null, 404);

        return $company;
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?stdClass $company = null): array
    {
        $sections = $this->companies->sections($request->user())->pluck('S_ID')->all();
        if ($company !== null) {
            $sections[] = (int) $company->S_ID; // a member editing their own client keeps its section
        }

        return $request->validate([
            'TC_CODE' => ['required', 'string', Rule::exists('type_company', 'TC_CODE')],
            'C_NAME' => ['required', 'string', 'max:50'],
            'S_ID' => ['required', 'integer', Rule::in($sections)],
            'C_PARENT' => ['nullable', 'integer', Rule::exists('company', 'C_ID')],
            'C_DESCRIPTION' => ['nullable', 'string', 'max:80'],
            'C_SIRET' => ['nullable', 'string', 'max:20', 'regex:/^[0-9 ]*$/'],
            'C_ADDRESS' => ['nullable', 'string', 'max:150'],
            'C_ZIP_CODE' => ['nullable', 'string', 'max:10'],
            'C_CITY' => ['nullable', 'string', 'max:30'],
            'C_CONTACT_NAME' => ['nullable', 'string', 'max:50'],
            'C_PHONE' => ['nullable', 'string', 'max:30'],
            'C_FAX' => ['nullable', 'string', 'max:20'],
            'C_EMAIL' => ['nullable', 'email', 'max:60'],
        ], ['C_NAME.required' => __('company.name_required')]);
    }

    public function index(Request $request, CompanyList $list): View
    {
        $this->formModal($request, add: [fn () => $this->create($request), ['permission:29', 'feature:client']]);
        $items = $this->buildFilteredQuery($request, $list)->paginate($this->perPage($request))->withQueryString();

        return view('company.index', [
            'items' => $items,
            'searchList' => $list,
            'perPage' => $this->perPage($request),
            'columns' => $this->shownColumns($list, $this->companyColumns()),
        ]);
    }

    /**
     * Section-scoped company query with the list search, shared by
     * the list and the exports.
     */
    private function buildFilteredQuery(Request $request, CompanyList $list): Builder
    {
        $query = DB::table('company as c')
            ->leftJoin('type_company as tc', 'c.TC_CODE', '=', 'tc.TC_CODE')
            ->where('c.S_ID', (int) auth()->user()->P_SECTION)
            ->select(
                'c.C_ID', 'c.C_NAME', 'c.C_EMAIL', 'c.C_PHONE', 'c.C_CONTACT_NAME',
                'c.C_CITY', 'c.C_ZIP_CODE', 'c.TC_CODE',
                'tc.TC_LIBELLE'
            );

        return $this->listSearch($query, $list, $request, fn ($q) => $q->orderBy('c.C_NAME'));
    }

    public function exportXls(Request $request, CompanyList $list)
    {
        return $this->export($request, $list, 'xlsx');
    }

    public function exportCsv(Request $request, CompanyList $list)
    {
        return $this->export($request, $list, 'csv');
    }

    public function exportPdf(Request $request, CompanyList $list)
    {
        return $this->export($request, $list, 'pdf');
    }

    private function export(Request $request, CompanyList $list, string $format)
    {
        $service = new TableExportService;
        $columns = $this->exportColumns($list, $this->companyColumns());
        $items = $this->buildFilteredQuery($request, $list)->get();
        $filename = 'Clients_'.date('Ymd');

        return match ($format) {
            'csv' => $service->toCsv($columns, $items, $filename),
            'pdf' => $service->toPdf($columns, $items, $filename, 'Clients'),
            default => $service->toXlsx($columns, $items, $filename, ['sheetTitle' => 'Clients', 'freezeHeader' => true]),
        };
    }

    private function companyColumns(): array
    {
        $empty = __('common.empty_value');
        $text = fn (string $key, string $prop) => [
            'key' => $key, 'sortField' => $key, 'label' => __('company.col_'.['nom' => 'name', 'contact' => 'contact', 'cp' => 'zip'][$key]), 'type' => 'text',
            'value' => fn ($c) => ($c->{$prop} ?? '') !== '' ? $c->{$prop} : $empty, 'exportValue' => fn ($c) => $c->{$prop} ?? '',
        ];

        return [
            $text('nom', 'C_NAME'),
            ['key' => 'type', 'sortField' => 'type', 'label' => __('company.col_type'), 'type' => 'text',
                'value' => fn ($c) => $c->TC_LIBELLE ?? $c->TC_CODE ?? $empty, 'exportValue' => fn ($c) => $c->TC_LIBELLE ?? $c->TC_CODE ?? ''],
            $text('contact', 'C_CONTACT_NAME'),
            ['key' => 'ville', 'sortField' => 'ville', 'label' => __('company.col_city'), 'type' => 'text',
                'value' => fn ($c) => $c->C_CITY ? $c->C_CITY.($c->C_ZIP_CODE ? ' ('.$c->C_ZIP_CODE.')' : '') : $empty, 'exportValue' => fn ($c) => $c->C_CITY ?? ''],
            $text('cp', 'C_ZIP_CODE'),
            ['key' => 'telephone', 'sortField' => 'telephone', 'label' => __('company.col_phone'), 'type' => 'html',
                'value' => fn ($c) => $c->C_PHONE ? '<a href="tel:'.e($c->C_PHONE).'" class="text-decoration-none">'.e($c->C_PHONE).'</a>' : $empty, 'exportValue' => fn ($c) => $c->C_PHONE ?? ''],
            ['key' => 'email', 'sortField' => 'email', 'label' => __('company.col_email'), 'type' => 'html',
                'value' => fn ($c) => $c->C_EMAIL ? '<a href="mailto:'.e($c->C_EMAIL).'" class="text-decoration-none">'.e($c->C_EMAIL).'</a>' : $empty, 'exportValue' => fn ($c) => $c->C_EMAIL ?? ''],
        ];
    }
}
