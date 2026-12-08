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
 * Consumables used on an activity (#123, legacy evenement_consommable_add.php).
 *
 * A line is taken from a stock (C_ID, the stock goes down, never below 0) or
 * only names a type (C_ID 0, nothing to decrement). Changing the quantity moves
 * the difference from or back to the stock; removing a line puts it back.
 * The lines of the reinforcements are listed with the main activity.
 */
class EventConsumableService
{
    public function __construct(private readonly SectionScopeService $scope) {}

    /** Chief, or permission 71 (stocks) or 15 (activities) in the activity's section. */
    public function canManage(User $user, stdClass $event): bool
    {
        if ((int) ($event->E_CANCELED ?? 0) === 1) {
            return false;
        }
        $pid = (int) $user->P_ID;

        return (int) ($event->E_CHEF ?? 0) === $pid
            || DB::table('evenement_chef')->where(['E_CODE' => $event->E_CODE, 'E_CHEF' => $pid])->exists()
            || $user->hasPermissionInSection(71, (int) $event->S_ID)
            || $user->hasPermissionInSection(15, (int) $event->S_ID);
    }

    /** @return Collection<int, stdClass> */
    public function lines(stdClass $event): Collection
    {
        $codes = DB::table('evenement')->where('E_PARENT', $event->E_CODE)->pluck('E_CODE')->push((int) $event->E_CODE)->all();

        return DB::table('evenement_consommable as ec')
            ->join('type_consommable as tc', 'tc.TC_ID', '=', 'ec.TC_ID')
            ->leftJoin('consommable as c', fn ($j) => $j->on('c.C_ID', '=', 'ec.C_ID')->where('ec.C_ID', '>', 0))
            ->leftJoin('section as s', 's.S_ID', '=', 'c.S_ID')
            ->whereIn('ec.E_CODE', $codes)
            ->orderBy('tc.TC_DESCRIPTION')
            ->get(['ec.EC_ID', 'ec.E_CODE', 'ec.C_ID', 'ec.EC_NOMBRE', 'ec.EC_DATE_CONSO', 'tc.TC_DESCRIPTION', 'tc.TC_UNITE_MESURE',
                'c.C_DESCRIPTION', 'c.C_NOMBRE', 's.S_CODE']);
    }

    /** Stocks of the visible sections that still hold something, and the types. @return array{stocks: Collection<int, stdClass>, types: Collection<int, stdClass>} */
    public function choices(): array
    {
        $visible = $this->scope->visibleSectionIds();

        return [
            'stocks' => DB::table('consommable as c')->join('type_consommable as tc', 'tc.TC_ID', '=', 'c.TC_ID')
                ->leftJoin('section as s', 's.S_ID', '=', 'c.S_ID')
                ->where('c.C_NOMBRE', '>', 0)
                ->when($visible !== null, fn ($q) => $q->whereIn('c.S_ID', $visible))
                ->orderBy('tc.TC_DESCRIPTION')->orderBy('s.S_CODE')
                ->get(['c.C_ID', 'c.C_DESCRIPTION', 'c.C_NOMBRE', 'c.C_DATE_PEREMPTION', 'tc.TC_DESCRIPTION', 's.S_CODE']),
            'types' => DB::table('type_consommable')->orderBy('TC_DESCRIPTION')->get(['TC_ID', 'TC_DESCRIPTION']),
        ];
    }

    /** Add a line from a stock (taking at most what it holds) or for a type alone. Returns the quantity recorded. */
    public function add(stdClass $event, ?int $stockId, ?int $typeId, int $quantity, User $by): int
    {
        $quantity = max(1, $quantity);

        return DB::transaction(function () use ($event, $stockId, $typeId, $quantity, $by): int {
            if ($stockId) {
                $stock = DB::table('consommable')->where('C_ID', $stockId)->lockForUpdate()->first();
                abort_if($stock === null, 404);
                $quantity = min($quantity, (int) $stock->C_NOMBRE);
                abort_if($quantity === 0, 422, __('event.consumable_empty_stock'));
                DB::table('consommable')->where('C_ID', $stockId)->decrement('C_NOMBRE', $quantity);
                $typeId = (int) $stock->TC_ID;
            }
            abort_unless($typeId && DB::table('type_consommable')->where('TC_ID', $typeId)->exists(), 422);
            DB::table('evenement_consommable')->insert([
                'E_CODE' => (int) $event->E_CODE, 'TC_ID' => $typeId, 'C_ID' => $stockId ?: 0,
                'EC_NOMBRE' => $quantity, 'EC_DATE_CONSO' => now()->toDateString(),
            ]);
            Audit::activity('event.consumable_added', ['event' => (int) $event->E_CODE, 'type' => $typeId, 'stock' => $stockId, 'quantity' => $quantity, 'by' => (int) $by->P_ID]);

            return $quantity;
        });
    }

    /** Set the quantity of a line; the difference comes from (or goes back to) its stock. Returns the quantity recorded. */
    public function setQuantity(stdClass $line, int $quantity): int
    {
        $quantity = max(0, $quantity);

        return DB::transaction(function () use ($line, $quantity): int {
            $current = (int) DB::table('evenement_consommable')->where('EC_ID', $line->EC_ID)->lockForUpdate()->value('EC_NOMBRE');
            $stock = (int) $line->C_ID > 0 ? DB::table('consommable')->where('C_ID', $line->C_ID)->lockForUpdate()->first() : null;
            if ($stock !== null) {
                $more = min($quantity - $current, (int) $stock->C_NOMBRE); // negative: back to the stock
                $quantity = $current + $more;
                DB::table('consommable')->where('C_ID', $stock->C_ID)->update(['C_NOMBRE' => (int) $stock->C_NOMBRE - $more]);
            }
            DB::table('evenement_consommable')->where('EC_ID', $line->EC_ID)->update(['EC_NOMBRE' => $quantity]);

            return $quantity;
        });
    }

    /** Remove a line and put its quantity back into the stock. */
    public function remove(stdClass $line): void
    {
        DB::transaction(function () use ($line): void {
            if ((int) $line->C_ID > 0) {
                DB::table('consommable')->where('C_ID', $line->C_ID)->increment('C_NOMBRE', (int) $line->EC_NOMBRE);
            }
            DB::table('evenement_consommable')->where('EC_ID', $line->EC_ID)->delete();
        });
        Audit::activity('event.consumable_removed', ['event' => (int) $line->E_CODE, 'line' => (int) $line->EC_ID]);
    }

    /** A line of the activity or of one of its reinforcements. */
    public function line(stdClass $event, int $lineId): ?stdClass
    {
        return DB::table('evenement_consommable')->where('EC_ID', $lineId)
            ->where(fn ($q) => $q->where('E_CODE', $event->E_CODE)
                ->orWhereIn('E_CODE', DB::table('evenement')->where('E_PARENT', $event->E_CODE)->select('E_CODE')))
            ->first();
    }
}
