<?php

namespace App\Http\Controllers;

use App\Models\Section;
use App\Models\SectionStopEvenement;
use App\Models\User;
use App\Services\GeocodingService;
use App\Services\SectionRoleService;
use App\Services\SectionScopeService;
use App\Services\UploadSecurityService;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrganizationController extends Controller
{
    /**
     * Fixed reference data for the Agréments & Médailles tab.
     * 'type' => 'period' uses Début/Fin columns.
     * 'type' => 'medal'  uses Délivrée le / Agrafe (A_DEBUT / A_COMMENT).
     */
    private const AGREMENT_CATEGORIES = [
        [
            'key' => 'securite_civile', 'label' => 'Agréments de sécurité civile', 'type' => 'period',
            'items' => [
                ['code' => 'A-Aqua', 'label' => 'Sauvetage aquatique'],
                ['code' => 'A1',     'label' => 'Opérations de secours à personnes et sauvetage'],
                ['code' => 'A2',     'label' => 'Recherche cynophile'],
                ['code' => 'B',      'label' => 'Actions de soutien aux populations sinistrées'],
                ['code' => 'C',      'label' => 'Encadrement des bénévoles lors des actions de soutien'],
                ['code' => 'D',      'label' => 'Availabilitysitif prévisionnel de secours - agrément'],
                ['code' => 'D-Aqua', 'label' => 'Sécurité de la pratique des activités aquatiques'],
            ],
        ],
        [
            'key' => 'conv_missions', 'label' => 'Conventions de missions', 'type' => 'period',
            'items' => [
                ['code' => '37', 'label' => 'Missions de secours d\'urgence aux personnes'],
                ['code' => '38', 'label' => 'Actions de soutien aux populations et de formation'],
            ],
        ],
        [
            'key' => 'conv_specifiques', 'label' => 'Conventions spécifiques', 'type' => 'period',
            'items' => [
                ['code' => 'AUTRE', 'label' => 'Convention Spécifique autre'],
                ['code' => 'CUMP',  'label' => 'Convention CUMP'],
                ['code' => 'ERDF',  'label' => 'Convention avec ERDF'],
                ['code' => 'PCS',   'label' => 'Convention Plans Communaux de Sauvegarde'],
                ['code' => 'PREF',  'label' => 'Convention avec la Préfecture'],
                ['code' => 'SNCF',  'label' => 'Convention avec la SNCF'],
                ['code' => 'TRIP',  'label' => 'Convention tripartite'],
            ],
        ],
        [
            'key' => 'formation_entreprise', 'label' => 'Formation Entreprise', 'type' => 'period',
            'items' => [
                ['code' => 'APS-ASD', 'label' => 'Acteur Prévention Secours / Aide et soins à domicile'],
                ['code' => 'PRAP',    'label' => 'Formation Prévention des Risques liés à l\'Activité Physique'],
                ['code' => 'SST',     'label' => 'Formation Sauveteur Secouriste du Travail'],
            ],
        ],
        [
            'key' => 'formations_secourisme', 'label' => 'Formations au secourisme', 'type' => 'period',
            'items' => [
                ['code' => 'BNSSA',   'label' => 'Formations au B.N.S.S.A'],
                ['code' => 'GQS',     'label' => 'Sensibilisation aux Gestes Qui Sauvent'],
                ['code' => 'PAE-PS',  'label' => 'Formation de formateur aux Premiers Secours'],
                ['code' => 'PAE-PSC', 'label' => 'Formation de formateur en Prévention et Secours Civiques de niveau 1'],
                ['code' => 'PS',      'label' => 'Formation de formateur aux Premiers Secours'],
                ['code' => 'PSC1',    'label' => 'Formation Prévention et Secours Civiques de niveau 1'],
            ],
        ],
        [
            'key' => 'formations_specifiques', 'label' => 'Formations spécifiques', 'type' => 'period',
            'items' => [
                ['code' => 'CE',   'label' => 'Chef d\'équipe'],
                ['code' => 'CP',   'label' => 'Chef de poste'],
                ['code' => 'PSSP', 'label' => 'Premiers Secours Socio-psychologiques'],
                ['code' => 'SC',   'label' => 'Secourisme canin'],
            ],
        ],
        [
            'key' => 'infos_association', 'label' => 'Informations liées à l\'association', 'type' => 'period',
            'items' => [
                ['code' => 'AUT',   'label' => 'Autorisation d\'exercice'],
                ['code' => 'CONTR', 'label' => 'Contribution fédérale'],
                ['code' => 'COTIS', 'label' => 'Dues fédérale'],
            ],
        ],
        [
            'key' => 'medailles', 'label' => 'Médailles collectives', 'type' => 'medal',
            'items' => [
                ['code' => 'CD', 'label' => 'Acte de Courage et de Dévouement'],
                ['code' => 'GO', 'label' => 'Médaille Grand Or de la Sécurité Civile'],
            ],
        ],
    ];

    // ── Organization overview ─────────────────────────────────────────────────

    public function index(Request $request): View
    {
        $user = auth()->user();
        $sectionId = (int) $user->P_SECTION;
        $focusId = (int) $request->query('focus', $sectionId);

        $sections = DB::table('section')
            ->where('S_INACTIVE', 0)
            ->orderBy('S_ORDER')
            ->orderBy('S_CODE')
            ->get(['S_ID', 'S_PARENT', 'S_CODE', 'S_DESCRIPTION', 'S_PHONE', 'S_EMAIL']);

        $memberCounts = $this->memberCounts();

        // Roles held anywhere, grouped by the section they are scoped to.
        // section_id = SectionScopeService::ALL (-1) is the global sentinel
        // (org-wide roles, no section restriction); 0 is the real CIS root
        // section. Feeds the merged organigramme: section hierarchy + roles /
        // members per section + an organisation-wide "Rôles globaux" branch.
        $rolesBySection = DB::table('ob_user_assignment as ua')
            ->join('pompier as p', 'ua.person_id', '=', 'p.P_ID')
            ->join('ob_group as g', 'ua.group_id', '=', 'g.id')
            ->where('g.kind', 'role')
            ->orderBy('g.ordering')
            ->orderBy('p.P_NOM')
            ->get(['ua.section_id', 'p.P_ID', 'p.P_NOM', 'p.P_PRENOM', 'p.P_CODE', 'g.name as role_name'])
            ->groupBy('section_id');

        // Active members grouped by their home section (P_SECTION) so each
        // section node can expand to its individual members: same filter as
        // memberCounts() so the branch size matches the displayed count.
        $membersBySection = DB::table('pompier')
            ->where('P_OLD_MEMBER', 0)
            ->where('GP_ID', '<>', -1)
            ->whereNull('P_FIN')
            ->orderBy('P_NOM')
            ->orderBy('P_PRENOM')
            ->get(['P_ID', 'P_NOM', 'P_PRENOM', 'P_CODE', 'P_SECTION'])
            ->groupBy('P_SECTION');

        // Walk from the -1 virtual node so the org root (S_ID = 0) is the top of
        // the tree, with the sites (S_PARENT = 0) nested beneath it.
        $tree = $this->buildTree($sections, -1, $memberCounts, $rolesBySection, $membersBySection);

        // Org-wide roles (section_id = -1) are surfaced under a dedicated
        // "Rôles globaux" branch at the top of the tree.
        $globalRoles = $this->buildRolesBranch($rolesBySection->get(SectionScopeService::ALL, collect()));

        return view('organization.index', compact('tree', 'globalRoles', 'focusId'));
    }

    // ── Sections list + CRUD ──────────────────────────────────────────────────

    public function sections(): View
    {
        $sections = DB::table('section as s')
            ->leftJoin('section as p', 'p.S_ID', '=', 's.S_PARENT')
            ->orderBy('s.S_ORDER')
            ->orderBy('s.S_CODE')
            ->get([
                's.S_ID', 's.S_PARENT', 's.S_CODE', 's.S_DESCRIPTION', 's.S_CITY',
                's.S_PHONE', 's.S_EMAIL', 's.S_ORDER', 's.S_INACTIVE',
                'p.S_DESCRIPTION as parent_name', 'p.S_CODE as parent_code',
            ])
            ->each(fn ($s) => $s->S_DESCRIPTION = $s->S_DESCRIPTION ?: 'Section '.$s->S_ID);

        $counts = $this->memberCounts();

        return view('organization.sections', compact('sections', 'counts'));
    }

    public function showSection(Section $section): View
    {
        $section->load('parent');

        // Organigramme: every offered role with its holders in this section.
        $roleService = app(SectionRoleService::class);
        $holders = $roleService->holders((int) $section->S_ID);
        $roles = $roleService->rolesShown($holders);
        $offeredRoleIds = $roleService->roles()->pluck('id')->map(fn ($id) => (int) $id)->all();
        $canManageRoles = $this->canManageRoles($section);
        $roleCandidates = $canManageRoles ? $roleService->candidates((int) $section->S_ID) : collect();

        // Agréments from the legacy `agrement` table, keyed by TA_CODE
        $agrementsMap = DB::table('agrement')
            ->where('S_ID', $section->S_ID)
            ->get()
            ->keyBy('TA_CODE');

        $agrementCategories = self::AGREMENT_CATEGORIES;

        // RIB from compte_bancaire
        $rib = DB::table('compte_bancaire')
            ->where('CB_TYPE', 'S')
            ->where('CB_ID', $section->S_ID)
            ->first();

        $memberCount = (int) ($this->memberCounts()[$section->S_ID] ?? 0);

        // Active member headcount (radiation target): excludes already-radiated
        // and external members, mirroring the legacy radier_section selection.
        $activeMemberCount = (int) DB::table('pompier')
            ->where('P_SECTION', $section->S_ID)
            ->where('P_OLD_MEMBER', 0)
            ->where('P_STATUT', '<>', 'EXT')
            ->count();

        // Section event interdictions (section_stop_evenement) + author name.
        $interdictions = DB::table('section_stop_evenement as sse')
            ->leftJoin('pompier as p', 'p.P_ID', '=', 'sse.SSE_BY')
            ->leftJoin('type_evenement as te', 'te.TE_CODE', '=', 'sse.TE_CODE')
            ->where('sse.S_ID', $section->S_ID)
            ->orderByDesc('sse.START_DATE')
            ->get([
                'sse.SSE_ID', 'sse.TE_CODE', 'sse.START_DATE', 'sse.END_DATE',
                'sse.SSE_COMMENT', 'sse.SSE_ACTIVE', 'sse.SSE_WHEN',
                'te.TE_LIBELLE', 'p.P_NOM', 'p.P_PRENOM',
            ]);

        // Event types grouped by category for the interdiction dropdown.
        $eventTypes = DB::table('type_evenement as te')
            ->join('categorie_evenement as ce', 'ce.CEV_CODE', '=', 'te.CEV_CODE')
            ->where('te.TE_CODE', '<>', 'INS')
            ->orderByDesc('te.CEV_CODE')
            ->orderBy('te.TE_LIBELLE')
            ->get(['te.TE_CODE', 'te.TE_LIBELLE', 'ce.CEV_DESCRIPTION'])
            ->groupBy('CEV_DESCRIPTION');

        return view('organization.section-show', compact(
            'section', 'roles', 'offeredRoleIds', 'holders', 'canManageRoles', 'roleCandidates', 'agrementsMap', 'agrementCategories', 'rib',
            'memberCount', 'activeMemberCount', 'interdictions', 'eventTypes'
        ));
    }

    /** Add a holder to an organigramme role of the section (legacy upd_responsable.php). */
    public function storeRole(Request $request, Section $section, SectionRoleService $roles): RedirectResponse
    {
        abort_unless($this->canManageRoles($section), 403);
        $sId = (int) $section->S_ID;

        $data = $request->validate([
            'group_id' => ['required', 'integer', Rule::in($roles->roles()->pluck('id')->map(fn ($v) => (int) $v)->all())],
            'person_id' => ['required', 'integer', Rule::in($roles->candidates($sId)->pluck('P_ID')->map(fn ($v) => (int) $v)->all())],
        ]);
        $roles->assign($sId, (int) $data['group_id'], (int) $data['person_id']);

        return redirect()->route('organization.sections.show', [$section, 'tab' => 'organigramme'])
            ->with('success', __('organization.role_assigned'));
    }

    public function destroyRole(Section $section, int $group, int $person, SectionRoleService $roles): RedirectResponse
    {
        abort_unless($this->canManageRoles($section), 403);
        $roles->revoke((int) $section->S_ID, $group, $person);

        return redirect()->route('organization.sections.show', [$section, 'tab' => 'organigramme'])
            ->with('success', __('organization.role_revoked'));
    }

    /** Permission 22 (Gestion des sections) in this section, as in legacy. */
    private function canManageRoles(Section $section): bool
    {
        /** @var User|null $user */
        $user = auth()->user();

        return $user !== null && $user->hasPermissionInSection(22, (int) $section->S_ID);
    }

    public function createSection(): View
    {
        return view('organization.section-form', [
            'section' => null,
            'parents' => $this->parentOptions(null),
            'canBeRoot' => true, // top-level sites (parent = org root 0) are always allowed
        ]);
    }

    public function storeSection(Request $request): RedirectResponse
    {
        $data = $this->validateSection($request);

        // Empty parent → top-level site under the org root (0).
        $data['S_PARENT'] = (int) ($data['S_PARENT'] ?? 0);
        $data['S_ID'] = (int) (DB::table('section')->max('S_ID') ?? 0) + 1;
        $data['S_INACTIVE'] = $request->boolean('S_INACTIVE');

        $section = Section::create($data);
        app(GeocodingService::class)->queue('S', (int) $section->S_ID);

        return redirect()->route('organization.sections.show', $section->S_ID)
            ->with('success', 'Section créée.');
    }

    public function editSection(Section $section): View
    {
        return view('organization.section-form', [
            'section' => $section,
            'parents' => $this->parentOptions($section),
            'canBeRoot' => true, // top-level sites (parent = org root 0) are always allowed
        ]);
    }

    public function updateSection(Request $request, Section $section): RedirectResponse
    {
        $data = $this->validateSection($request, $section);
        // Root section (S_ID = 0) keeps its -1 virtual parent.
        $data['S_PARENT'] = (int) $section->S_ID === 0 ? -1 : (int) ($data['S_PARENT'] ?? 0);
        // Activation state is managed by the dedicated deactivate/reactivate
        // actions (with member radiation), never silently through this form.
        unset($data['S_INACTIVE']);

        $section->update($data);
        app(GeocodingService::class)->queue('S', (int) $section->S_ID);

        return redirect()->route('organization.sections.show', $section->S_ID)
            ->with('success', 'Section mise à jour.');
    }

    public function destroySection(Section $section): RedirectResponse
    {
        if ((int) $section->S_ID === 0) {
            return redirect()->route('organization.sections')
                ->with('error', 'La section racine de l\'organisation ne peut pas être supprimée.');
        }

        $hasChildren = DB::table('section')->where('S_PARENT', $section->S_ID)->exists();
        if ($hasChildren) {
            return redirect()->route('organization.sections')
                ->with('error', 'Cette section a des sous-sections. Déplacez-les d\'abord.');
        }

        $hasMembers = DB::table('pompier')->where('P_SECTION', $section->S_ID)->exists();
        if ($hasMembers) {
            return redirect()->route('organization.sections')
                ->with('error', 'Cette section contient des membres. Réaffectez-les d\'abord.');
        }

        $section->delete();

        return redirect()->route('organization.sections')
            ->with('success', 'Section supprimée.');
    }

    // ── Deactivation / radiation ──────────────────────────────────────────────

    /**
     * Deactivate a section (legacy `radier_section.php`). When `radiate` is set,
     * every active, non-external member is radiated in the same transaction:
     * marked as old member, stripped of their base groups and given an end date.
     */
    public function deactivateSection(Request $request, Section $section): RedirectResponse
    {
        if ((int) $section->S_ID === 0) {
            return redirect()->route('organization.sections.show', $section->S_ID)
                ->with('error', __('organization.deactivate_root_error'));
        }

        $radiate = $request->boolean('radiate');
        $radiatedCount = 0;

        DB::transaction(function () use ($section, $radiate, &$radiatedCount) {
            $section->update(['S_INACTIVE' => true]);

            if ($radiate) {
                $radiatedCount = DB::table('pompier')
                    ->where('P_SECTION', $section->S_ID)
                    ->where('P_OLD_MEMBER', 0)
                    ->where('P_STATUT', '<>', 'EXT')
                    ->update([
                        'P_OLD_MEMBER' => 4,
                        'GP_ID' => -1,
                        'GP_ID2' => -1,
                        'P_FIN' => now(),
                    ]);
            }
        });

        Audit::action('section.deactivated', [
            'section_id' => $section->S_ID,
            'radiate' => $radiate,
            'radiated_count' => $radiatedCount,
        ], 'warning');

        return redirect()->route('organization.sections.show', $section->S_ID)
            ->with('success', $radiate
                ? __('organization.deactivated_radiated', ['count' => $radiatedCount])
                : __('organization.deactivated'));
    }

    /** Reactivate a section. Previously radiated members are NOT restored. */
    public function reactivateSection(Section $section): RedirectResponse
    {
        $section->update(['S_INACTIVE' => false]);

        Audit::action('section.reactivated', ['section_id' => $section->S_ID]);

        return redirect()->route('organization.sections.show', $section->S_ID)
            ->with('success', __('organization.reactivated'));
    }

    // ── Event interdictions (section_stop_evenement) ──────────────────────────

    public function storeInterdiction(Request $request, Section $section): RedirectResponse
    {
        $data = $this->validateInterdiction($request);

        SectionStopEvenement::create([
            'S_ID' => $section->S_ID,
            'TE_CODE' => $data['TE_CODE'],
            'START_DATE' => $data['START_DATE'],
            'END_DATE' => $data['END_DATE'],
            'SSE_COMMENT' => $data['SSE_COMMENT'] ?? '',
            'SSE_ACTIVE' => $request->boolean('SSE_ACTIVE') ? 1 : 0,
            'SSE_BY' => $request->user()->P_ID,
            'SSE_WHEN' => now(),
        ]);

        return $this->backToInterdictions($section, __('organization.interdiction_saved'));
    }

    public function updateInterdiction(Request $request, Section $section, SectionStopEvenement $interdiction): RedirectResponse
    {
        abort_unless((int) $interdiction->S_ID === (int) $section->S_ID, 404);

        $data = $this->validateInterdiction($request);

        $interdiction->update([
            'TE_CODE' => $data['TE_CODE'],
            'START_DATE' => $data['START_DATE'],
            'END_DATE' => $data['END_DATE'],
            'SSE_COMMENT' => $data['SSE_COMMENT'] ?? '',
            'SSE_ACTIVE' => $request->boolean('SSE_ACTIVE') ? 1 : 0,
            'SSE_BY' => $request->user()->P_ID,
            'SSE_WHEN' => now(),
        ]);

        return $this->backToInterdictions($section, __('organization.interdiction_saved'));
    }

    public function destroyInterdiction(Section $section, SectionStopEvenement $interdiction): RedirectResponse
    {
        abort_unless((int) $interdiction->S_ID === (int) $section->S_ID, 404);

        $interdiction->delete();

        return $this->backToInterdictions($section, __('organization.interdiction_deleted'));
    }

    /**
     * @return array<string,mixed>
     */
    private function validateInterdiction(Request $request): array
    {
        $validTypes = DB::table('type_evenement')->pluck('TE_CODE')->push('ALL')->all();

        return $request->validate([
            'TE_CODE' => ['required', 'string', Rule::in($validTypes)],
            'START_DATE' => ['required', 'date'],
            'END_DATE' => ['required', 'date', 'after_or_equal:START_DATE'],
            'SSE_COMMENT' => ['nullable', 'string', 'max:255'],
        ]);
    }

    private function backToInterdictions(Section $section, string $message): RedirectResponse
    {
        return redirect()->route('organization.sections.show', [$section->S_ID, 'tab' => 'interdictions'])
            ->with('success', $message);
    }

    // ── Personnalisation tab ──────────────────────────────────────────────────

    public function updatePersonalisation(Request $request, Section $section): RedirectResponse
    {
        $data = $request->validate([
            'S_PDF_MARGE_TOP' => ['nullable', 'numeric', 'min:0', 'max:999'],
            'S_PDF_MARGE_LEFT' => ['nullable', 'numeric', 'min:0', 'max:999'],
            'S_PDF_TEXTE_TOP' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'S_PDF_TEXTE_BOTTOM' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'NB_DAYS_BEFORE_BLOCK' => ['nullable', 'integer', 'min:0', 'max:9999'],
            'S_PDF_SIGNATURE' => ['nullable', 'string'],
            'S_DEVIS_DEBUT' => ['nullable', 'string'],
            'S_DEVIS_FIN' => ['nullable', 'string'],
            'S_FACTURE_DEBUT' => ['nullable', 'string'],
            'S_FACTURE_FIN' => ['nullable', 'string'],
            'S_PDF_PAGE' => ['nullable', 'file', 'mimes:pdf', 'max:5120'],
            'S_PDF_BADGE' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif', 'max:2048'],
            'S_IMAGE_SIGNATURE' => ['nullable', 'file', 'mimes:jpg,jpeg,png,gif', 'max:2048'],
        ]);

        foreach (['S_PDF_PAGE' => 'pdf', 'S_PDF_BADGE' => 'images', 'S_IMAGE_SIGNATURE' => 'images'] as $field => $subDir) {
            if ($request->hasFile($field)) {
                $path = $request->file($field)->store("sections/{$section->S_ID}/{$subDir}", 'local');
                $data[$field] = basename($path);
            } else {
                unset($data[$field]);
            }
        }

        // 0 = jamais in the legacy schema
        if (! array_key_exists('NB_DAYS_BEFORE_BLOCK', $data) || $data['NB_DAYS_BEFORE_BLOCK'] === null) {
            $data['NB_DAYS_BEFORE_BLOCK'] = 0;
        }

        $section->update($data);

        return redirect()->route('organization.sections.show', [$section->S_ID, 'tab' => 'personalisation'])
            ->with('success', 'Personnalisation enregistrée.');
    }

    // ── Section PDF assets (letterhead / badge, used by client-side pdf-lib) ──

    public function sectionLetterhead(Section $section)
    {
        $file = basename(trim((string) $section->S_PDF_PAGE));
        abort_if($file === '', 404);

        $path = Storage::disk('local')->path("sections/{$section->S_ID}/pdf/{$file}");
        abort_unless(file_exists($path), 404);

        return response()->file($path, ['Content-Type' => 'application/pdf']);
    }

    /** "Signature" image of the section, stamped on its attestations. */
    public function sectionSignature(Section $section)
    {
        $file = basename(trim((string) $section->S_IMAGE_SIGNATURE));
        abort_if($file === '', 404);

        $path = Storage::disk('local')->path("sections/{$section->S_ID}/images/{$file}");
        abort_unless(file_exists($path), 404);

        return response()->file($path);
    }

    public function sectionBadge(Section $section)
    {
        $file = basename(trim((string) $section->S_PDF_BADGE));
        abort_if($file === '', 404);

        $path = Storage::disk('local')->path("sections/{$section->S_ID}/images/{$file}");
        abort_unless(file_exists($path), 404);

        return response()->file($path);
    }

    /**
     * Remove the section's custom letterhead so PDFs fall back to the
     * generic public/pdf/pdf_page.pdf template.
     */
    public function resetLetterhead(Section $section): RedirectResponse
    {
        $file = basename(trim((string) $section->S_PDF_PAGE));
        if ($file !== '') {
            Storage::disk('local')->delete("sections/{$section->S_ID}/pdf/{$file}");
        }

        $section->update(['S_PDF_PAGE' => '']);

        return redirect()->route('organization.sections.show', [$section->S_ID, 'tab' => 'personalisation'])
            ->with('success', 'Papier à entête réinitialisé. Le modèle par défaut sera utilisé.');
    }

    public function resetBadge(Section $section): RedirectResponse
    {
        $file = basename(trim((string) $section->S_PDF_BADGE));
        if ($file !== '') {
            Storage::disk('local')->delete("sections/{$section->S_ID}/images/{$file}");
        }

        $section->update(['S_PDF_BADGE' => '']);

        return redirect()->route('organization.sections.show', [$section->S_ID, 'tab' => 'personalisation'])
            ->with('success', 'Image de fond du badge réinitialisée.');
    }

    // ── Dues / RIB tab ──────────────────────────────────────────────────

    public function updateRib(Request $request, Section $section): RedirectResponse
    {
        $validated = $request->validate([
            'IBAN' => ['nullable', 'string', 'max:34'],
            'BIC' => ['nullable', 'string', 'max:11'],
            'CODE_BANQUE' => ['nullable', 'string', 'max:30'],
            'ETABLISSEMENT' => ['nullable', 'string', 'max:5'],
            'GUICHET' => ['nullable', 'string', 'max:5'],
            'COMPTE' => ['nullable', 'string', 'max:11'],
            'CLE_RIB' => ['nullable', 'string', 'max:2'],
            'rib_file' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:5120'],
        ]);

        $iban = preg_replace('/\s+/', '', strtoupper($validated['IBAN'] ?? ''));
        $bic = trim(strtoupper($validated['BIC'] ?? ''));

        $existing = DB::table('compte_bancaire')
            ->where('CB_TYPE', 'S')
            ->where('CB_ID', $section->S_ID)
            ->first();

        $filePath = $existing?->CB_FILE;

        if ($request->hasFile('rib_file')) {
            app(UploadSecurityService::class)->assertSafe(
                $request->file('rib_file'),
                ['pdf', 'jpg', 'jpeg', 'png'],
                5120,
                'rib_file',
            );
            if ($filePath) {
                Storage::disk('local')->delete($filePath);
            }
            $filePath = $request->file('rib_file')
                ->storeAs("sections/{$section->S_ID}", 'rib_'.time().'.'.$request->file('rib_file')->getClientOriginalExtension(), 'local');
        }

        DB::table('compte_bancaire')
            ->where('CB_TYPE', 'S')
            ->where('CB_ID', $section->S_ID)
            ->delete();

        DB::table('compte_bancaire')->insert([
            'CB_TYPE' => 'S',
            'CB_ID' => $section->S_ID,
            'IBAN' => $iban,
            'BIC' => $bic,
            'CODE_BANQUE' => strtoupper(trim($validated['CODE_BANQUE'] ?? '')),
            'ETABLISSEMENT' => strtoupper(trim($validated['ETABLISSEMENT'] ?? '')),
            'GUICHET' => strtoupper(trim($validated['GUICHET'] ?? '')),
            'COMPTE' => strtoupper(trim($validated['COMPTE'] ?? '')),
            'CLE_RIB' => strtoupper(trim($validated['CLE_RIB'] ?? '')),
            'CB_FILE' => $filePath,
            'UPDATE_DATE' => now(),
        ]);

        return redirect()->route('organization.sections.show', [$section->S_ID, 'tab' => 'cotisation'])
            ->with('success', 'RIB enregistré.');
    }

    /** Serve the stored RIB file for download. */
    public function downloadRib(Section $section): StreamedResponse
    {
        $rib = DB::table('compte_bancaire')
            ->where('CB_TYPE', 'S')
            ->where('CB_ID', $section->S_ID)
            ->first();

        abort_if(! $rib || ! $rib->CB_FILE || ! Storage::disk('local')->exists($rib->CB_FILE), 404);

        return Storage::disk('local')->download($rib->CB_FILE, 'RIB_'.$section->S_CODE.'.'.pathinfo($rib->CB_FILE, PATHINFO_EXTENSION));
    }

    // ── Agréments AJAX ────────────────────────────────────────────────────────

    public function upsertAgrement(Request $request, Section $section, string $code): JsonResponse
    {
        $validated = $request->validate([
            'date_debut' => ['nullable', 'date'],
            'date_fin' => ['nullable', 'date'],
            'agrafe' => ['nullable', 'string', 'max:100'],
        ]);

        // Always delete first (legacy pattern: delete then re-insert)
        DB::table('agrement')
            ->where('TA_CODE', $code)
            ->where('S_ID', $section->S_ID)
            ->delete();

        if ($validated['date_debut'] || $validated['date_fin'] || $validated['agrafe']) {
            DB::table('agrement')->insert([
                'TA_CODE' => $code,
                'S_ID' => $section->S_ID,
                'A_DEBUT' => $validated['date_debut'] ?: null,
                'A_FIN' => $validated['date_fin'] ?: null,
                'A_COMMENT' => $validated['agrafe'] ?: null,
                'TAV_ID' => null,
            ]);
        }

        return response()->json(['ok' => true]);
    }

    public function destroyAgrement(Section $section, string $code): JsonResponse
    {
        DB::table('agrement')
            ->where('TA_CODE', $code)
            ->where('S_ID', $section->S_ID)
            ->delete();

        return response()->json(['ok' => true]);
    }

    // ── Cartographie ──────────────────────────────────────────────────────────

    public function map(): View
    {
        $rows = DB::table('gps as g')
            ->join('pompier as p', 'g.P_ID', '=', 'p.P_ID')
            ->leftJoin('section as s', 'p.P_SECTION', '=', 's.S_ID')
            ->where('p.P_OLD_MEMBER', 0)
            ->where('p.GP_ID', '<>', -1)
            ->whereNotNull('g.LAT')->whereNotNull('g.LNG')
            ->where('g.LAT', '<>', 0)->where('g.LNG', '<>', 0)
            ->groupBy('p.P_SECTION', 's.S_CODE', 's.S_DESCRIPTION')
            ->select(
                'p.P_SECTION',
                's.S_CODE',
                's.S_DESCRIPTION',
                DB::raw('AVG(g.LAT) as lat'),
                DB::raw('AVG(g.LNG) as lng'),
                DB::raw('COUNT(*) as cnt')
            )
            ->get();

        $markers = $rows->map(function ($r) {
            $label = ($r->S_CODE ? $r->S_CODE.' - ' : '').($r->S_DESCRIPTION ?: 'Section '.$r->P_SECTION);

            return [
                'name' => $label,
                'grade' => $r->cnt.' membre'.($r->cnt > 1 ? 's' : ''),
                'section' => '',
                'phone' => '',
                'address' => $r->cnt.' membre'.($r->cnt > 1 ? 's' : '').' géolocalisé'.($r->cnt > 1 ? 's' : ''),
                'lat' => (float) $r->lat,
                'lng' => (float) $r->lng,
                'photo_url' => '',
                'profile_url' => route('geolocation.index', ['section' => $r->P_SECTION]),
            ];
        })->values()->toArray();

        return view('organization.map', [
            'markers' => $markers,
            'count' => count($markers),
        ]);
    }

    // ── Helpers ───────────────────────────────────────────────────────────────

    private function memberCounts()
    {
        return DB::table('pompier')
            ->where('P_OLD_MEMBER', 0)
            ->where('GP_ID', '<>', -1)
            ->whereNull('P_FIN')
            ->groupBy('P_SECTION')
            ->select('P_SECTION', DB::raw('COUNT(*) as cnt'))
            ->pluck('cnt', 'P_SECTION');
    }

    /**
     * Eligible parents for a section: everything except the section itself
     * and its own subtree (a descendant as parent would create a cycle).
     */
    private function parentOptions(?Section $editing)
    {
        $excluded = $editing !== null
            ? app(SectionScopeService::class)->descendantIds((int) $editing->S_ID)
            : [];

        return DB::table('section')
            ->where('S_ID', '!=', 0) // the org root (0) is offered via the "(racine)" option
            ->when($excluded !== [], fn ($q) => $q->whereNotIn('S_ID', $excluded))
            ->orderBy('S_ORDER')
            ->orderBy('S_CODE')
            ->get(['S_ID', 'S_CODE', 'S_DESCRIPTION'])
            ->each(fn ($s) => $s->S_DESCRIPTION = $s->S_DESCRIPTION ?: 'Section '.$s->S_ID);
    }

    /** @return array<string,mixed> */
    private function validateSection(Request $request, ?Section $editing = null): array
    {
        return $request->validate([
            // Informations obligatoires
            'S_CODE' => ['required', 'string', 'max:25'],
            'S_DESCRIPTION' => ['nullable', 'string', 'max:80'],
            'S_ORDER' => ['nullable', 'integer', 'min:0', 'max:255'],
            'S_PARENT' => ['nullable', 'integer', function (string $attribute, $value, \Closure $fail) use ($editing): void {
                // No parent → top-level site, i.e. a child of the org root (0).
                // Multiple sites are allowed; only the system root S_ID = 0 sits
                // above them (its parent is the -1 virtual node, never editable here).
                if (empty($value)) {
                    return;
                }

                if (! DB::table('section')->where('S_ID', (int) $value)->exists()) {
                    $fail('La section parente sélectionnée n\'existe pas.');

                    return;
                }

                // A section cannot be parented to itself or its own subtree.
                if ($editing !== null
                    && in_array((int) $value, app(SectionScopeService::class)->descendantIds((int) $editing->S_ID), true)) {
                    $fail('La section parente ne peut pas être la section elle-même ni l\'une de ses sous-sections.');
                }
            }],
            // Contact
            'S_PHONE' => ['nullable', 'string', 'max:20'],
            'S_PHONE2' => ['nullable', 'string', 'max:20'],
            'S_PHONE3' => ['nullable', 'string', 'max:20'],
            'S_FAX' => ['nullable', 'string', 'max:20'],
            'S_EMAIL' => ['nullable', 'email', 'max:60'],
            'S_EMAIL2' => ['nullable', 'email', 'max:60'],
            'S_EMAIL3' => ['nullable', 'email', 'max:60'],
            'S_WHATSAPP' => ['nullable', 'string', 'max:30'],
            'S_ID_RADIO' => ['nullable', 'string', 'max:5'],
            // Informations facultatives
            'S_ADDRESS' => ['nullable', 'string', 'max:150'],
            'S_ADDRESS_COMPLEMENT' => ['nullable', 'string', 'max:150'],
            'S_ZIP_CODE' => ['nullable', 'string', 'max:6'],
            'S_CITY' => ['nullable', 'string', 'max:30'],
            'S_SIRET' => ['nullable', 'string', 'max:20'],
            'S_AFFILIATION' => ['nullable', 'string', 'max:20'],
            'S_URL' => ['nullable', 'string', 'max:60'],
        ]);
    }

    private function buildTree($sections, int $parentId, $memberCounts, $rolesBySection, $membersBySection): array
    {
        return $sections
            ->filter(function ($s) use ($parentId) {
                // NULL parent is treated as a child of the root (0).
                $p = (int) ($s->S_PARENT ?? 0);

                return $p === $parentId;
            })
            ->map(function ($s) use ($sections, $memberCounts, $rolesBySection, $membersBySection) {
                $sid = (int) $s->S_ID;

                return [
                    'section' => $s,
                    'count' => (int) ($memberCounts[$s->S_ID] ?? 0),
                    'roles' => $this->buildRolesBranch($rolesBySection->get($sid, collect())),
                    'members' => $this->buildMembersBranch($membersBySection->get($sid, collect())),
                    'children' => $this->buildTree($sections, $sid, $memberCounts, $rolesBySection, $membersBySection),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Shape a flat list of role-assignment rows (section_id, P_ID, P_NOM,
     * P_PRENOM, P_CODE, role_name) into role -> members branches for the
     * ECharts organigramme.
     *
     * @return array<int,array{name:string,count:int,children:array}>
     */
    private function buildRolesBranch($roleRows): array
    {
        return $roleRows->groupBy('role_name')->map(fn ($members, $roleName) => [
            'name' => $roleName,
            'count' => $members->count(),
            'children' => $members->map(fn ($m) => [
                'name' => trim(strtoupper($m->P_NOM).' '.$m->P_PRENOM),
                'code' => $m->P_CODE,
                'id' => $m->P_ID,
            ])->values(),
        ])->values()->all();
    }

    /**
     * Shape a section's member rows (P_ID, P_NOM, P_PRENOM, P_CODE) into the
     * flat member list for the organigramme "Membres" branch.
     *
     * @return array<int,array{name:string,code:?string,id:int}>
     */
    private function buildMembersBranch($memberRows): array
    {
        return $memberRows->map(fn ($m) => [
            'name' => trim(strtoupper($m->P_NOM).' '.$m->P_PRENOM),
            'code' => $m->P_CODE,
            'id' => $m->P_ID,
        ])->values()->all();
    }
}
