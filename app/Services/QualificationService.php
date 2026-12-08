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
 * Who may grant a competence, and the bulk entry of one competence for every
 * member (legacy qualifications.php?action_comp=update + save_qualif2.php).
 *
 * A competence is edited with its own permission (`poste.F_ID`, 4 by default)
 * in the member's section; a member may edit their own when the competence is
 * flagged `PS_USER_MODIFIABLE`.
 */
class QualificationService
{
    /** Legacy Q_VAL: 1 main competence, 2 secondary. */
    public const MAIN = 1;

    public const SECONDARY = 2;

    public function __construct(
        private readonly SectionScopeService $scope,
        private readonly CompetenceHierarchyService $hierarchy,
    ) {}

    public function poste(int $psId): ?stdClass
    {
        return DB::table('poste')->where('PS_ID', $psId)->first();
    }

    public function canEdit(User $user, stdClass $poste, int $personId, int $sectionId): bool
    {
        if ((int) ($poste->PS_USER_MODIFIABLE ?? 0) === 1 && $personId === (int) $user->P_ID) {
            return true;
        }

        return $user->hasPermissionInSection((int) ($poste->F_ID ?? 4), $sectionId);
    }

    /** Competences the user may grant in at least one visible section. @return Collection<int, stdClass> */
    public function editablePostes(User $user): Collection
    {
        return DB::table('poste')->orderBy('TYPE')->get(['PS_ID', 'TYPE', 'DESCRIPTION', 'F_ID', 'PS_EXPIRABLE'])
            ->filter(fn ($p) => $user->hasPermission((int) ($p->F_ID ?? 4)))->values();
    }

    /**
     * Active members of the visible sections (or one section) with their
     * current value for the competence, and whether the user may change it.
     *
     * @return list<array{id: int, name: string, section: string, val: int, expiration: ?string, editable: bool}>
     */
    public function bulkRows(User $user, stdClass $poste, ?int $sectionId): array
    {
        $query = DB::table('pompier as p')
            ->join('section as s', 's.S_ID', '=', 'p.P_SECTION')
            ->leftJoin('qualification as q', fn ($j) => $j->on('q.P_ID', '=', 'p.P_ID')->where('q.PS_ID', '=', (int) $poste->PS_ID))
            ->where('p.P_OLD_MEMBER', 0)
            ->where('p.P_STATUT', '<>', 'EXT')
            ->orderBy('p.P_NOM')->orderBy('p.P_PRENOM')
            ->select('p.P_ID', 'p.P_NOM', 'p.P_PRENOM', 'p.P_SECTION', 's.S_CODE', 'q.Q_VAL', 'q.Q_EXPIRATION');
        $this->scope->apply($query, 'p.P_SECTION', $sectionId);

        return $query->get()->map(fn ($r) => [
            'id' => (int) $r->P_ID,
            'name' => mb_strtoupper((string) $r->P_NOM).' '.$r->P_PRENOM,
            'section' => (string) $r->S_CODE,
            'val' => in_array((int) $r->Q_VAL, [self::MAIN, self::SECONDARY], true) ? (int) $r->Q_VAL : 0,
            'expiration' => $r->Q_EXPIRATION ? substr((string) $r->Q_EXPIRATION, 0, 10) : null,
            'editable' => $this->canEdit($user, $poste, (int) $r->P_ID, (int) $r->P_SECTION),
        ])->values()->all();
    }

    /**
     * Apply the changed rows: 0 removes the competence, 1/2 grants or updates it.
     * Rows the user may not edit are skipped.
     *
     * @param  array<int, array{val: int, expiration: ?string}>  $changes  P_ID => values
     * @return int the number of members changed
     */
    public function bulkSave(User $user, stdClass $poste, array $changes): int
    {
        $psId = (int) $poste->PS_ID;
        $members = DB::table('pompier')->whereIn('P_ID', array_keys($changes))->pluck('P_SECTION', 'P_ID');
        $current = DB::table('qualification')->where('PS_ID', $psId)->whereIn('P_ID', array_keys($changes))->get()->keyBy('P_ID');
        $changed = 0;

        DB::transaction(function () use ($user, $poste, $psId, $changes, $members, $current, &$changed): void {
            foreach ($changes as $pid => $row) {
                if (! isset($members[$pid]) || ! $this->canEdit($user, $poste, (int) $pid, (int) $members[$pid])) {
                    continue;
                }
                $val = (int) $row['val'];
                $exp = $row['expiration'] ?: null;
                $held = $current[$pid] ?? null;

                if ($val === 0) {
                    if ($held !== null) {
                        DB::table('qualification')->where(['P_ID' => $pid, 'PS_ID' => $psId])->delete();
                        Audit::activity('competence.removed', ['person' => (int) $pid, 'competence' => $poste->TYPE]);
                        $changed++;
                    }

                    continue;
                }

                $values = ['Q_VAL' => (string) $val, 'Q_EXPIRATION' => $exp, 'Q_UPDATED_BY' => (int) $user->P_ID, 'Q_UPDATE_DATE' => now()];
                if ($held === null) {
                    DB::table('qualification')->insert($values + ['P_ID' => (int) $pid, 'PS_ID' => $psId]);
                    Audit::activity('competence.granted', ['person' => (int) $pid, 'competence' => $poste->TYPE]);
                } elseif ((int) $held->Q_VAL !== $val || substr((string) $held->Q_EXPIRATION, 0, 10) !== (string) $exp) {
                    DB::table('qualification')->where(['P_ID' => $pid, 'PS_ID' => $psId])->update($values);
                    Audit::activity('competence.updated', ['person' => (int) $pid, 'competence' => $poste->TYPE]);
                } else {
                    continue;
                }
                $this->hierarchy->prolongLowerExpiries((int) $pid, $psId, $exp);
                $changed++;
            }
        });

        return $changed;
    }
}
