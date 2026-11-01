<?php

namespace App\Http\Controllers;

use App\Services\CompanyService;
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

    public function index(Request $request): View
    {
        $search = trim((string) $request->string('q'));
        $type = (string) $request->string('type', 'ALL');

        $items = $this->buildFilteredQuery($request)->paginate(50)->withQueryString();

        $types = DB::table('type_company')->orderBy('TC_LIBELLE')->get(['TC_CODE', 'TC_LIBELLE']);

        return view('company.index', compact('items', 'search', 'type', 'types')
            + ['columns' => $this->companyColumns()]);
    }

    /**
     * Section-scoped, searched/typed company query shared by the list and the
     * exports. Pagination is applied by the caller.
     */
    private function buildFilteredQuery(Request $request): Builder
    {
        $sectionId = (int) auth()->user()->P_SECTION;
        $search = trim((string) $request->string('q'));
        $type = (string) $request->string('type', 'ALL');

        $query = DB::table('company as c')
            ->leftJoin('type_company as tc', 'c.TC_CODE', '=', 'tc.TC_CODE')
            ->where('c.S_ID', $sectionId)
            ->select(
                'c.C_ID', 'c.C_NAME', 'c.C_EMAIL', 'c.C_PHONE',
                'c.C_CITY', 'c.C_ZIP_CODE', 'c.TC_CODE',
                'tc.TC_LIBELLE'
            )
            ->orderBy('c.C_NAME');

        if ($search !== '') {
            $query->where(function ($q) use ($search): void {
                $q->where('c.C_NAME', 'like', "%{$search}%")
                    ->orWhere('c.C_CONTACT_NAME', 'like', "%{$search}%")
                    ->orWhere('c.C_EMAIL', 'like', "%{$search}%");
            });
        }

        if ($type !== 'ALL') {
            $query->where('c.TC_CODE', $type);
        }

        return $query;
    }

    public function exportXls(Request $request)
    {
        return $this->export($request, 'xlsx');
    }

    public function exportCsv(Request $request)
    {
        return $this->export($request, 'csv');
    }

    private function export(Request $request, string $format)
    {
        $service = new TableExportService;
        // 'nom' is alwaysVisible, so resolveColumns skips it: prepend it.
        $columns = $service->resolveColumns($this->companyColumns(), $request, [
            ['Nom', fn ($c) => $c->C_NAME ?? ''],
        ]);

        $items = $this->buildFilteredQuery($request)->get();
        $filename = 'Clients_'.date('Ymd');

        return $format === 'csv'
            ? $service->toCsv($columns, $items, $filename)
            : $service->toXlsx($columns, $items, $filename, ['sheetTitle' => 'Clients', 'freezeHeader' => true]);
    }

    private function companyColumns(): array
    {
        return [
            ['key' => 'nom', 'label' => 'Nom', 'type' => 'text', 'value' => fn ($c) => $c->C_NAME, 'alwaysVisible' => true, 'sortField' => 'C_NAME', 'mobile' => true],
            ['key' => 'type', 'label' => 'Type', 'type' => 'text', 'value' => fn ($c) => $c->TC_LIBELLE ?? $c->TC_CODE ?? __('common.empty_value'), 'mobile' => false, 'exportable' => true, 'exportValue' => fn ($c) => $c->TC_LIBELLE ?? $c->TC_CODE ?? ''],
            ['key' => 'ville', 'label' => 'Ville', 'type' => 'text', 'value' => fn ($c) => $c->C_CITY ? $c->C_CITY.($c->C_ZIP_CODE ? ' ('.$c->C_ZIP_CODE.')' : '') : __('common.empty_value'), 'mobile' => false, 'exportable' => true, 'exportValue' => fn ($c) => $c->C_CITY ?? ''],
            ['key' => 'telephone', 'label' => 'Téléphone', 'type' => 'html', 'value' => fn ($c) => $c->C_PHONE ? '<a href="tel:'.e($c->C_PHONE).'" class="text-decoration-none">'.e($c->C_PHONE).'</a>' : __('common.empty_value'), 'mobile' => false, 'exportable' => true, 'exportValue' => fn ($c) => $c->C_PHONE ?? ''],
            ['key' => 'email', 'label' => 'E-mail', 'type' => 'html', 'value' => fn ($c) => $c->C_EMAIL ? '<a href="mailto:'.e($c->C_EMAIL).'" class="text-decoration-none">'.e($c->C_EMAIL).'</a>' : __('common.empty_value'), 'mobile' => false, 'exportable' => true, 'exportValue' => fn ($c) => $c->C_EMAIL ?? ''],
        ];
    }
}
