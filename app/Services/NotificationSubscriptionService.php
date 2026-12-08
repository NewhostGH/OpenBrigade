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
use Illuminate\Support\Facades\DB;

/**
 * Email notification subscriptions ("Mes préférences" ▸ Notifications).
 * A notification type is a fonctionnalite: the TF_ID 10 family plus a few
 * validation permissions that also send mail. Members holding the permission
 * receive the notification unless they opted out: a notification_block row
 * (P_ID, F_ID) means "do not send", as in legacy.
 *
 * Senders call wants() before mailing a member for a given type.
 */
class NotificationSubscriptionService
{
    public const NOTIFICATION_FAMILY = 10;

    /** Validation permissions whose holders are also mailed. */
    public const EXTRA_TYPES = [13, 48, 73, 74];

    /** Garde notifications only exist with the on-call roster. */
    private const GARDE_TYPE = 60;

    /** Diploma printing: only offered to those who manage it at the root. */
    private const DIPLOMA_TYPE = 48;

    public function __construct(
        private readonly FeatureService $features,
        private readonly PermissionResolver $permissions,
    ) {}

    /**
     * Types offered to $member, as seen by $viewer: whether $member holds the
     * permission (otherwise the type is shown but cannot be ticked) and
     * whether $member is subscribed.
     *
     * @return list<array{id: int, label: string, description: string, allowed: bool, subscribed: bool}>
     */
    public function typesFor(User $member, User $viewer): array
    {
        $blocked = $this->blockedIds((int) $member->P_ID);
        $home = $member->P_SECTION !== null ? (int) $member->P_SECTION : null;

        $types = DB::table('fonctionnalite')
            ->where(fn ($q) => $q->where('TF_ID', self::NOTIFICATION_FAMILY)->orWhereIn('F_ID', self::EXTRA_TYPES))
            ->orderBy('F_LIBELLE')
            ->get(['F_ID', 'F_LIBELLE', 'F_DESCRIPTION']);

        $out = [];
        foreach ($types as $t) {
            $id = (int) $t->F_ID;
            if ($id === self::GARDE_TYPE && ! $this->features->isEnabled('gardes')) {
                continue;
            }
            if ($id === self::DIPLOMA_TYPE && ! $viewer->hasPermissionInSection(self::DIPLOMA_TYPE, 0)) {
                continue;
            }

            $out[] = [
                'id' => $id,
                'label' => (string) $t->F_LIBELLE,
                'description' => (string) $t->F_DESCRIPTION,
                // Evaluated in the member's home section, not the viewer's session.
                'allowed' => $this->permissions->allows($member, $id, $home),
                'subscribed' => ! in_array($id, $blocked, true),
            ];
        }

        return $out;
    }

    /**
     * Replace the member's opt-outs: every offered type missing from
     * $subscribed is blocked.
     *
     * @param  list<int>  $offered  type ids shown on the form
     * @param  list<int>  $subscribed  type ids left ticked
     */
    public function save(int $personId, array $offered, array $subscribed): void
    {
        $blocked = array_values(array_diff($offered, $subscribed));

        DB::transaction(function () use ($personId, $offered, $blocked): void {
            DB::table('notification_block')->where('P_ID', $personId)->whereIn('F_ID', $offered)->delete();
            foreach ($blocked as $fid) {
                DB::table('notification_block')->insert(['P_ID' => $personId, 'F_ID' => $fid]);
            }
        });
    }

    /** Whether the member wants mail for this notification type. */
    public function wants(int $personId, int $typeId): bool
    {
        try {
            return ! DB::table('notification_block')->where('P_ID', $personId)->where('F_ID', $typeId)->exists();
        } catch (\Throwable) {
            return true;
        }
    }

    /** @return list<int> */
    private function blockedIds(int $personId): array
    {
        return DB::table('notification_block')->where('P_ID', $personId)->pluck('F_ID')
            ->map(fn ($v) => (int) $v)->all();
    }
}
