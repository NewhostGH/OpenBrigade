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
 * Clients add / edit / delete and their responsables (#120, legacy
 * ins_company.php, upd_company.php, save_company.php, del_company.php,
 * upd_company_role.php).
 *
 * Permission 29 in the client's section to edit (45: a member may edit the
 * client they belong to), 19 and 37 to delete, 37 for the responsables.
 * C_ID 0 is "Particulier" and is never deleted.
 */
class CompanyService
{
    public const PRIVATE_PERSON = 0;

    public function __construct(private readonly SectionScopeService $scope) {}

    public function company(int $id): ?stdClass
    {
        return DB::table('company')->where('C_ID', $id)->first();
    }

    public function canEdit(User $user, stdClass $company): bool
    {
        return $user->hasPermissionInSection(29, (int) $company->S_ID)
            || ($user->hasPermission(45) && (int) $user->getAttribute('C_ID') === (int) $company->C_ID && (int) $company->C_ID > 0);
    }

    public function canDelete(User $user, stdClass $company): bool
    {
        return (int) $company->C_ID !== self::PRIVATE_PERSON
            && $user->hasPermissionInSection(19, (int) $company->S_ID) && $user->hasPermissionInSection(37, (int) $company->S_ID);
    }

    public function canManageRoles(User $user, stdClass $company): bool
    {
        return (int) $company->C_ID !== self::PRIVATE_PERSON && $user->hasPermissionInSection(37, (int) $company->S_ID);
    }

    /** Sections a client can be attached to (0 = all the organisation), with permission 29. @return Collection<int, stdClass> */
    public function sections(User $user): Collection
    {
        $visible = $this->scope->visibleSectionIds();

        return DB::table('section')->when($visible !== null, fn ($q) => $q->whereIn('S_ID', array_merge($visible, [0])))
            ->orderBy('S_ID')->orderBy('S_CODE')->get(['S_ID', 'S_CODE', 'S_DESCRIPTION'])
            ->filter(fn ($s) => $user->hasPermissionInSection(29, (int) $s->S_ID))->values();
    }

    /** @return array<string, mixed> */
    public function lookups(?stdClass $company): array
    {
        return [
            'types' => DB::table('type_company')->orderBy('TC_LIBELLE')->pluck('TC_LIBELLE', 'TC_CODE'),
            // Legacy: a secondary establishment of a client of the whole organisation.
            'parents' => DB::table('company')->where('S_ID', 0)->where('C_ID', '>', 0)
                ->when($company !== null, fn ($q) => $q->where('C_ID', '<>', $company->C_ID))->orderBy('C_NAME')->pluck('C_NAME', 'C_ID'),
        ];
    }

    /**
     * Roles of the client (legacy: the flagged ones only for clients of the
     * whole organisation) with their holder.
     *
     * @return list<array{code: string, label: string, person: ?int}>
     */
    public function roles(stdClass $company): array
    {
        $held = DB::table('company_role')->where('C_ID', $company->C_ID)->pluck('P_ID', 'TCR_CODE');

        return DB::table('type_company_role')->orderBy('TCR_CODE')->get()
            ->filter(fn ($r) => $r->TCR_FLAG === null || (int) $company->S_ID === 0)
            ->map(fn ($r) => ['code' => (string) $r->TCR_CODE, 'label' => (string) $r->TCR_DESCRIPTION, 'person' => isset($held[$r->TCR_CODE]) ? (int) $held[$r->TCR_CODE] : null])
            ->values()->all();
    }

    /** Members who can hold a role: active members of the visible sections and of the client itself. @return Collection<int, stdClass> */
    public function roleCandidates(stdClass $company): Collection
    {
        $visible = $this->scope->visibleSectionIds();

        return DB::table('pompier')->where('P_OLD_MEMBER', 0)
            ->where(fn ($q) => $q->where('C_ID', $company->C_ID)->when($visible !== null, fn ($w) => $w->orWhereIn('P_SECTION', $visible), fn ($w) => $w->orWhereRaw('1 = 1')))
            ->orderBy('P_NOM')->orderBy('P_PRENOM')->get(['P_ID', 'P_NOM', 'P_PRENOM', 'P_STATUT']);
    }

    /** @param  array<string, mixed>  $data */
    public function save(?stdClass $company, array $data, User $by): int
    {
        $text = fn (string $k, int $max) => ($v = trim(str_replace('"', '', (string) ($data[$k] ?? '')))) !== '' ? mb_substr($v, 0, $max) : null;
        $values = [
            'TC_CODE' => (string) $data['TC_CODE'],
            'C_NAME' => mb_substr(trim(str_replace('"', '', (string) $data['C_NAME'])), 0, 50),
            'S_ID' => (int) $data['S_ID'],
            'C_PARENT' => ! empty($data['C_PARENT']) ? (int) $data['C_PARENT'] : null,
            'C_DESCRIPTION' => $text('C_DESCRIPTION', 80),
            'C_SIRET' => $text('C_SIRET', 20),
            'C_ADDRESS' => $text('C_ADDRESS', 150),
            'C_ZIP_CODE' => $text('C_ZIP_CODE', 150),
            'C_CITY' => $text('C_CITY', 30),
            'C_CONTACT_NAME' => $text('C_CONTACT_NAME', 50),
            'C_PHONE' => $text('C_PHONE', 60),
            'C_FAX' => $text('C_FAX', 20),
            'C_EMAIL' => $text('C_EMAIL', 60),
        ];
        if ($company !== null) {
            DB::table('company')->where('C_ID', $company->C_ID)->update($values);
            Audit::activity('company.updated', ['company' => (int) $company->C_ID]);

            return (int) $company->C_ID;
        }

        // Legacy: C_ID is not auto-incremented.
        return DB::transaction(function () use ($values, $by): int {
            $id = (int) DB::table('company')->lockForUpdate()->max('C_ID') + 1;
            DB::table('company')->insert($values + ['C_ID' => $id, 'C_CREATED_BY' => (int) $by->P_ID, 'C_CREATE_DATE' => now()->toDateString()]);
            Audit::activity('company.created', ['company' => $id]);

            return $id;
        });
    }

    /** @param  array<string, ?int>  $holders  role code => P_ID (null clears) */
    public function saveRoles(stdClass $company, array $holders): void
    {
        $allowed = array_column($this->roles($company), 'code');
        DB::transaction(function () use ($company, $holders, $allowed): void {
            foreach ($allowed as $code) {
                DB::table('company_role')->where(['C_ID' => $company->C_ID, 'TCR_CODE' => $code])->delete();
                if (! empty($holders[$code])) {
                    DB::table('company_role')->insert(['C_ID' => $company->C_ID, 'TCR_CODE' => $code, 'P_ID' => (int) $holders[$code]]);
                }
            }
        });
        Audit::activity('company.roles', ['company' => (int) $company->C_ID]);
    }

    /** Delete the client; its members become private persons, its activities lose it. */
    public function delete(stdClass $company): void
    {
        $id = (int) $company->C_ID;
        DB::transaction(function () use ($id): void {
            DB::table('pompier')->where('C_ID', $id)->update(['C_ID' => self::PRIVATE_PERSON]);
            DB::table('evenement')->where('C_ID', $id)->update(['C_ID' => null]);
            DB::table('company_role')->where('C_ID', $id)->delete();
            DB::table('company')->where('C_PARENT', $id)->update(['C_PARENT' => null]);
            DB::table('company')->where('C_ID', $id)->delete();
        });
        Audit::activity('company.deleted', ['company' => $id]);
    }
}
