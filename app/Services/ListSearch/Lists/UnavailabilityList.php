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

namespace App\Services\ListSearch\Lists;

use App\Models\User;
use App\Services\AbsenceDecisionService;
use App\Services\ListSearch\HasBulkActions;
use App\Services\ListSearch\HasDefaultCriteria;
use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;
use Illuminate\Support\Facades\DB;

/**
 * Absences list (UI plan D2.4h). Field keys match the column keys of
 * UnavailabilityController::indispoColumns(); the row actions always show.
 */
class UnavailabilityList implements HasBulkActions, HasDefaultCriteria, ListDefinition
{
    public function key(): string
    {
        return 'unavailability';
    }

    public function fields(): array
    {
        $types = DB::table('type_indisponibilite')->orderBy('TI_LIBELLE')->pluck('TI_LIBELLE', 'TI_CODE')
            ->map(fn ($label, $code) => (string) ($label ?: $code))->all();

        return [
            new ListField('personnel', 'p.P_NOM', 'unavailability.col_person'),
            new ListField('type', 'i.TI_CODE', 'unavailability.col_type', ListField::ENUM, $types),
            new ListField('debut', 'i.I_DEBUT', 'unavailability.col_start', ListField::DATE),
            new ListField('fin', 'i.I_FIN', 'unavailability.col_end', ListField::DATE),
            new ListField('statut', 'i.I_STATUS', 'unavailability.col_status', ListField::ENUM, [
                'ATT' => 'unavailability.state_pending',
                'VAL' => 'unavailability.state_accepted',
                'REF' => 'unavailability.state_rejected',
                'ANN' => 'unavailability.state_cancelled',
            ]),
            new ListField('commentaire', 'i.I_COMMENT', 'unavailability.col_comment'),
            // Former « Ma section / Mes absences » tabs.
            ListField::custom('concerne', 'unavailability.field_concerns', ListField::ENUM, [
                'section' => 'unavailability.tab_section', 'mine' => 'unavailability.tab_mine',
            ], function ($q, string $op, string $value): void {
                $user = auth()->user();
                $match = $value === 'mine'
                    ? fn ($w) => $w->where('i.P_ID', (int) $user->P_ID)
                    : fn ($w) => $w->where('p.P_SECTION', (int) $user->P_SECTION);
                $op === 'is_not' ? $q->whereNot($match) : $q->where($match);
            }),
        ];
    }

    /** As the former « Ma section » and « En attente » tabs. */
    public function defaultCriteria(): array
    {
        return [
            ['f' => 'concerne', 'o' => 'is', 'v' => 'section'],
            ['f' => 'statut', 'o' => 'is', 'v' => 'ATT'],
        ];
    }

    public function defaultColumns(): array
    {
        return ['personnel', 'type', 'debut', 'fin', 'statut'];
    }

    public function bulkPermission(): int
    {
        return 11;
    }

    /** Absences are cancelled (kept, « Annulée »), not deleted: the panel says so. */
    public function bulkDeleteLabel(): string
    {
        return 'unavailability.bulk_cancel';
    }

    /** « Modifier » = decide: accept or refuse, as the row buttons. */
    public function bulkFields(): array
    {
        return [new ListField('decision', 'decision', 'unavailability.field_decision', ListField::ENUM, [
            'accept' => 'unavailability.accept', 'reject' => 'unavailability.reject',
        ])];
    }

    public function bulkUpdate(array $ids, string $field, string $value, User $user): int
    {
        if ($field !== 'decision' || ! in_array($value, ['accept', 'reject'], true)) {
            return 0;
        }
        $service = app(AbsenceDecisionService::class);
        $count = 0;
        foreach ($ids as $id) {
            $absence = $service->find((int) $id);
            if ($absence !== null && $absence->I_CANCEL === null && $service->canDecide($user, $absence)) {
                $service->decide($absence, $value, $user);
                $count++;
            }
        }

        return $count;
    }

    public function bulkDelete(array $ids, User $user): int
    {
        $service = app(AbsenceDecisionService::class);
        $count = 0;
        foreach ($ids as $id) {
            $absence = $service->find((int) $id);
            if ($absence !== null && $absence->I_CANCEL === null && $service->canCancel($user, $absence)) {
                $service->cancel($absence);
                $count++;
            }
        }

        return $count;
    }
}
