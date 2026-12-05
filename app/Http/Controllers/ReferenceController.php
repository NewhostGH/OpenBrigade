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

use App\Services\UploadSecurityService;
use App\Services\VehicleSeatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ReferenceController extends Controller
{
    // ── Overview ──────────────────────────────────────────────────────────────

    public function index(Request $request): View|RedirectResponse
    {
        // Menu entry shared with the document-template tabs: permission 5 is checked here.
        $user = $request->user();
        if (! $user->hasPermission(5)) {
            abort_unless($user->hasPermission(14) || $user->hasPermission(54), 403);

            return redirect()->route('admin.document-templates.index');
        }

        $counts = [
            'type_evenement' => DB::table('type_evenement')->count(),
            'type_participation' => DB::table('type_participation')->count(),
            'type_materiel' => DB::table('type_materiel')->count(),
            'categorie_materiel' => DB::table('categorie_materiel')->count(),
            'type_consommable' => DB::table('type_consommable')->count(),
            'categorie_consommable' => DB::table('categorie_consommable')->where('CC_CODE', '<>', 'ALL')->count(),
            'categorie_evenement' => DB::table('categorie_evenement')->count(),
            'grade' => DB::table('grade')->count(),
            'categorie_grade' => DB::table('categorie_grade')->where('CG_CODE', '<>', 'ALL')->count(),
            'equipe' => DB::table('equipe')->count(),
            'poste' => DB::table('poste')->count(),
            'contact_type' => DB::table('contact_type')->count(),
            'note_de_frais_type_frais' => DB::table('note_de_frais_type_frais')->count(),
            'custom_field' => DB::table('custom_field')->count(),
            'poste_hierarchie' => DB::table('poste_hierarchie')->count(),
            'type_document' => DB::table('type_document')->count(),
            'type_vehicule' => DB::table('type_vehicule')->count(),
            'type_fonction_vehicule' => DB::table('type_fonction_vehicule')->count(),
            'type_garde' => DB::table('type_garde')->count(),
        ];

        return view('admin.references.index', compact('counts'));
    }

    // ── Type Événement ────────────────────────────────────────────────────────

    public function eventTypeIndex(): View
    {
        $items = DB::table('type_evenement as te')
            ->leftJoin('categorie_evenement as c', 'c.CEV_CODE', '=', 'te.CEV_CODE')
            ->orderBy('c.CEV_DESCRIPTION')
            ->orderBy('te.TE_LIBELLE')
            ->select('te.TE_CODE', 'te.TE_LIBELLE', 'te.CEV_CODE', 'c.CEV_DESCRIPTION',
                'te.ORDRE_MISSION', 'te.CONVOCATIONS', 'te.FICHE_PRESENCE', 'te.CONVENTION', 'te.TE_DPS', 'te.TE_MAP')
            ->selectSub(DB::table('type_bilan as tb')->whereColumn('tb.TE_CODE', 'te.TE_CODE')->selectRaw('count(*)'), 'stats_count')
            ->get();

        $categories = DB::table('categorie_evenement')->orderBy('CEV_DESCRIPTION')->get();

        return view('admin.references.event-type', compact('items', 'categories'));
    }

    public function eventTypeStore(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'TE_CODE' => ['required', 'string', 'max:5', 'unique:type_evenement,TE_CODE'],
            'TE_LIBELLE' => ['required', 'string', 'max:40'],
            'CEV_CODE' => ['required', 'string', 'max:5', 'exists:categorie_evenement,CEV_CODE'],
        ]);

        DB::table('type_evenement')->insert([
            'TE_CODE' => strtoupper($v['TE_CODE']),
            'TE_LIBELLE' => $v['TE_LIBELLE'],
            'CEV_CODE' => $v['CEV_CODE'],
            'TE_MAIN_COURANTE' => 0,
            'TE_VICTIMES' => 0,
            'TE_MULTI_DUPLI' => 0,
            'EVAL_PAR_STAGIAIRES' => 0,
            'PROCES_VERBAL' => 0,
            'FICHE_PRESENCE' => $request->boolean('FICHE_PRESENCE') ? 1 : 0,
            'ORDRE_MISSION' => $request->boolean('ORDRE_MISSION') ? 1 : 0,
            'CONVENTION' => $request->boolean('CONVENTION') ? 1 : 0,
            'EVAL_RISQUE' => 0,
            'CONVOCATIONS' => $request->boolean('CONVOCATIONS') ? 1 : 0,
            'TE_DPS' => $request->boolean('TE_DPS') ? 1 : 0,
            'TE_MAP' => $request->boolean('TE_MAP') ? 1 : 0,
        ]);

        return redirect()->route('admin.references.event-type')
            ->with('success', __('messages.reference.type_evenement_cree'));
    }

    public function eventTypeUpdate(Request $request, string $code): RedirectResponse
    {
        $v = $request->validate([
            'TE_LIBELLE' => ['required', 'string', 'max:40'],
            'CEV_CODE' => ['required', 'string', 'max:5', 'exists:categorie_evenement,CEV_CODE'],
        ]);

        DB::table('type_evenement')->where('TE_CODE', $code)->update([
            'TE_LIBELLE' => $v['TE_LIBELLE'],
            'CEV_CODE' => $v['CEV_CODE'],
            'FICHE_PRESENCE' => $request->boolean('FICHE_PRESENCE') ? 1 : 0,
            'ORDRE_MISSION' => $request->boolean('ORDRE_MISSION') ? 1 : 0,
            'CONVOCATIONS' => $request->boolean('CONVOCATIONS') ? 1 : 0,
            'CONVENTION' => $request->boolean('CONVENTION') ? 1 : 0,
            'TE_DPS' => $request->boolean('TE_DPS') ? 1 : 0,
            'TE_MAP' => $request->boolean('TE_MAP') ? 1 : 0,
        ]);

        return redirect()->route('admin.references.event-type')
            ->with('success', __('messages.reference.type_evenement_mis_jour'));
    }

    public function eventTypeDestroy(string $code): RedirectResponse
    {
        $used = DB::table('evenement')->where('TE_CODE', $code)->exists();
        if ($used) {
            return redirect()->route('admin.references.event-type')
                ->with('error', __('messages.reference.type_utilise_par_activites_ne'));
        }

        DB::table('type_participation')->where('TE_CODE', $code)->delete();
        DB::table('type_bilan')->where('TE_CODE', $code)->delete();
        DB::table('type_evenement')->where('TE_CODE', $code)->delete();

        return redirect()->route('admin.references.event-type')
            ->with('success', __('messages.reference.type_evenement_supprime'));
    }

    // ── Type Participation ────────────────────────────────────────────────────

    public function participationTypeIndex(): View
    {
        $items = DB::table('type_participation as tp')
            ->join('type_evenement as te', 'tp.TE_CODE', '=', 'te.TE_CODE')
            ->leftJoin('poste as p1', 'p1.PS_ID', '=', 'tp.PS_ID')
            ->leftJoin('poste as p2', 'p2.PS_ID', '=', 'tp.PS_ID2')
            ->orderBy('te.TE_LIBELLE')
            ->orderBy('tp.TP_NUM')
            ->select('tp.TP_ID', 'tp.TP_LIBELLE', 'tp.TP_NUM', 'tp.TE_CODE',
                'te.TE_LIBELLE as te_label',
                'tp.PS_ID', 'tp.PS_ID2', 'tp.INSTRUCTOR',
                'p1.TYPE as ps1_type', 'p1.DESCRIPTION as ps1_desc',
                'p2.TYPE as ps2_type', 'p2.DESCRIPTION as ps2_desc')
            ->get();

        $eventTypes = DB::table('type_evenement')->orderBy('TE_LIBELLE')->get(['TE_CODE', 'TE_LIBELLE']);

        $postes = DB::table('poste as p')
            ->join('equipe as e', 'e.EQ_ID', '=', 'p.EQ_ID')
            ->orderBy('e.EQ_ORDER')
            ->orderBy('p.TYPE')
            ->select('p.PS_ID', 'p.TYPE', 'p.DESCRIPTION', 'e.EQ_NOM')
            ->get();

        return view('admin.references.participation-type', compact('items', 'eventTypes', 'postes'));
    }

    public function participationTypeStore(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'TE_CODE' => ['required', 'string', 'max:5', 'exists:type_evenement,TE_CODE'],
            'TP_LIBELLE' => ['required', 'string', 'max:40'],
            'TP_NUM' => ['required', 'integer', 'min:1', 'max:99'],
            'PS_ID' => ['nullable', 'integer', 'exists:poste,PS_ID'],
            'PS_ID2' => ['nullable', 'integer', 'exists:poste,PS_ID'],
        ]);

        DB::table('type_participation')->insert([
            'TE_CODE' => $v['TE_CODE'],
            'TP_LIBELLE' => $v['TP_LIBELLE'],
            'TP_NUM' => $v['TP_NUM'],
            'PS_ID' => $v['PS_ID'] ?? 0,
            'PS_ID2' => $v['PS_ID2'] ?? 0,
            'INSTRUCTOR' => $request->boolean('INSTRUCTOR') ? 1 : 0,
            'EQ_ID' => 0,
        ]);

        return redirect()->route('admin.references.participation-type')
            ->with('success', __('messages.reference.fonction_ajoutee'));
    }

    public function participationTypeUpdate(Request $request, int $id): RedirectResponse
    {
        $v = $request->validate([
            'TP_LIBELLE' => ['required', 'string', 'max:40'],
            'TP_NUM' => ['required', 'integer', 'min:1', 'max:99'],
            'PS_ID' => ['nullable', 'integer', 'exists:poste,PS_ID'],
            'PS_ID2' => ['nullable', 'integer', 'exists:poste,PS_ID'],
        ]);

        DB::table('type_participation')->where('TP_ID', $id)->update([
            'TP_LIBELLE' => $v['TP_LIBELLE'],
            'TP_NUM' => $v['TP_NUM'],
            'PS_ID' => $v['PS_ID'] ?? 0,
            'PS_ID2' => $v['PS_ID2'] ?? 0,
            'INSTRUCTOR' => $request->boolean('INSTRUCTOR') ? 1 : 0,
        ]);

        return redirect()->route('admin.references.participation-type')
            ->with('success', __('messages.reference.fonction_mise_jour'));
    }

    public function participationTypeDestroy(int $id): RedirectResponse
    {
        DB::table('type_participation')->where('TP_ID', $id)->delete();

        return redirect()->route('admin.references.participation-type')
            ->with('success', __('messages.reference.fonction_supprimee'));
    }

    // ── Type Matériel ─────────────────────────────────────────────────────────

    public function equipmentTypeIndex(): View
    {
        $items = DB::table('type_materiel')
            ->orderBy('TM_USAGE')
            ->orderBy('TM_DESCRIPTION')
            ->get();

        $categories = DB::table('categorie_materiel')
            ->orderBy('TM_USAGE')
            ->get(['TM_USAGE', 'CM_DESCRIPTION', 'PICTURE']);

        return view('admin.references.equipment-type', compact('items', 'categories'));
    }

    public function equipmentTypeStore(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'TM_CODE' => ['required', 'string', 'max:25'],
            'TM_DESCRIPTION' => ['required', 'string', 'max:60'],
            'TM_USAGE' => ['nullable', 'string', 'max:15'],
        ]);

        DB::table('type_materiel')->insert([
            'TM_CODE' => $v['TM_CODE'],
            'TM_DESCRIPTION' => $v['TM_DESCRIPTION'],
            'TM_USAGE' => $v['TM_USAGE'] ?: 'DIVERS',
            'TM_LOT' => 0,
        ]);

        return redirect()->route('admin.references.equipment-type')
            ->with('success', __('messages.reference.type_materiel_cree'));
    }

    public function equipmentTypeUpdate(Request $request, int $id): RedirectResponse
    {
        $v = $request->validate([
            'TM_CODE' => ['required', 'string', 'max:25'],
            'TM_DESCRIPTION' => ['required', 'string', 'max:60'],
            'TM_USAGE' => ['nullable', 'string', 'max:15'],
        ]);

        DB::table('type_materiel')->where('TM_ID', $id)->update([
            'TM_CODE' => $v['TM_CODE'],
            'TM_DESCRIPTION' => $v['TM_DESCRIPTION'],
            'TM_USAGE' => $v['TM_USAGE'] ?: 'DIVERS',
        ]);

        return redirect()->route('admin.references.equipment-type')
            ->with('success', __('messages.reference.type_materiel_mis_jour'));
    }

    public function equipmentTypeDestroy(int $id): RedirectResponse
    {
        $used = DB::table('materiel')->where('TM_ID', $id)->exists();
        if ($used) {
            return redirect()->route('admin.references.equipment-type')
                ->with('error', __('messages.reference.type_utilise_ne_peut_pas'));
        }

        DB::table('type_materiel')->where('TM_ID', $id)->delete();

        return redirect()->route('admin.references.equipment-type')
            ->with('success', __('messages.reference.type_materiel_supprime'));
    }

    // ── Catégorie Matériel ───────────────────────────────────────────────────
    //
    // categorie_materiel is keyed by its name (TM_USAGE, varchar 15), which
    // type_materiel.TM_USAGE and demande_renfort_materiel.TYPE_MATERIEL repeat
    // (no FK). Legacy edit_categorie.php allowed renaming (children follow);
    // the "ALL" row is a pseudo-category used by the filters and stays hidden.

    private const EQUIPMENT_CATEGORY_ALL = 'ALL';

    public function equipmentCategoryIndex(): View
    {
        $usage = DB::table('type_materiel')
            ->groupBy('TM_USAGE')
            ->selectRaw('TM_USAGE, COUNT(*) as nb')
            ->pluck('nb', 'TM_USAGE');

        $items = DB::table('categorie_materiel')
            ->where('TM_USAGE', '<>', self::EQUIPMENT_CATEGORY_ALL)
            ->orderBy('TM_USAGE')
            ->get(['TM_USAGE', 'CM_DESCRIPTION', 'PICTURE'])
            ->each(fn ($c) => $c->nb_types = (int) ($usage[$c->TM_USAGE] ?? 0));

        return view('admin.references.equipment-category', compact('items'));
    }

    public function equipmentCategoryStore(Request $request): RedirectResponse
    {
        $v = $request->validate($this->equipmentCategoryRules(null), [], $this->equipmentCategoryAttributes());

        DB::table('categorie_materiel')->insert([
            'TM_USAGE' => trim($v['TM_USAGE']),
            'CM_DESCRIPTION' => $v['CM_DESCRIPTION'],
            'PICTURE' => $v['PICTURE'] ?: 'cog',
        ]);

        return redirect()->route('admin.references.equipment-category')
            ->with('success', __('admin.references.equipment_category.created'));
    }

    /** Updates the description and icon; a new name is carried over to the types and reinforcement requests. */
    public function equipmentCategoryUpdate(Request $request, string $usage): RedirectResponse
    {
        abort_if($usage === self::EQUIPMENT_CATEGORY_ALL, 404);
        abort_if(DB::table('categorie_materiel')->where('TM_USAGE', $usage)->doesntExist(), 404);

        $v = $request->validate($this->equipmentCategoryRules($usage), [], $this->equipmentCategoryAttributes());
        $newUsage = trim($v['TM_USAGE']);

        DB::transaction(function () use ($usage, $newUsage, $v): void {
            DB::table('categorie_materiel')->where('TM_USAGE', $usage)->update([
                'TM_USAGE' => $newUsage,
                'CM_DESCRIPTION' => $v['CM_DESCRIPTION'],
                'PICTURE' => $v['PICTURE'] ?: 'cog',
            ]);
            if ($newUsage !== $usage) {
                DB::table('type_materiel')->where('TM_USAGE', $usage)->update(['TM_USAGE' => $newUsage]);
                DB::table('demande_renfort_materiel')->where('TYPE_MATERIEL', $usage)->update(['TYPE_MATERIEL' => $newUsage]);
            }
        });

        return redirect()->route('admin.references.equipment-category')
            ->with('success', __('admin.references.equipment_category.updated'));
    }

    /** Refused while equipment types use the category (legacy deleted them along with it). */
    public function equipmentCategoryDestroy(string $usage): RedirectResponse
    {
        abort_if($usage === self::EQUIPMENT_CATEGORY_ALL, 404);

        $used = DB::table('type_materiel')->where('TM_USAGE', $usage)->count();
        if ($used > 0) {
            return redirect()->route('admin.references.equipment-category')
                ->with('error', __('admin.references.equipment_category.in_use', ['count' => $used]));
        }

        DB::transaction(function () use ($usage): void {
            DB::table('demande_renfort_materiel')->where('TYPE_MATERIEL', $usage)->delete();
            DB::table('categorie_materiel')->where('TM_USAGE', $usage)->delete();
        });

        return redirect()->route('admin.references.equipment-category')
            ->with('success', __('admin.references.equipment_category.deleted'));
    }

    /** @return array<string, string> */
    private function equipmentCategoryAttributes(): array
    {
        return [
            'TM_USAGE' => __('admin.references.equipment_category.col_name'),
            'CM_DESCRIPTION' => __('admin.references.col_description'),
            'PICTURE' => __('admin.references.col_icon'),
        ];
    }

    /**
     * Name: letters (accents included), digits, spaces, "-" and "_", as the
     * seeded categories ("Déblais", "Promo-Com"). Lengths match the columns.
     *
     * @return array<string, list<mixed>>
     */
    private function equipmentCategoryRules(?string $current): array
    {
        return [
            'TM_USAGE' => [
                'required', 'string', 'max:15', 'regex:/^[\pL\pN _-]+$/u',
                Rule::notIn([self::EQUIPMENT_CATEGORY_ALL]),
                Rule::unique('categorie_materiel', 'TM_USAGE')->ignore($current, 'TM_USAGE'),
            ],
            'CM_DESCRIPTION' => ['required', 'string', 'max:50'],
            'PICTURE' => ['nullable', 'string', 'max:30', 'regex:/^[a-z0-9-]+$/'],
        ];
    }

    // ── Type Consumable ──────────────────────────────────────────────────────

    public function consumableTypeIndex(): View
    {
        $items = DB::table('type_consommable')
            ->orderBy('CC_CODE')
            ->orderBy('TC_DESCRIPTION')
            ->get();
        // Packaging and unit come from their legacy lookup tables (codes such as BO, cl, li).
        $packagings = DB::table('type_conditionnement')->orderBy('TCO_ORDER')->pluck('TCO_DESCRIPTION', 'TCO_CODE')->all();
        $units = DB::table('type_unite_mesure')->orderBy('TUM_ORDER')->pluck('TUM_DESCRIPTION', 'TUM_CODE')->all();

        return view('admin.references.consumable-type', compact('items', 'packagings', 'units'));
    }

    public function consumableTypeStore(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'TC_DESCRIPTION' => ['required', 'string', 'max:60'],
            'CC_CODE' => ['required', 'string', 'max:12'],
            'TC_CONDITIONNEMENT' => ['required', 'string', 'exists:type_conditionnement,TCO_CODE'],
            'TC_UNITE_MESURE' => ['required', 'string', 'exists:type_unite_mesure,TUM_CODE'],
            'TC_QUANTITE_PAR_UNITE' => ['required', 'numeric', 'min:0'],
        ]);

        DB::table('type_consommable')->insert([
            'TC_DESCRIPTION' => $v['TC_DESCRIPTION'],
            'CC_CODE' => $v['CC_CODE'],
            'TC_CONDITIONNEMENT' => $v['TC_CONDITIONNEMENT'],
            'TC_UNITE_MESURE' => $v['TC_UNITE_MESURE'],
            'TC_QUANTITE_PAR_UNITE' => $v['TC_QUANTITE_PAR_UNITE'],
            'TC_PEREMPTION' => $request->boolean('TC_PEREMPTION') ? 1 : 0,
        ]);

        return redirect()->route('admin.references.consumable-type')
            ->with('success', __('messages.reference.type_consommable_cree'));
    }

    public function consumableTypeUpdate(Request $request, int $id): RedirectResponse
    {
        $v = $request->validate([
            'TC_DESCRIPTION' => ['required', 'string', 'max:60'],
            'CC_CODE' => ['required', 'string', 'max:12'],
            'TC_CONDITIONNEMENT' => ['required', 'string', 'exists:type_conditionnement,TCO_CODE'],
            'TC_UNITE_MESURE' => ['required', 'string', 'exists:type_unite_mesure,TUM_CODE'],
            'TC_QUANTITE_PAR_UNITE' => ['required', 'numeric', 'min:0'],
        ]);

        DB::table('type_consommable')->where('TC_ID', $id)->update([
            'TC_DESCRIPTION' => $v['TC_DESCRIPTION'],
            'CC_CODE' => $v['CC_CODE'],
            'TC_CONDITIONNEMENT' => $v['TC_CONDITIONNEMENT'],
            'TC_UNITE_MESURE' => $v['TC_UNITE_MESURE'],
            'TC_QUANTITE_PAR_UNITE' => $v['TC_QUANTITE_PAR_UNITE'],
            'TC_PEREMPTION' => $request->boolean('TC_PEREMPTION') ? 1 : 0,
        ]);

        return redirect()->route('admin.references.consumable-type')
            ->with('success', __('messages.reference.type_consommable_mis_jour'));
    }

    public function consumableTypeDestroy(int $id): RedirectResponse
    {
        $used = DB::table('consommable')->where('TC_ID', $id)->exists();
        if ($used) {
            return redirect()->route('admin.references.consumable-type')
                ->with('error', __('messages.reference.type_utilise_ne_peut_pas'));
        }

        DB::table('type_consommable')->where('TC_ID', $id)->delete();

        return redirect()->route('admin.references.consumable-type')
            ->with('success', __('messages.reference.type_consommable_supprime'));
    }

    // ── Catégorie Consommable ────────────────────────────────────────────────

    public function consumableCategoryIndex(): View
    {
        $items = DB::table('categorie_consommable')
            ->where('CC_CODE', '<>', 'ALL')
            ->orderBy('CC_ORDER')
            ->orderBy('CC_CODE')
            ->get(['CC_CODE', 'CC_NAME', 'CC_DESCRIPTION', 'CC_IMAGE', 'CC_ORDER']);

        $usageCounts = DB::table('type_consommable')
            ->select('CC_CODE', DB::raw('COUNT(*) as nb'))
            ->groupBy('CC_CODE')
            ->pluck('nb', 'CC_CODE');

        return view('admin.references.consumable-category', compact('items', 'usageCounts'));
    }

    public function consumableCategoryStore(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'CC_CODE' => ['required', 'string', 'max:12', 'unique:categorie_consommable,CC_CODE', 'regex:/^[A-Za-z0-9_]+$/'],
            'CC_NAME' => ['required', 'string', 'max:40'],
            'CC_DESCRIPTION' => ['nullable', 'string', 'max:60'],
            'CC_IMAGE' => ['nullable', 'string', 'max:60'],
            'CC_ORDER' => ['nullable', 'integer', 'min:0'],
        ]);

        DB::table('categorie_consommable')->insert([
            'CC_CODE' => strtoupper($v['CC_CODE']),
            'CC_NAME' => $v['CC_NAME'],
            'CC_DESCRIPTION' => $v['CC_DESCRIPTION'] ?? '',
            'CC_IMAGE' => $v['CC_IMAGE'] ?: 'boxes',
            'CC_ORDER' => $v['CC_ORDER'] ?? 0,
        ]);

        return redirect()->route('admin.references.consumable-category')
            ->with('success', __('messages.reference.categorie_creee'));
    }

    public function consumableCategoryUpdate(Request $request, string $code): RedirectResponse
    {
        $v = $request->validate([
            'CC_NAME' => ['required', 'string', 'max:40'],
            'CC_DESCRIPTION' => ['nullable', 'string', 'max:60'],
            'CC_IMAGE' => ['nullable', 'string', 'max:60'],
            'CC_ORDER' => ['nullable', 'integer', 'min:0'],
        ]);

        DB::table('categorie_consommable')->where('CC_CODE', $code)->update([
            'CC_NAME' => $v['CC_NAME'],
            'CC_DESCRIPTION' => $v['CC_DESCRIPTION'] ?? '',
            'CC_IMAGE' => $v['CC_IMAGE'] ?: 'boxes',
            'CC_ORDER' => $v['CC_ORDER'] ?? 0,
        ]);

        return redirect()->route('admin.references.consumable-category')
            ->with('success', __('messages.reference.categorie_mise_jour'));
    }

    public function consumableCategoryDestroy(string $code): RedirectResponse
    {
        $used = DB::table('type_consommable')->where('CC_CODE', $code)->exists();
        if ($used) {
            return redirect()->route('admin.references.consumable-category')
                ->with('error', __('messages.reference.categorie_utilisee_par_types_consommable'));
        }

        DB::table('categorie_consommable')->where('CC_CODE', $code)->delete();

        return redirect()->route('admin.references.consumable-category')
            ->with('success', __('messages.reference.categorie_supprimee'));
    }

    // ── Véhicule types ────────────────────────────────────────────────────────

    public function vehicleTypeIndex(): View
    {
        $items = DB::table('type_vehicule')
            ->orderBy('TV_USAGE')
            ->orderBy('TV_CODE')
            ->get();

        $roles = DB::table('type_vehicule_role')->orderBy('ROLE_ID')->get()->groupBy('TV_CODE');
        $postes = DB::table('poste as p')->join('equipe as e', 'e.EQ_ID', '=', 'p.EQ_ID')
            ->orderBy('e.EQ_ORDER')->orderBy('p.PS_ORDER')->get(['p.PS_ID', 'p.TYPE', 'p.DESCRIPTION', 'e.EQ_NOM'])->groupBy('EQ_NOM');

        return view('admin.references.vehicle-type', compact('items', 'roles', 'postes'));
    }

    public function vehicleTypeStore(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'TV_CODE' => ['required', 'string', 'max:10', 'unique:type_vehicule,TV_CODE'],
            'TV_LIBELLE' => ['required', 'string', 'max:60'],
            'TV_USAGE' => ['required', 'string', 'max:12'],
            'TV_NB' => ['nullable', 'integer', 'min:0'],
        ]);

        DB::table('type_vehicule')->insert([
            'TV_CODE' => strtoupper($v['TV_CODE']),
            'TV_LIBELLE' => $v['TV_LIBELLE'],
            'TV_USAGE' => $v['TV_USAGE'],
            'TV_NB' => $v['TV_NB'] ?? 0,
        ]);

        return redirect()->route('admin.references.vehicle-type')
            ->with('success', __('messages.reference.type_vehicule_cree'));
    }

    public function vehicleTypeUpdate(Request $request, string $code): RedirectResponse
    {
        $v = $request->validate([
            'TV_LIBELLE' => ['required', 'string', 'max:60'],
            'TV_USAGE' => ['required', 'string', 'max:12'],
            'TV_NB' => ['nullable', 'integer', 'min:0'],
        ]);

        DB::table('type_vehicule')->where('TV_CODE', $code)->update([
            'TV_LIBELLE' => $v['TV_LIBELLE'],
            'TV_USAGE' => $v['TV_USAGE'],
            'TV_NB' => $v['TV_NB'] ?? 0,
        ]);

        return redirect()->route('admin.references.vehicle-type')
            ->with('success', __('messages.reference.type_vehicule_mis_jour'));
    }

    /** Crew roles of a vehicle type (legacy type_vehicule_role), in seat order. */
    public function vehicleTypeRoles(Request $request, string $code, VehicleSeatService $seats): RedirectResponse
    {
        abort_unless(DB::table('type_vehicule')->where('TV_CODE', $code)->exists(), 404);
        $request->validate(['roles' => ['nullable', 'array'], 'roles.*.name' => ['nullable', 'string', 'max:40'], 'roles.*.ps' => ['nullable', 'integer']]);

        $known = DB::table('poste')->pluck('PS_ID')->map(fn ($v) => (int) $v)->all();
        $roles = collect((array) $request->input('roles', []))
            ->filter(fn ($r) => trim((string) ($r['name'] ?? '')) !== '')
            ->map(fn ($r) => ['name' => trim((string) $r['name']), 'ps' => in_array((int) ($r['ps'] ?? 0), $known, true) ? (int) $r['ps'] : 0])
            ->values()->all();
        $seats->saveRoles($code, $roles);

        return redirect()->route('admin.references.vehicle-type')->with('success', __('admin.references.vehicle_roles_saved'));
    }

    public function vehicleTypeDestroy(string $code): RedirectResponse
    {
        $used = DB::table('vehicule')->where('TV_CODE', $code)->exists();
        if ($used) {
            return redirect()->route('admin.references.vehicle-type')
                ->with('error', __('messages.reference.type_utilise_par_vehicules_ne'));
        }

        DB::table('type_vehicule')->where('TV_CODE', $code)->delete();

        return redirect()->route('admin.references.vehicle-type')
            ->with('success', __('messages.reference.type_vehicule_supprime'));
    }

    // ── Vehicle function types ────────────────────────────────────────────────

    public function vehicleFunctionIndex(): View
    {
        $items = DB::table('type_fonction_vehicule')
            ->orderBy('TFV_ORDER')
            ->orderBy('TFV_NAME')
            ->get();

        return view('admin.references.vehicle-function', compact('items'));
    }

    public function vehicleFunctionStore(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'TFV_NAME' => ['required', 'string', 'max:50', 'unique:type_fonction_vehicule,TFV_NAME'],
            'TFV_DESCRIPTION' => ['nullable', 'string', 'max:100'],
            'TFV_ORDER' => ['required', 'integer', 'min:0', 'max:9999'],
        ]);

        DB::table('type_fonction_vehicule')->insert([
            'TFV_NAME' => $v['TFV_NAME'],
            'TFV_DESCRIPTION' => $v['TFV_DESCRIPTION'] ?? '',
            'TFV_ORDER' => $v['TFV_ORDER'],
        ]);

        return redirect()->route('admin.references.vehicle-function')
            ->with('success', __('messages.reference.fonction_vehicule_creee'));
    }

    public function vehicleFunctionUpdate(Request $request, int $id): RedirectResponse
    {
        $v = $request->validate([
            'TFV_NAME' => ['required', 'string', 'max:50', 'unique:type_fonction_vehicule,TFV_NAME,'.$id.',TFV_ID'],
            'TFV_DESCRIPTION' => ['nullable', 'string', 'max:100'],
            'TFV_ORDER' => ['required', 'integer', 'min:0', 'max:9999'],
        ]);

        DB::table('type_fonction_vehicule')->where('TFV_ID', $id)->update([
            'TFV_NAME' => $v['TFV_NAME'],
            'TFV_DESCRIPTION' => $v['TFV_DESCRIPTION'] ?? '',
            'TFV_ORDER' => $v['TFV_ORDER'],
        ]);

        return redirect()->route('admin.references.vehicle-function')
            ->with('success', __('messages.reference.fonction_vehicule_mise_jour'));
    }

    public function vehicleFunctionDestroy(int $id): RedirectResponse
    {
        DB::table('type_fonction_vehicule')->where('TFV_ID', $id)->delete();

        return redirect()->route('admin.references.vehicle-function')
            ->with('success', __('messages.reference.fonction_vehicule_supprimee'));
    }

    // ── Grade categories ──────────────────────────────────────────────────────

    public function gradeCategoryIndex(): View
    {
        $categories = DB::table('categorie_grade')
            ->orderBy('CG_CODE')
            ->get();

        $gradeCounts = DB::table('grade')
            ->selectRaw('G_CATEGORY, COUNT(*) as nb')
            ->groupBy('G_CATEGORY')
            ->pluck('nb', 'G_CATEGORY');

        return view('admin.references.grade-category', compact('categories', 'gradeCounts'));
    }

    public function gradeCategoryStore(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'CG_CODE' => ['required', 'string', 'max:10', 'unique:categorie_grade,CG_CODE'],
            'CG_DESCRIPTION' => ['required', 'string', 'max:50'],
        ]);

        DB::table('categorie_grade')->insert([
            'CG_CODE' => strtoupper($v['CG_CODE']),
            'CG_DESCRIPTION' => $v['CG_DESCRIPTION'],
            'CG_ACTIVE' => $request->boolean('CG_ACTIVE', true) ? 1 : 0,
        ]);

        return redirect()->route('admin.references.grade-category')
            ->with('success', __('messages.reference.categorie_grade_creee'));
    }

    public function gradeCategoryUpdate(Request $request, string $code): RedirectResponse
    {
        $v = $request->validate([
            'CG_DESCRIPTION' => ['required', 'string', 'max:50'],
        ]);

        DB::table('categorie_grade')->where('CG_CODE', $code)->update([
            'CG_DESCRIPTION' => $v['CG_DESCRIPTION'],
            'CG_ACTIVE' => $request->boolean('CG_ACTIVE') ? 1 : 0,
        ]);

        return redirect()->route('admin.references.grade-category')
            ->with('success', __('messages.reference.categorie_mise_jour'));
    }

    public function gradeCategoryDestroy(string $code): RedirectResponse
    {
        $nb = DB::table('grade')->where('G_CATEGORY', $code)->count();
        if ($nb > 0) {
            return redirect()->route('admin.references.grade-category')
                ->with('error', trans_choice('messages.reference.category_has_grades', $nb, ['count' => $nb]));
        }

        DB::table('categorie_grade')->where('CG_CODE', $code)->delete();

        return redirect()->route('admin.references.grade-category')
            ->with('success', __('messages.reference.categorie_supprimee'));
    }

    // ── Grade icons ───────────────────────────────────────────────────────────

    public function gradeIndex(Request $request): View
    {
        $catFilter = $request->string('category')->toString();
        $activeFilter = (string) $request->input('active', 'all');

        $query = DB::table('grade as g')
            ->leftJoin('categorie_grade as cg', 'cg.CG_CODE', '=', 'g.G_CATEGORY')
            ->select('g.G_GRADE', 'g.G_DESCRIPTION', 'g.G_LEVEL', 'g.G_ICON',
                'g.G_CATEGORY', 'g.G_FLAG', 'cg.CG_DESCRIPTION as cat_label');

        if ($catFilter !== '' && $catFilter !== 'ALL') {
            $query->where('g.G_CATEGORY', $catFilter);
        }
        if ($activeFilter === '1' || $activeFilter === '0') {
            $query->where('g.G_FLAG', (int) $activeFilter);
        }

        $grades = $query->orderBy('g.G_CATEGORY')->orderByDesc('g.G_LEVEL')->get();

        // Members holding each grade (excludes externals): shown per row and
        // guards deletion.
        $counts = DB::table('pompier')
            ->where('P_STATUT', '<>', 'EXT')
            ->whereNotNull('P_GRADE')->where('P_GRADE', '<>', '')
            ->selectRaw('P_GRADE, COUNT(*) as c')
            ->groupBy('P_GRADE')
            ->pluck('c', 'P_GRADE');

        $categories = DB::table('categorie_grade')->orderBy('CG_CODE')->get();

        return view('admin.references.grade', compact('grades', 'categories', 'counts', 'catFilter', 'activeFilter'));
    }

    public function gradeStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'G_GRADE' => ['required', 'string', 'max:6', 'unique:grade,G_GRADE'],
            'G_DESCRIPTION' => ['required', 'string', 'max:100'],
            'G_CATEGORY' => ['required', Rule::exists('categorie_grade', 'CG_CODE')],
            'G_LEVEL' => ['nullable', 'integer', 'min:0'],
        ]);

        DB::table('grade')->insert([
            'G_GRADE' => strtoupper($data['G_GRADE']),
            'G_DESCRIPTION' => $data['G_DESCRIPTION'],
            'G_CATEGORY' => $data['G_CATEGORY'],
            'G_LEVEL' => $data['G_LEVEL'] ?? 0,
            'G_TYPE' => 'tous',
            'G_FLAG' => $request->boolean('G_FLAG') ? 1 : 0,
            'G_ICON' => '',
        ]);

        return redirect()->route('admin.references.grade')->with('success', __('admin.references.grade.created'));
    }

    public function gradeUpdate(Request $request, string $grade): RedirectResponse
    {
        abort_if(DB::table('grade')->where('G_GRADE', $grade)->doesntExist(), 404);

        $data = $request->validate([
            'G_DESCRIPTION' => ['required', 'string', 'max:100'],
            'G_CATEGORY' => ['required', Rule::exists('categorie_grade', 'CG_CODE')],
            'G_LEVEL' => ['nullable', 'integer', 'min:0'],
        ]);

        // G_GRADE (the code) is immutable: members reference it via P_GRADE.
        DB::table('grade')->where('G_GRADE', $grade)->update([
            'G_DESCRIPTION' => $data['G_DESCRIPTION'],
            'G_CATEGORY' => $data['G_CATEGORY'],
            'G_LEVEL' => $data['G_LEVEL'] ?? 0,
            'G_FLAG' => $request->boolean('G_FLAG') ? 1 : 0,
        ]);

        return redirect()->route('admin.references.grade')->with('success', __('admin.references.grade.updated'));
    }

    public function gradeDestroy(string $grade): RedirectResponse
    {
        $row = DB::table('grade')->where('G_GRADE', $grade)->first();
        abort_if($row === null, 404);

        $held = DB::table('pompier')->where('P_GRADE', $grade)->where('P_STATUT', '<>', 'EXT')->count();
        if ($held > 0) {
            return redirect()->route('admin.references.grade')
                ->with('error', __('admin.references.grade.delete_in_use', ['count' => $held]));
        }

        if ($row->G_ICON && str_starts_with($row->G_ICON, 'grades/') && Storage::disk('public')->exists($row->G_ICON)) {
            Storage::disk('public')->delete($row->G_ICON);
        }

        DB::table('grade')->where('G_GRADE', $grade)->delete();

        return redirect()->route('admin.references.grade')->with('success', __('admin.references.grade.deleted'));
    }

    /** Persist a drag-reordered grade list within one category (G_LEVEL, senior first). */
    public function gradeReorder(Request $request): JsonResponse
    {
        $data = $request->validate([
            'category' => ['required', 'string'],
            'order' => ['required', 'array'],
            'order.*' => ['string'],
        ]);

        $total = count($data['order']);
        foreach ($data['order'] as $i => $code) {
            DB::table('grade')
                ->where('G_GRADE', $code)
                ->where('G_CATEGORY', $data['category'])
                ->update(['G_LEVEL' => $total - $i]);
        }

        return response()->json(['ok' => true]);
    }

    public function gradeIconUpload(Request $request, string $grade): RedirectResponse
    {
        $row = DB::table('grade')->where('G_GRADE', $grade)->first();
        abort_if($row === null, 404);

        $request->validate([
            'icon' => ['required', 'file', 'mimes:png,jpg,jpeg,gif,webp', 'max:512'],
        ]);

        app(UploadSecurityService::class)->assertSafe(
            $request->file('icon'),
            ['png', 'jpg', 'jpeg', 'gif', 'webp'],
            512,
            'icon',
        );

        // Remove old icon from storage if it's in our managed path
        $old = $row->G_ICON ?? '';
        if ($old && str_starts_with($old, 'grades/') && Storage::disk('public')->exists($old)) {
            Storage::disk('public')->delete($old);
        }

        $path = $request->file('icon')->storeAs(
            'grades',
            strtoupper($grade).'.'.$request->file('icon')->extension(),
            'public'
        );

        DB::table('grade')->where('G_GRADE', $grade)->update(['G_ICON' => $path]);

        return redirect()->route('admin.references.grade')
            ->with('success', __('messages.reference.icon_updated', ['grade' => $grade]));
    }

    public function gradeIconDestroy(string $grade): RedirectResponse
    {
        $row = DB::table('grade')->where('G_GRADE', $grade)->first();
        abort_if($row === null, 404);

        $path = $row->G_ICON ?? '';
        if ($path && str_starts_with($path, 'grades/') && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }

        DB::table('grade')->where('G_GRADE', $grade)->update(['G_ICON' => null]);

        return redirect()->route('admin.references.grade')
            ->with('success', __('messages.reference.icon_deleted', ['grade' => $grade]));
    }

    // ── Equipe (team / competence group) ──────────────────────────────────────

    public function teamIndex(): View
    {
        $teams = DB::table('equipe as e')
            ->selectRaw('e.EQ_ID, e.EQ_NOM, e.EQ_ORDER, COUNT(p.PS_ID) as NB_POSTES')
            ->leftJoin('poste as p', 'p.EQ_ID', '=', 'e.EQ_ID')
            ->groupBy('e.EQ_ID', 'e.EQ_NOM', 'e.EQ_ORDER')
            ->orderBy('e.EQ_ORDER')
            ->get();

        return view('admin.references.team', compact('teams'));
    }

    public function teamStore(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'EQ_NOM' => ['required', 'string', 'max:50', 'unique:equipe,EQ_NOM'],
            'EQ_ORDER' => ['required', 'integer', 'min:0', 'max:9999'],
        ]);

        // equipe.EQ_ID is not AUTO_INCREMENT in the legacy schema.
        DB::table('equipe')->insert([
            'EQ_ID' => (int) DB::table('equipe')->max('EQ_ID') + 1,
            'EQ_NOM' => $v['EQ_NOM'],
            'EQ_ORDER' => $v['EQ_ORDER'],
        ]);

        return redirect()->route('admin.references.team')
            ->with('success', __('messages.reference.type_competence_cree'));
    }

    public function teamUpdate(Request $request, int $id): RedirectResponse
    {
        $v = $request->validate([
            'EQ_NOM' => ['required', 'string', 'max:50', 'unique:equipe,EQ_NOM,'.$id.',EQ_ID'],
            'EQ_ORDER' => ['required', 'integer', 'min:0', 'max:9999'],
        ]);

        DB::table('equipe')->where('EQ_ID', $id)->update([
            'EQ_NOM' => $v['EQ_NOM'],
            'EQ_ORDER' => $v['EQ_ORDER'],
        ]);

        return redirect()->route('admin.references.team')
            ->with('success', __('messages.reference.type_competence_mis_jour'));
    }

    public function teamDestroy(int $id): RedirectResponse
    {
        $nb = DB::table('poste')->where('EQ_ID', $id)->count();
        if ($nb > 0) {
            return redirect()->route('admin.references.team')
                ->with('error', __('messages.reference.type_contient_competences_ne_peut'));
        }

        DB::table('equipe')->where('EQ_ID', $id)->delete();

        return redirect()->route('admin.references.team')
            ->with('success', __('messages.reference.type_competence_supprime'));
    }

    // ── Poste (position / competence definition) ───────────────────────────────

    public function positionIndex(Request $request): View
    {
        $teams = DB::table('equipe')->orderBy('EQ_ORDER')->get();
        $filterEq = $request->integer('eq', 0);

        $query = DB::table('poste as p')
            ->join('equipe as e', 'e.EQ_ID', '=', 'p.EQ_ID')
            ->select('p.PS_ID', 'p.EQ_ID', 'e.EQ_NOM', 'p.TYPE', 'p.DESCRIPTION',
                'p.PS_FORMATION', 'p.PS_EXPIRABLE', 'p.DAYS_WARNING',
                'p.PS_DIPLOMA', 'p.PS_SECOURISME', 'p.PS_RECYCLE', 'p.PS_AUDIT',
                'p.PS_USER_MODIFIABLE', 'p.PS_NATIONAL')
            ->orderBy('e.EQ_ORDER')
            ->orderBy('p.TYPE');

        if ($filterEq > 0) {
            $query->where('p.EQ_ID', $filterEq);
        }

        $positions = $query->get();

        return view('admin.references.position', compact('teams', 'positions', 'filterEq'));
    }

    public function positionStore(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'EQ_ID' => ['required', 'integer', 'exists:equipe,EQ_ID'],
            'TYPE' => ['required', 'string', 'max:20'],
            'DESCRIPTION' => ['required', 'string', 'max:60'],
        ]);

        DB::table('poste')->insert([
            'EQ_ID' => $v['EQ_ID'],
            'TYPE' => strtoupper($v['TYPE']),
            'DESCRIPTION' => $v['DESCRIPTION'],
            'PS_FORMATION' => $request->boolean('PS_FORMATION') ? 1 : 0,
            'PS_EXPIRABLE' => $request->boolean('PS_EXPIRABLE') ? 1 : 0,
            'DAYS_WARNING' => $request->boolean('PS_EXPIRABLE') ? max(0, (int) $request->input('DAYS_WARNING', 60)) : 0,
            'PS_DIPLOMA' => $request->boolean('PS_DIPLOMA') ? 1 : 0,
            'PS_SECOURISME' => $request->boolean('PS_SECOURISME') ? 1 : 0,
            'PS_RECYCLE' => $request->boolean('PS_RECYCLE') ? 1 : 0,
            'PS_AUDIT' => $request->boolean('PS_AUDIT') ? 1 : 0,
            'PS_USER_MODIFIABLE' => $request->boolean('PS_USER_MODIFIABLE') ? 1 : 0,
            'PS_NATIONAL' => $request->boolean('PS_NATIONAL') ? 1 : 0,
            'PS_NUMERO' => 0,
            'PS_PRINTABLE' => 0,
            'PS_PRINT_IMAGE' => 0,
            'F_ID' => 4,
            'PH_CODE' => null,
            'PH_LEVEL' => null,
        ]);

        return redirect()->route('admin.references.position', ['eq' => $v['EQ_ID']])
            ->with('success', __('messages.reference.competence_creee'));
    }

    public function positionUpdate(Request $request, int $id): RedirectResponse
    {
        $v = $request->validate([
            'EQ_ID' => ['required', 'integer', 'exists:equipe,EQ_ID'],
            'TYPE' => ['required', 'string', 'max:20'],
            'DESCRIPTION' => ['required', 'string', 'max:60'],
        ]);

        DB::table('poste')->where('PS_ID', $id)->update([
            'EQ_ID' => $v['EQ_ID'],
            'TYPE' => strtoupper($v['TYPE']),
            'DESCRIPTION' => $v['DESCRIPTION'],
            'PS_FORMATION' => $request->boolean('PS_FORMATION') ? 1 : 0,
            'PS_EXPIRABLE' => $request->boolean('PS_EXPIRABLE') ? 1 : 0,
            'DAYS_WARNING' => $request->boolean('PS_EXPIRABLE') ? max(0, (int) $request->input('DAYS_WARNING', 60)) : 0,
            'PS_DIPLOMA' => $request->boolean('PS_DIPLOMA') ? 1 : 0,
            'PS_SECOURISME' => $request->boolean('PS_SECOURISME') ? 1 : 0,
            'PS_RECYCLE' => $request->boolean('PS_RECYCLE') ? 1 : 0,
            'PS_AUDIT' => $request->boolean('PS_AUDIT') ? 1 : 0,
            'PS_USER_MODIFIABLE' => $request->boolean('PS_USER_MODIFIABLE') ? 1 : 0,
            'PS_NATIONAL' => $request->boolean('PS_NATIONAL') ? 1 : 0,
        ]);

        return redirect()->route('admin.references.position', ['eq' => $v['EQ_ID']])
            ->with('success', __('messages.reference.competence_mise_jour'));
    }

    public function positionDestroy(int $id): RedirectResponse
    {
        $nb = DB::table('qualification')->where('PS_ID', $id)->count()
            + DB::table('evenement_competences')->where('PS_ID', $id)->count();

        if ($nb > 0) {
            return redirect()->route('admin.references.position')
                ->with('error', __('messages.reference.competence_utilisee_ne_peut_pas'));
        }

        $eqId = DB::table('poste')->where('PS_ID', $id)->value('EQ_ID');
        DB::table('poste')->where('PS_ID', $id)->delete();

        return redirect()->route('admin.references.position', ['eq' => $eqId])
            ->with('success', __('messages.reference.competence_supprimee'));
    }

    // ── Contact types (contact handles referential) ───────────────────────────

    public function contactTypeIndex(): View
    {
        $items = DB::table('contact_type as ct')
            ->leftJoin('personnel_contact as pc', 'pc.CT_ID', '=', 'ct.CT_ID')
            ->groupBy('ct.CT_ID', 'ct.CONTACT_TYPE', 'ct.CT_ICON')
            ->orderBy('ct.CONTACT_TYPE')
            ->selectRaw('ct.CT_ID, ct.CONTACT_TYPE, ct.CT_ICON, COUNT(pc.P_ID) as nb_used')
            ->get();

        return view('admin.references.contact-type', compact('items'));
    }

    public function contactTypeStore(Request $request): RedirectResponse
    {
        $v = $request->validate([
            'CONTACT_TYPE' => ['required', 'string', 'max:20', 'unique:contact_type,CONTACT_TYPE'],
            'CT_ICON' => ['required', 'string', 'max:40'],
        ]);

        // CT_ID is a manual tinyint primary key (no auto-increment on the legacy table).
        $nextId = (int) DB::table('contact_type')->max('CT_ID') + 1;

        DB::table('contact_type')->insert([
            'CT_ID' => $nextId,
            'CONTACT_TYPE' => $v['CONTACT_TYPE'],
            'CT_ICON' => $v['CT_ICON'],
        ]);

        return redirect()->route('admin.references.contact-type')
            ->with('success', __('messages.reference.identifiant_contact_cree'));
    }

    public function contactTypeUpdate(Request $request, int $id): RedirectResponse
    {
        abort_if(DB::table('contact_type')->where('CT_ID', $id)->doesntExist(), 404);

        $v = $request->validate([
            'CONTACT_TYPE' => ['required', 'string', 'max:20', 'unique:contact_type,CONTACT_TYPE,'.$id.',CT_ID'],
            'CT_ICON' => ['required', 'string', 'max:40'],
        ]);

        DB::table('contact_type')->where('CT_ID', $id)->update([
            'CONTACT_TYPE' => $v['CONTACT_TYPE'],
            'CT_ICON' => $v['CT_ICON'],
        ]);

        return redirect()->route('admin.references.contact-type')
            ->with('success', __('messages.reference.identifiant_contact_mis_jour'));
    }

    public function contactTypeDestroy(int $id): RedirectResponse
    {
        abort_if(DB::table('contact_type')->where('CT_ID', $id)->doesntExist(), 404);

        $used = DB::table('personnel_contact')->where('CT_ID', $id)->count();
        if ($used > 0) {
            return redirect()->route('admin.references.contact-type')
                ->with('error', trans_choice('messages.reference.identifier_in_use', $used, ['count' => $used]));
        }

        DB::table('contact_type')->where('CT_ID', $id)->delete();

        return redirect()->route('admin.references.contact-type')
            ->with('success', __('messages.reference.identifiant_contact_supprime'));
    }

    // ── Hiérarchie de compétences (poste_hierarchie) ───────────────────────────
    //
    // A hierarchy groups competences (postes) into ordered levels and drives three
    // behaviours on activities/qualifications: hide lower competences, allow
    // cascading expiry prolongation, and make that prolongation mandatory. A poste
    // belongs to at most one hierarchy through its PH_CODE / PH_LEVEL columns.

    public function competenceHierarchyIndex(): View
    {
        $hierarchies = DB::table('poste_hierarchie')
            ->orderBy('PH_CODE')
            ->get();

        // Member competences per hierarchy, ordered by level (niveau croissant).
        $members = DB::table('poste as p')
            ->join('equipe as e', 'e.EQ_ID', '=', 'p.EQ_ID')
            ->whereNotNull('p.PH_CODE')
            ->orderBy('p.PH_LEVEL')
            ->orderBy('p.TYPE')
            ->get(['p.PS_ID', 'p.TYPE', 'p.DESCRIPTION', 'p.PH_CODE', 'p.PH_LEVEL', 'e.EQ_NOM'])
            ->groupBy('PH_CODE');

        // Competences not yet attached to any hierarchy, for the assignment select.
        $available = DB::table('poste as p')
            ->join('equipe as e', 'e.EQ_ID', '=', 'p.EQ_ID')
            ->whereNull('p.PH_CODE')
            ->orderBy('e.EQ_ORDER')
            ->orderBy('p.TYPE')
            ->get(['p.PS_ID', 'p.TYPE', 'p.DESCRIPTION', 'e.EQ_NOM']);

        return view('admin.references.competence-hierarchy', compact('hierarchies', 'members', 'available'));
    }

    public function competenceHierarchyStore(Request $request): RedirectResponse
    {
        $request->merge(['PH_CODE' => strtoupper((string) $request->input('PH_CODE'))]);

        $v = $request->validate([
            'PH_CODE' => ['required', 'string', 'max:15', 'regex:/^[A-Z0-9_]+$/', 'unique:poste_hierarchie,PH_CODE'],
            'PH_NAME' => ['required', 'string', 'max:30'],
        ]);

        $updateExpiry = $request->boolean('PH_UPDATE_LOWER_EXPIRY');

        DB::table('poste_hierarchie')->insert([
            'PH_CODE' => $v['PH_CODE'],
            'PH_NAME' => $v['PH_NAME'],
            'PH_HIDE_LOWER' => $request->boolean('PH_HIDE_LOWER') ? 1 : 0,
            'PH_UPDATE_LOWER_EXPIRY' => $updateExpiry ? 1 : 0,
            // "Mandatory" only makes sense when prolongation is enabled.
            'PH_UPDATE_MANDATORY' => $updateExpiry && $request->boolean('PH_UPDATE_MANDATORY') ? 1 : 0,
        ]);

        return redirect()->route('admin.references.competence-hierarchy')
            ->with('success', __('messages.reference.hierarchie_competences_creee'));
    }

    public function competenceHierarchyUpdate(Request $request, string $code): RedirectResponse
    {
        if (! DB::table('poste_hierarchie')->where('PH_CODE', $code)->exists()) {
            abort(404);
        }

        $request->merge(['PH_CODE' => strtoupper((string) $request->input('PH_CODE'))]);

        $v = $request->validate([
            'PH_CODE' => ['required', 'string', 'max:15', 'regex:/^[A-Z0-9_]+$/',
                Rule::unique('poste_hierarchie', 'PH_CODE')->ignore($code, 'PH_CODE')],
            'PH_NAME' => ['required', 'string', 'max:30'],
        ]);

        $updateExpiry = $request->boolean('PH_UPDATE_LOWER_EXPIRY');

        DB::transaction(function () use ($v, $code, $request, $updateExpiry) {
            DB::table('poste_hierarchie')->where('PH_CODE', $code)->update([
                'PH_CODE' => $v['PH_CODE'],
                'PH_NAME' => $v['PH_NAME'],
                'PH_HIDE_LOWER' => $request->boolean('PH_HIDE_LOWER') ? 1 : 0,
                'PH_UPDATE_LOWER_EXPIRY' => $updateExpiry ? 1 : 0,
                'PH_UPDATE_MANDATORY' => $updateExpiry && $request->boolean('PH_UPDATE_MANDATORY') ? 1 : 0,
            ]);

            // Keep the member competences pointing at the renamed hierarchy.
            if ($v['PH_CODE'] !== $code) {
                DB::table('poste')->where('PH_CODE', $code)->update(['PH_CODE' => $v['PH_CODE']]);
            }
        });

        return redirect()->route('admin.references.competence-hierarchy')
            ->with('success', __('messages.reference.hierarchie_competences_mise_jour'));
    }

    public function competenceHierarchyDestroy(string $code): RedirectResponse
    {
        DB::transaction(function () use ($code) {
            DB::table('poste_hierarchie')->where('PH_CODE', $code)->delete();
            // Detach the member competences (mirrors the legacy delete cascade).
            DB::table('poste')->where('PH_CODE', $code)->update(['PH_CODE' => null, 'PH_LEVEL' => null]);
        });

        return redirect()->route('admin.references.competence-hierarchy')
            ->with('success', __('messages.reference.hierarchie_competences_supprimee'));
    }

    public function competenceHierarchyMemberAdd(Request $request, string $code): RedirectResponse
    {
        if (! DB::table('poste_hierarchie')->where('PH_CODE', $code)->exists()) {
            abort(404);
        }

        $v = $request->validate([
            'PS_ID' => ['required', 'integer', 'exists:poste,PS_ID'],
            'PH_LEVEL' => ['required', 'integer', 'min:1', 'max:99'],
        ]);

        DB::table('poste')->where('PS_ID', $v['PS_ID'])->update([
            'PH_CODE' => $code,
            'PH_LEVEL' => $v['PH_LEVEL'],
        ]);

        return redirect()->route('admin.references.competence-hierarchy')
            ->with('success', __('messages.reference.competence_ajoutee_hierarchie'));
    }

    public function competenceHierarchyMemberRemove(string $code, int $psId): RedirectResponse
    {
        DB::table('poste')
            ->where('PS_ID', $psId)
            ->where('PH_CODE', $code)
            ->update(['PH_CODE' => null, 'PH_LEVEL' => null]);

        return redirect()->route('admin.references.competence-hierarchy')
            ->with('success', __('messages.reference.competence_retiree_hierarchie'));
    }
}
