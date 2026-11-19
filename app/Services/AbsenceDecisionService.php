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

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Accepting, refusing and cancelling an absence: one place for the single
 * buttons of the absence list and its mass actions (UI plan D2.10h).
 */
class AbsenceDecisionService
{
    public function __construct(private readonly WorkAvailabilityService $coherence) {}

    /** The absence with its member's section, or null. */
    public function find(int $code): ?object
    {
        return DB::table('indisponibilite as i')
            ->leftJoin('pompier as p', 'i.P_ID', '=', 'p.P_ID')
            ->where('i.I_CODE', $code)
            ->select('i.*', 'p.P_SECTION')
            ->first();
    }

    /** Permission 12 in the member's section, never on one's own absence. */
    public function canDecide(User $user, object $absence): bool
    {
        return (int) $absence->P_ID !== (int) $user->P_ID
            && $user->hasPermissionInSection(12, $absence->P_SECTION !== null ? (int) $absence->P_SECTION : null);
    }

    /** Own absence, or permission 12 in the member's section. */
    public function canCancel(User $user, object $absence): bool
    {
        return (int) $absence->P_ID === (int) $user->P_ID
            || $user->hasPermissionInSection(12, $absence->P_SECTION !== null ? (int) $absence->P_SECTION : null);
    }

    /** @param 'accept'|'reject' $decision */
    public function decide(object $absence, string $decision, User $by): void
    {
        if ($decision === 'accept') {
            DB::table('indisponibilite')->where('I_CODE', $absence->I_CODE)->update([
                'I_STATUS' => 'VAL',
                'I_ACCEPT' => now(),
                'I_STATUS_BY' => (int) $by->P_ID,
            ]);
            $this->markParticipationsAbsent($absence);
            $this->coherence->syncAbsence($absence);

            return;
        }
        DB::table('indisponibilite')->where('I_CODE', $absence->I_CODE)->update([
            'I_STATUS' => 'REF',
            'I_ACCEPT' => null,
            'I_STATUS_BY' => (int) $by->P_ID,
        ]);
    }

    public function cancel(object $absence): void
    {
        DB::table('indisponibilite')->where('I_CODE', $absence->I_CODE)->update([
            'I_CANCEL' => now(),
            'I_STATUS' => 'ANN',
        ]);
    }

    /**
     * When a full-day absence is accepted, excuse the person from any activities
     * they were signed up for within the absence window (mirrors the legacy
     * behaviour of clearing the duty board).
     */
    private function markParticipationsAbsent(object $absence): void
    {
        if ((int) $absence->I_JOUR_COMPLET !== 1) {
            return;
        }

        $codes = DB::table('evenement_horaire')
            ->whereBetween('EH_DATE_DEBUT', [$absence->I_DEBUT, $absence->I_FIN ?: $absence->I_DEBUT])
            ->where('EH_DATE_DEBUT', '>=', now()->toDateString())
            ->pluck('E_CODE');

        if ($codes->isEmpty()) {
            return;
        }

        DB::table('evenement_participation')
            ->where('P_ID', (int) $absence->P_ID)
            ->whereIn('E_CODE', $codes)
            ->update(['EP_ABSENT' => 1, 'EP_EXCUSE' => 1, 'EP_REMINDER' => 0]);
    }
}
