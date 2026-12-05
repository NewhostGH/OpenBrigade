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

use App\Models\Personnel;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The planning folders of a member file: expense claims, availability, calendar and absences,
 * each with what the viewer may see and do. A folder the viewer may not see is null.
 */
class MemberFileService
{
    public function __construct(
        private readonly ExpenseNoteService $expenses,
        private readonly AvailabilityMonthService $months,
    ) {}

    /** @return array{notes: Collection<int, \stdClass>, canCreate: bool}|null */
    public function expenses(User $viewer, Personnel $person): ?array
    {
        $section = (int) $person->P_SECTION;
        $own = (int) $viewer->P_ID === (int) $person->P_ID;
        $manager = $this->expenses->isManager($viewer, $section);
        if (! $own && ! $manager && ! $viewer->hasPermissionInSection(59, $section)) {
            return null;
        }

        return [
            'notes' => $this->expenses->list($viewer, ['person' => (int) $person->P_ID])->take(50),
            'canCreate' => ($own && $viewer->hasPermission(77)) || $manager,
        ];
    }

    /**
     * One month of the member's availability, as the own view of Disponibilités draws it.
     *
     * @return array<string, mixed>|null
     */
    public function availability(User $viewer, Personnel $person, int $monthOffset): ?array
    {
        $section = (int) $person->P_SECTION;
        $own = (int) $viewer->P_ID === (int) $person->P_ID;
        $edit = ($own && $viewer->hasPermission(38)) || $viewer->hasPermissionInSection(10, $section);
        if (! $own && ! $edit && ! $viewer->hasPermissionInSection(38, $section) && ! $viewer->hasPermissionInSection(56, $section)) {
            return null;
        }
        $first = now()->startOfMonth()->addMonths($monthOffset);

        return $this->months->forPeople([(int) $person->P_ID], $first, $first->copy()->endOfMonth()) + [
            'pid' => (int) $person->P_ID,
            'first' => $first,
            'month' => $monthOffset,
            'canEdit' => $edit,
        ];
    }

    /** Whether the viewer may see the member's calendar (activities and absences). */
    public function calendar(User $viewer, Personnel $person): bool
    {
        return (int) $viewer->P_ID === (int) $person->P_ID || $viewer->hasPermissionInSection(56, (int) $person->P_SECTION);
    }

    /**
     * The member's absences of the last twelve months and to come, newest first.
     *
     * @return array{absences: Collection<int, \stdClass>, canDeclare: bool, canManage: bool, isSelf: bool}|null
     */
    public function absences(User $viewer, Personnel $person): ?array
    {
        $section = (int) $person->P_SECTION;
        $own = (int) $viewer->P_ID === (int) $person->P_ID;
        $manage = $viewer->hasPermissionInSection(12, $section);
        if (! $own && ! $manage && ! $viewer->hasPermissionInSection(56, $section)) {
            return null;
        }

        return [
            'absences' => DB::table('indisponibilite as i')
                ->leftJoin('type_indisponibilite as ti', 'i.TI_CODE', '=', 'ti.TI_CODE')
                ->where('i.P_ID', (int) $person->P_ID)
                ->where('i.I_FIN', '>=', Carbon::today()->subYear()->toDateString())
                ->orderByDesc('i.I_DEBUT')
                ->limit(100)
                ->get(['i.I_CODE', 'i.P_ID', 'i.I_DEBUT', 'i.I_FIN', 'i.I_STATUS', 'i.I_COMMENT', 'ti.TI_LIBELLE']),
            'canDeclare' => ($own && $viewer->hasPermission(11)) || $manage,
            'canManage' => $manage,
            'isSelf' => $own,
        ];
    }
}
