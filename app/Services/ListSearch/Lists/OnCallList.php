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
use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;
use App\Services\OnCallService;
use Illuminate\Support\Facades\DB;

/**
 * Astreintes list under the month board (UI plan D2.4m). Field keys match the
 * column keys of DutyController::onCallColumns(); the month stays a page toggle.
 */
class OnCallList implements HasBulkActions, ListDefinition
{
    public function key(): string
    {
        return 'on_call';
    }

    public function fields(): array
    {
        return [
            new ListField('debut', 'a.AS_DEBUT', 'duty.on_call_col_start', ListField::DATE),
            new ListField('fin', 'a.AS_FIN', 'duty.on_call_col_end', ListField::DATE),
            new ListField('personnel', 'p.P_NOM', 'duty.on_call_col_member'),
            new ListField('role', 'a.GP_ID', 'duty.on_call_col_role', searchable: false, sortColumn: 'GP_DESCRIPTION'),
        ];
    }

    public function defaultColumns(): array
    {
        return ['debut', 'fin', 'personnel', 'role'];
    }

    public function bulkPermission(): int
    {
        return 26;
    }

    /** « Modifier » = the role (dates carry times: edited one by one). */
    public function bulkFields(): array
    {
        return [new ListField('role', 'a.GP_ID', 'duty.on_call_col_role', ListField::ENUM,
            app(OnCallService::class)->roles()->map(fn ($name) => (string) $name)->all())];
    }

    public function bulkUpdate(array $ids, string $field, string $value, User $user): int
    {
        if ($field !== 'role' || $value === '') {
            return 0;
        }
        $count = 0;
        foreach ($this->editable($ids, $user) as $entry) {
            $count += DB::table('astreinte')->where('AS_ID', $entry->AS_ID)->update(['GP_ID' => (int) $value]);
        }

        return $count;
    }

    public function bulkDelete(array $ids, User $user): int
    {
        $service = app(OnCallService::class);
        $entries = $this->editable($ids, $user);
        foreach ($entries as $entry) {
            $service->delete($entry);
        }

        return count($entries);
    }

    /**
     * Entries the user may change (OnCallService::canEdit: permission 26 in their section).
     *
     * @param  list<int|string>  $ids
     * @return list<\stdClass>
     */
    private function editable(array $ids, User $user): array
    {
        $service = app(OnCallService::class);

        return array_values(array_filter(array_map(fn ($id) => $service->entry((int) $id), $ids),
            fn ($e) => $e !== null && $service->canEdit($user, $e)));
    }
}
