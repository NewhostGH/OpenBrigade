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

// This program is free software; you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation; either version 2 of the License, or
// (at your option) any later version.

// This program is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
// You should have received a copy of the GNU General Public License
// along with this program; if not, write to the Free Software
// Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307  USA

namespace App\Services;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Equipment add / edit / delete (#120, legacy ins_materiel.php,
 * upd_materiel.php, save_materiel.php, del_materiel.php).
 *
 * Rules kept from eBrigade: permission 70 in the item's section to edit,
 * 24 for items lent by another organisation (MA_EXTERNE); a lot (type with
 * TM_LOT) holds other items and can only be placed in a vehicle; moving an
 * item to a non-operational position (reformed, sold…) records who and when;
 * delete within 24 h of creation with 70, later with 19.
 */
class EquipmentService
{
    public function __construct(private readonly SectionScopeService $scope) {}

    public function item(int $id): ?stdClass
    {
        return DB::table('materiel as m')->leftJoin('type_materiel as tm', 'tm.TM_ID', '=', 'm.TM_ID')
            ->where('m.MA_ID', $id)->first(['m.*', 'tm.TM_LOT', 'tm.TM_USAGE', 'tm.TT_CODE', 'tm.TM_DESCRIPTION']);
    }

    public function canView(User $user, stdClass $item): bool
    {
        $visible = $this->scope->visibleSectionIds();

        return $user->hasPermission(40) || $visible === null || in_array((int) $item->S_ID, $visible, true);
    }

    public function canEdit(User $user, stdClass $item): bool
    {
        if ((int) ($item->MA_EXTERNE ?? 0) === 1) {
            return $user->hasPermission(24);
        }

        return $user->hasPermissionInSection(70, (int) $item->S_ID);
    }

    /** Legacy: the creator may delete within 24 h (70), afterwards permission 19. */
    public function canDelete(User $user, stdClass $item): bool
    {
        $recent = $item->MA_ADDED !== null && now()->subDay()->lt($item->MA_ADDED);

        return $this->canEdit($user, $item)
            && ($user->hasPermissionInSection(19, (int) $item->S_ID) || $recent);
    }

    /** Sections where the user may put equipment (permission 70). @return Collection<int, stdClass> */
    public function sections(User $user): Collection
    {
        $visible = $this->scope->visibleSectionIds();

        return DB::table('section')->when($visible !== null, fn ($q) => $q->whereIn('S_ID', $visible))
            ->orderBy('S_CODE')->get(['S_ID', 'S_CODE', 'S_DESCRIPTION'])
            ->filter(fn ($s) => $user->hasPermissionInSection(70, (int) $s->S_ID))->values();
    }

    /**
     * Lookups of the form.
     *
     * @return array<string, mixed>
     */
    public function lookups(?stdClass $item): array
    {
        $visible = $this->scope->visibleSectionIds();
        $types = DB::table('type_materiel as tm')->leftJoin('categorie_materiel as cm', 'cm.TM_USAGE', '=', 'tm.TM_USAGE')
            ->orderBy('cm.CM_DESCRIPTION')->orderBy('tm.TM_CODE')
            ->get(['tm.TM_ID', 'tm.TM_CODE', 'tm.TM_DESCRIPTION', 'tm.TM_LOT', 'tm.TM_USAGE', 'tm.TT_CODE', 'cm.CM_DESCRIPTION']);

        return [
            'types' => $types->groupBy(fn ($t) => $t->CM_DESCRIPTION ?: $t->TM_USAGE),
            'positions' => DB::table('vehicule_position')->where('VP_OPERATIONNEL', '<>', 0)
                ->orderByDesc('VP_OPERATIONNEL')->orderBy('VP_LIBELLE')->get(['VP_ID', 'VP_LIBELLE', 'VP_OPERATIONNEL']),
            'sizes' => DB::table('taille_vetement')->orderBy('TT_CODE')->orderBy('TV_ORDER')->get(['TV_ID', 'TT_CODE', 'TV_NAME']),
            'people' => DB::table('pompier')->where('P_OLD_MEMBER', 0)->where('P_STATUT', '<>', 'EXT')
                ->when($visible !== null, fn ($q) => $q->whereIn('P_SECTION', $visible))
                ->orderBy('P_NOM')->orderBy('P_PRENOM')->get(['P_ID', 'P_NOM', 'P_PRENOM']),
            'vehicles' => DB::table('vehicule')->when($visible !== null, fn ($q) => $q->whereIn('S_ID', $visible))
                ->orderBy('V_INDICATIF')->get(['V_ID', 'TV_CODE', 'V_INDICATIF', 'V_IMMATRICULATION', 'V_MODELE']),
            'lots' => DB::table('materiel as m')->join('type_materiel as tm', 'tm.TM_ID', '=', 'm.TM_ID')
                ->leftJoin('vehicule_position as vp', 'vp.VP_ID', '=', 'm.VP_ID')->where('tm.TM_LOT', 1)
                ->where(fn ($q) => $q->whereNull('vp.VP_OPERATIONNEL')->orWhere('vp.VP_OPERATIONNEL', '>=', 0))
                ->when($visible !== null, fn ($q) => $q->whereIn('m.S_ID', $visible))
                ->when($item !== null, fn ($q) => $q->where('m.MA_ID', '<>', $item->MA_ID))
                ->orderBy('tm.TM_CODE')->get(['m.MA_ID', 'm.S_ID', 'm.MA_MODELE', 'tm.TM_CODE', 'tm.TM_DESCRIPTION']),
        ];
    }

    /** Items and consumables inside a lot. @return array{items: Collection<int, stdClass>, consumables: Collection<int, stdClass>} */
    public function contents(int $lotId): array
    {
        return [
            'items' => DB::table('materiel as m')->leftJoin('type_materiel as tm', 'tm.TM_ID', '=', 'm.TM_ID')
                ->where('m.MA_PARENT', $lotId)->orderBy('tm.TM_CODE')->get(['m.MA_ID', 'm.MA_MODELE', 'm.MA_NB', 'tm.TM_CODE', 'tm.TM_DESCRIPTION']),
            'consumables' => DB::table('consommable as c')->leftJoin('type_consommable as tc', 'tc.TC_ID', '=', 'c.TC_ID')
                ->where('c.MA_PARENT', $lotId)->orderBy('tc.TC_DESCRIPTION')->get(['c.C_ID', 'c.C_NOMBRE', 'c.C_DESCRIPTION', 'tc.TC_DESCRIPTION']),
        ];
    }

    /**
     * Save the item. $data comes from the validated form; container is
     * "V<id>" (vehicle), "M<id>" (lot) or empty.
     *
     * @param  array<string, mixed>  $data
     */
    public function save(?stdClass $item, array $data, User $by): int
    {
        $type = DB::table('type_materiel')->where('TM_ID', $data['TM_ID'])->first(['TM_LOT', 'TM_USAGE']);
        $isLot = (int) ($type->TM_LOT ?? 0) === 1;
        $container = (string) ($data['container'] ?? '');
        $vehicle = str_starts_with($container, 'V') ? (int) substr($container, 1) : null;
        $lot = ! $isLot && str_starts_with($container, 'M') ? (int) substr($container, 1) : null; // a lot cannot go in a lot

        $values = [
            'TM_ID' => (int) $data['TM_ID'],
            'MA_MODELE' => mb_substr(str_replace('"', '', (string) $data['MA_MODELE']), 0, 40),
            'S_ID' => (int) $data['S_ID'],
            'MA_NB' => max(1, (int) ($data['MA_NB'] ?? 1)),
            'VP_ID' => (string) $data['VP_ID'],
            'MA_NUMERO_SERIE' => $this->text($data['MA_NUMERO_SERIE'] ?? null),
            'MA_ANNEE' => ! empty($data['MA_ANNEE']) ? (int) $data['MA_ANNEE'] : null,
            'MA_COMMENT' => $this->text($data['MA_COMMENT'] ?? null),
            'MA_INVENTAIRE' => $this->text($data['MA_INVENTAIRE'] ?? null),
            'MA_LIEU_STOCKAGE' => $this->text($data['MA_LIEU_STOCKAGE'] ?? null),
            'MA_REV_DATE' => $data['MA_REV_DATE'] ?? null,
            'TV_ID' => ($type->TM_USAGE ?? null) === 'Habillement' && ! empty($data['TV_ID']) ? (int) $data['TV_ID'] : null,
            'AFFECTED_TO' => ! empty($data['AFFECTED_TO']) ? (int) $data['AFFECTED_TO'] : null,
            'V_ID' => $vehicle,
            'MA_PARENT' => $lot,
        ];
        if ($by->hasPermission(24) && array_key_exists('MA_EXTERNE', $data)) {
            $values['MA_EXTERNE'] = ! empty($data['MA_EXTERNE']) ? 1 : 0;
        }

        return DB::transaction(function () use ($item, $values, $isLot, $by): int {
            if ($item === null) {
                $id = (int) DB::table('materiel')->insertGetId($values + ['MA_ADDED' => now()], 'MA_ID');
                Audit::activity('equipment.created', ['equipment' => $id]);

                return $id;
            }
            // Reformed / sold / destroyed: record who and when; back in service: clear it (legacy).
            $before = $this->operational((string) $item->VP_ID);
            $after = $this->operational((string) $values['VP_ID']);
            if ($before > 0 && $after < 0) {
                $values += ['MA_UPDATE_BY' => (int) $by->P_ID, 'MA_UPDATE_DATE' => now()];
            } elseif ($before < 0 && $after > 0) {
                $values += ['MA_UPDATE_BY' => null, 'MA_UPDATE_DATE' => null];
            }
            DB::table('materiel')->where('MA_ID', $item->MA_ID)->update($values);
            if (! $isLot) {
                DB::table('materiel')->where('MA_PARENT', $item->MA_ID)->update(['MA_PARENT' => null]);
                DB::table('consommable')->where('MA_PARENT', $item->MA_ID)->update(['MA_PARENT' => null]);
            }
            Audit::activity('equipment.updated', ['equipment' => (int) $item->MA_ID]);

            return (int) $item->MA_ID;
        });
    }

    /** Take an item or a consumable out of a lot. */
    public function removeFromLot(int $lotId, string $kind, int $id): void
    {
        DB::table($kind === 'consumable' ? 'consommable' : 'materiel')
            ->where($kind === 'consumable' ? 'C_ID' : 'MA_ID', $id)->where('MA_PARENT', $lotId)->update(['MA_PARENT' => null]);
    }

    /** Delete the item, its activity assignments and its documents; its contents leave the lot. */
    public function delete(stdClass $item): void
    {
        $id = (int) $item->MA_ID;
        DB::transaction(function () use ($id): void {
            DB::table('evenement_materiel')->where('MA_ID', $id)->delete();
            DB::table('document')->where('M_ID', $id)->delete();
            DB::table('materiel')->where('MA_PARENT', $id)->update(['MA_PARENT' => null]);
            DB::table('consommable')->where('MA_PARENT', $id)->update(['MA_PARENT' => null]);
            DB::table('materiel')->where('MA_ID', $id)->delete();
        });
        Audit::activity('equipment.deleted', ['equipment' => $id]);
    }

    private function operational(string $position): int
    {
        return (int) DB::table('vehicule_position')->where('VP_ID', $position)->value('VP_OPERATIONNEL');
    }

    private function text(mixed $value): ?string
    {
        $v = trim(str_replace('"', '', (string) $value));

        return $v === '' ? null : $v;
    }
}
