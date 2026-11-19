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
 * On-call periods (astreintes) add / edit / delete (#120, legacy
 * astreinte_edit.php, astreinte_save.php): who is on call for which role of
 * a section, from when to when. Permission 26 in the section. The role is a
 * section role of OpenBrigade (ob_group); entries made in eBrigade keep their
 * groupe label.
 */
class OnCallService
{
    public function __construct(
        private readonly SectionScopeService $scope,
        private readonly OrganisationSetupService $setup,
    ) {}

    public function entry(int $id): ?stdClass
    {
        return DB::table('astreinte')->where('AS_ID', $id)->first();
    }

    public function canEdit(User $user, stdClass $entry): bool
    {
        return $user->hasPermissionInSection(26, (int) $entry->S_ID);
    }

    /** @return Collection<int, stdClass> */
    public function sections(User $user): Collection
    {
        $visible = $this->scope->visibleSectionIds();

        return DB::table('section')->when($visible !== null, fn ($q) => $q->whereIn('S_ID', $visible))
            ->orderBy('S_CODE')->get(['S_ID', 'S_CODE', 'S_DESCRIPTION'])
            ->filter(fn ($s) => $user->hasPermissionInSection(26, (int) $s->S_ID))->values();
    }

    /** Section roles of the organisation type (and custom ones). @return Collection<int|string, string> */
    public function roles(): Collection
    {
        $types = $this->setup->activeRoleOrgTypes();

        return DB::table('ob_group')->where('kind', 'role')
            ->where(fn ($q) => $q->whereIn('org_type', array_filter($types, fn ($t) => $t !== null))->orWhereNull('org_type')) // + custom roles
            ->orderBy('ordering')->orderBy('name')->pluck('name', 'id');
    }

    /** Active internal members of the visible sections. @return Collection<int, stdClass> */
    public function people(): Collection
    {
        $visible = $this->scope->visibleSectionIds();

        return DB::table('pompier as p')->leftJoin('section as s', 's.S_ID', '=', 'p.P_SECTION')
            ->where('p.P_OLD_MEMBER', 0)->where('p.P_STATUT', '<>', 'EXT')
            ->when($visible !== null, fn ($q) => $q->whereIn('p.P_SECTION', $visible))
            ->orderBy('p.P_NOM')->orderBy('p.P_PRENOM')->get(['p.P_ID', 'p.P_NOM', 'p.P_PRENOM', 's.S_CODE']);
    }

    /** Label of an entry's role: OpenBrigade role, else the eBrigade group. */
    public function roleLabel(int $id): string
    {
        return (string) (DB::table('ob_group')->where('id', $id)->where('kind', 'role')->value('name') ?? DB::table('groupe')->where('GP_ID', $id)->value('GP_DESCRIPTION') ?? '');
    }

    /** @param  array{S_ID: int, GP_ID: int, P_ID: int, AS_DEBUT: string, AS_FIN: string}  $data */
    public function save(?stdClass $entry, array $data, User $by): int
    {
        $values = [
            'S_ID' => (int) $data['S_ID'], 'GP_ID' => (int) $data['GP_ID'], 'P_ID' => (int) $data['P_ID'],
            'AS_DEBUT' => $data['AS_DEBUT'], 'AS_FIN' => $data['AS_FIN'],
            'AS_UPDATED_BY' => (int) $by->P_ID, 'AS_UPDATE_DATE' => now(),
        ];
        if ($entry === null) {
            $id = (int) DB::table('astreinte')->insertGetId($values, 'AS_ID');
            Audit::activity('oncall.created', ['oncall' => $id, 'person' => $values['P_ID']]);

            return $id;
        }
        DB::table('astreinte')->where('AS_ID', $entry->AS_ID)->update($values);
        Audit::activity('oncall.updated', ['oncall' => (int) $entry->AS_ID, 'person' => $values['P_ID']]);

        return (int) $entry->AS_ID;
    }

    public function delete(stdClass $entry): void
    {
        DB::table('astreinte')->where('AS_ID', $entry->AS_ID)->delete();
        Audit::activity('oncall.deleted', ['oncall' => (int) $entry->AS_ID, 'person' => (int) $entry->P_ID]);
    }
}
