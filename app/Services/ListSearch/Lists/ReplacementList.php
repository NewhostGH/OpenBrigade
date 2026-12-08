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
use App\Services\ListSearch\HasBulkActions;
use App\Services\ListSearch\HasDefaultCriteria;
use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;
use App\Services\ReplacementService;

/**
 * Remplacements list (UI plan D2.4g). Field keys match the column keys of
 * ReplacementController::remplacementColumns().
 */
class ReplacementList implements HasBulkActions, HasDefaultCriteria, ListDefinition
{
    public function key(): string
    {
        return 'replacement';
    }

    public function fields(): array
    {
        return [
            new ListField('activite', 'e.E_LIBELLE', 'replacement.col_activity'),
            new ListField('date', 'eh.EH_DATE_DEBUT', 'replacement.col_date', ListField::DATE),
            new ListField('remplace', 'p1.P_NOM', 'replacement.col_replaced'),
            new ListField('remplacant', 'p2.P_NOM', 'replacement.col_substitute'),
            new ListField('demande', 'r.REQUEST_DATE', 'replacement.col_requested', ListField::DATE),
            new ListField('statut', 'r.APPROVED', 'replacement.col_status', sortable: false, searchable: false),
            // Former « Mes remplacements / Ma section » tabs.
            ListField::custom('concerne', 'replacement.field_concerns', ListField::ENUM, [
                'mine' => 'replacement.tab_mine', 'section' => 'replacement.tab_section',
            ], function ($q, string $op, string $value): void {
                $user = auth()->user();
                $match = $value === 'section'
                    ? fn ($w) => $w->where('p1.P_SECTION', (int) $user->P_SECTION)->orWhere('p2.P_SECTION', (int) $user->P_SECTION)
                    : fn ($w) => $w->where('r.REPLACED', (int) $user->P_ID)->orWhere('r.SUBSTITUTE', (int) $user->P_ID);
                $op === 'is_not' ? $q->whereNot($match) : $q->where($match);
            }),
        ];
    }

    /** As the former « Mes remplacements » tab. */
    public function defaultCriteria(): array
    {
        // Managers (permission 41) start on their section, otherwise they see an empty list.
        $scope = auth()->user()?->hasPermission(41) ? 'section' : 'mine';

        return [['f' => 'concerne', 'o' => 'is', 'v' => $scope]];
    }

    public function defaultColumns(): array
    {
        return ['activite', 'date', 'remplace', 'remplacant', 'statut'];
    }

    public function bulkPermission(): int
    {
        return 41;
    }

    /** « Modifier » = decide: approve or refuse, as the request page. */
    public function bulkFields(): array
    {
        return [new ListField('decision', 'decision', 'replacement.field_decision', ListField::ENUM, [
            'approve' => 'replacement.action.approve', 'reject' => 'replacement.action.reject',
        ])];
    }

    public function bulkUpdate(array $ids, string $field, string $value, User $user): int
    {
        return $field === 'decision' && in_array($value, ['approve', 'reject'], true) ? $this->each($ids, $user, $value) : 0;
    }

    public function bulkDelete(array $ids, User $user): int
    {
        return $this->each($ids, $user, 'delete');
    }

    /**
     * Run one action on each request the user may run it on
     * (ReplacementService::actions(), as the request page).
     *
     * @param  list<int|string>  $ids
     */
    private function each(array $ids, User $user, string $action): int
    {
        $service = app(ReplacementService::class);
        $count = 0;
        foreach ($ids as $id) {
            $r = $service->replacement((int) $id);
            $event = $r !== null ? $service->event((int) $r->E_CODE) : null;
            if ($r === null || $event === null || ! in_array($action, $service->actions($user, $r, $event), true)) {
                continue;
            }
            $action === 'delete' ? $service->delete($r) : $service->{$action}($r, $user);
            $count++;
        }

        return $count;
    }
}
