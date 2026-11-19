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
 * Consumable stocks add / edit / delete (#120, legacy upd_consommable.php,
 * save_consommable.php, del_consommable.php): permission 71 in the stock's
 * section. A best-before date only for types that expire; a stock can sit in
 * an equipment lot. Deleting keeps the activity history (evenement_consommable).
 */
class ConsumableService
{
    public function __construct(private readonly SectionScopeService $scope) {}

    public function stock(int $id): ?stdClass
    {
        return DB::table('consommable as c')->leftJoin('type_consommable as tc', 'tc.TC_ID', '=', 'c.TC_ID')
            ->where('c.C_ID', $id)->first(['c.*', 'tc.TC_DESCRIPTION', 'tc.TC_PEREMPTION']);
    }

    public function canView(User $user, stdClass $stock): bool
    {
        $visible = $this->scope->visibleSectionIds();

        return $user->hasPermission(40) || $visible === null || in_array((int) $stock->S_ID, $visible, true);
    }

    public function canEdit(User $user, stdClass $stock): bool
    {
        return $user->hasPermissionInSection(71, (int) $stock->S_ID);
    }

    /** @return Collection<int, stdClass> */
    public function sections(User $user): Collection
    {
        $visible = $this->scope->visibleSectionIds();

        return DB::table('section')->when($visible !== null, fn ($q) => $q->whereIn('S_ID', $visible))
            ->orderBy('S_CODE')->get(['S_ID', 'S_CODE', 'S_DESCRIPTION'])
            ->filter(fn ($s) => $user->hasPermissionInSection(71, (int) $s->S_ID))->values();
    }

    /** @return array<string, mixed> */
    public function lookups(): array
    {
        $visible = $this->scope->visibleSectionIds();

        return [
            'types' => DB::table('type_consommable as tc')->leftJoin('categorie_consommable as cc', 'cc.CC_CODE', '=', 'tc.CC_CODE')
                ->orderBy('cc.CC_ORDER')->orderBy('cc.CC_NAME')->orderBy('tc.TC_DESCRIPTION')
                ->get(['tc.TC_ID', 'tc.TC_DESCRIPTION', 'tc.TC_CONDITIONNEMENT', 'tc.TC_UNITE_MESURE', 'tc.TC_QUANTITE_PAR_UNITE', 'tc.TC_PEREMPTION', 'cc.CC_NAME'])
                ->groupBy(fn ($t) => $t->CC_NAME ?: '—'),
            'lots' => DB::table('materiel as m')->join('type_materiel as tm', 'tm.TM_ID', '=', 'm.TM_ID')
                ->leftJoin('vehicule_position as vp', 'vp.VP_ID', '=', 'm.VP_ID')->where('tm.TM_LOT', 1)
                ->where(fn ($q) => $q->whereNull('vp.VP_OPERATIONNEL')->orWhere('vp.VP_OPERATIONNEL', '>=', 0))
                ->when($visible !== null, fn ($q) => $q->whereIn('m.S_ID', $visible))
                ->orderBy('tm.TM_CODE')->get(['m.MA_ID', 'm.MA_MODELE', 'tm.TM_CODE']),
        ];
    }

    /** @param  array<string, mixed>  $data */
    public function save(?stdClass $stock, array $data): int
    {
        $expires = (int) DB::table('type_consommable')->where('TC_ID', $data['TC_ID'])->value('TC_PEREMPTION') === 1;
        $values = [
            'TC_ID' => (int) $data['TC_ID'],
            'S_ID' => (int) $data['S_ID'],
            'C_NOMBRE' => max(0, (int) ($data['C_NOMBRE'] ?? 0)),
            'C_MINIMUM' => max(0, (int) ($data['C_MINIMUM'] ?? 0)),
            'C_DESCRIPTION' => mb_substr(trim(str_replace('"', '', (string) ($data['C_DESCRIPTION'] ?? ''))), 0, 25),
            'C_DATE_ACHAT' => $data['C_DATE_ACHAT'] ?? null,
            'C_DATE_PEREMPTION' => $expires ? ($data['C_DATE_PEREMPTION'] ?? null) : null,
            'C_LIEU_STOCKAGE' => ($v = mb_substr(trim((string) ($data['C_LIEU_STOCKAGE'] ?? '')), 0, 25)) !== '' ? $v : null,
            'MA_PARENT' => ! empty($data['MA_PARENT']) ? (int) $data['MA_PARENT'] : null,
        ];

        if ($stock === null) {
            $id = (int) DB::table('consommable')->insertGetId($values, 'C_ID');
            Audit::activity('consumable.created', ['consumable' => $id]);

            return $id;
        }
        DB::transaction(function () use ($stock, $values): void {
            DB::table('consommable')->where('C_ID', $stock->C_ID)->update($values);
            // Legacy: the activity movements follow the stock's type.
            DB::table('evenement_consommable')->where('C_ID', $stock->C_ID)->update(['TC_ID' => $values['TC_ID']]);
        });
        Audit::activity('consumable.updated', ['consumable' => (int) $stock->C_ID]);

        return (int) $stock->C_ID;
    }

    /** Number of activity movements of this stock. */
    public function movements(int $id): int
    {
        return DB::table('evenement_consommable')->where('C_ID', $id)->count();
    }

    /** Delete the stock; its activity movements stay, unlinked (legacy). */
    public function delete(stdClass $stock): void
    {
        DB::transaction(function () use ($stock): void {
            DB::table('evenement_consommable')->where('C_ID', $stock->C_ID)->update(['C_ID' => 0]);
            DB::table('consommable')->where('C_ID', $stock->C_ID)->delete();
        });
        Audit::activity('consumable.deleted', ['consumable' => (int) $stock->C_ID]);
    }
}
