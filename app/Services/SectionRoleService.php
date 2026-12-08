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

use App\Models\ObGroup;
use App\Support\Audit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Section responsables (legacy upd_responsable.php): who holds which
 * organigramme role in a section. A holder is an ob_user_assignment row
 * (person_id, section_id, group_id) on a role-kind ob_group; the role's
 * permissions then apply in that section and its subsections.
 *
 * Only the active organisation type's roles and custom roles are offered.
 * Candidates are active, non-external members of the section or one of its
 * subsections (legacy TR_SUB_POSSIBLE behaviour), by home section or by a
 * secondary membership (ob_personnel_section).
 */
class SectionRoleService
{
    public function __construct(
        private readonly SectionScopeService $scope,
        private readonly OrganisationSetupService $setup,
    ) {}

    /** @return Collection<int, ObGroup> */
    public function roles(): Collection
    {
        $types = array_filter($this->setup->activeRoleOrgTypes(), fn ($t) => $t !== null);

        return ObGroup::query()->where('kind', ObGroup::KIND_ROLE)
            ->where(fn ($q) => $q->whereIn('org_type', $types)->orWhereNull('org_type'))
            ->orderBy('ordering')->orderBy('name')
            ->get();
    }

    /**
     * Roles shown on the section's Organigramme tab: the offered roles plus
     * any other role still held there (e.g. from a previous organisation
     * type), so those holders stay visible and removable.
     *
     * @param  Collection<int|string, Collection<int, \stdClass>>  $holders
     * @return Collection<int, ObGroup>
     */
    public function rolesShown(Collection $holders): Collection
    {
        $offered = $this->roles();
        $extra = $holders->keys()->map(fn ($id) => (int) $id)->diff($offered->pluck('id')->map(fn ($id) => (int) $id));
        if ($extra->isEmpty()) {
            return $offered;
        }

        return $offered->concat(ObGroup::query()->whereIn('id', $extra->all())->orderBy('ordering')->orderBy('name')->get())
            ->values();
    }

    /**
     * Holders in the section, keyed by role id.
     *
     * @return Collection<int|string, Collection<int, \stdClass>>
     */
    public function holders(int $sectionId): Collection
    {
        return DB::table('ob_user_assignment as ua')
            ->join('pompier as p', 'ua.person_id', '=', 'p.P_ID')
            ->leftJoin('section as s', 's.S_ID', '=', 'p.P_SECTION')
            ->where('ua.section_id', $sectionId)
            ->orderBy('p.P_NOM')->orderBy('p.P_PRENOM')
            ->get(['ua.group_id', 'p.P_ID', 'p.P_NOM', 'p.P_PRENOM', 'p.P_CODE', 's.S_CODE'])
            ->groupBy('group_id');
    }

    /** @return Collection<int, \stdClass> P_ID, P_NOM, P_PRENOM, S_CODE */
    public function candidates(int $sectionId): Collection
    {
        $subtree = $this->scope->descendantIds($sectionId);

        return DB::table('pompier as p')
            ->leftJoin('section as s', 's.S_ID', '=', 'p.P_SECTION')
            // Home section, or a secondary membership (multi-site), in the subtree.
            ->where(fn ($q) => $q->whereIn('p.P_SECTION', $subtree)
                ->orWhereExists(fn ($sub) => $sub->from('ob_personnel_section as ps')
                    ->whereColumn('ps.person_id', 'p.P_ID')
                    ->whereIn('ps.section_id', $subtree)))
            ->where('p.P_OLD_MEMBER', 0)
            ->where('p.P_STATUT', '<>', 'EXT')
            ->orderBy('p.P_NOM')->orderBy('p.P_PRENOM')
            ->get(['p.P_ID', 'p.P_NOM', 'p.P_PRENOM', 's.S_CODE']);
    }

    public function assign(int $sectionId, int $roleId, int $personId): void
    {
        $exists = DB::table('ob_user_assignment')
            ->where(['person_id' => $personId, 'section_id' => $sectionId, 'group_id' => $roleId])
            ->exists();
        if ($exists) {
            return;
        }

        DB::table('ob_user_assignment')->insert([
            'person_id' => $personId, 'section_id' => $sectionId, 'group_id' => $roleId,
            'created_at' => now(), 'updated_at' => now(),
        ]);
        Audit::activity('section.role_assigned', ['target_p_id' => $personId, 'section_id' => $sectionId, 'group_id' => $roleId]);
    }

    public function revoke(int $sectionId, int $roleId, int $personId): void
    {
        $deleted = DB::table('ob_user_assignment')
            ->where(['person_id' => $personId, 'section_id' => $sectionId, 'group_id' => $roleId])
            ->delete();
        if ($deleted > 0) {
            Audit::activity('section.role_revoked', ['target_p_id' => $personId, 'section_id' => $sectionId, 'group_id' => $roleId]);
        }
    }
}
