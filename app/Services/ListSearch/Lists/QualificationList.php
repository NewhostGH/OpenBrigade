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
use App\Services\QualificationService;
use Illuminate\Support\Facades\DB;

/**
 * Compétences list (UI plan D2.4e). Field keys match the column keys of
 * PersonnelController::qualificationsColumns().
 */
class QualificationList implements HasBulkActions, ListDefinition
{
    public function key(): string
    {
        return 'qualification';
    }

    public function fields(): array
    {
        $postes = DB::table('poste')->orderBy('TYPE')->pluck('TYPE', 'PS_ID')
            ->map(fn ($label, $id) => (string) ($label ?: $id))->all();

        return [
            new ListField('personnel', 'p.P_NOM', 'personnel.qual_col_member'),
            new ListField('type', 'q.PS_ID', 'personnel.qual_col_type', ListField::ENUM, $postes),
            new ListField('valeur', 'q.Q_VAL', 'personnel.qual_col_value'),
            new ListField('expiration', 'q.Q_EXPIRATION', 'personnel.qual_col_expiry', ListField::DATE),
            // Former « Expirant bientôt » / « Expirées » tabs.
            ListField::custom('statut', 'personnel.qual_col_status', ListField::ENUM, [
                'ok' => 'personnel.qual_status_ok', 'expiring' => 'personnel.qual_status_expiring', 'expired' => 'personnel.qual_status_expired',
            ], function ($q, string $op, string $value): void {
                $today = now()->toDateString();
                $warn = now()->addDays(30)->toDateString();
                $match = fn ($w) => match ($value) {
                    'expired' => $w->whereNotNull('q.Q_EXPIRATION')->where('q.Q_EXPIRATION', '<', $today),
                    'expiring' => $w->whereNotNull('q.Q_EXPIRATION')->where('q.Q_EXPIRATION', '>=', $today)->where('q.Q_EXPIRATION', '<=', $warn),
                    default => $w->whereNull('q.Q_EXPIRATION')->orWhere('q.Q_EXPIRATION', '>', $warn),
                };
                $op === 'is_not' ? $q->whereNot($match) : $q->where($match);
            }, showable: true),
        ];
    }

    public function defaultColumns(): array
    {
        return ['personnel', 'type', 'valeur', 'expiration', 'statut'];
    }

    public function bulkPermission(): int
    {
        return 56;
    }

    public function bulkFields(): array
    {
        return array_values(array_filter($this->fields(), fn (ListField $f) => in_array($f->key, ['valeur', 'expiration'], true)));
    }

    public function bulkUpdate(array $ids, string $field, string $value, User $user): int
    {
        $column = ['valeur' => 'Q_VAL', 'expiration' => 'Q_EXPIRATION'][$field] ?? null;
        if ($column === null) {
            return 0;
        }
        $count = 0;
        foreach ($this->editable($ids, $user) as [$pid, $psId]) {
            $count += DB::table('qualification')->where('P_ID', $pid)->where('PS_ID', $psId)->update([$column => $value === '' ? null : $value]);
        }

        return $count;
    }

    public function bulkDelete(array $ids, User $user): int
    {
        $count = 0;
        foreach ($this->editable($ids, $user) as [$pid, $psId]) {
            $count += DB::table('qualification')->where('P_ID', $pid)->where('PS_ID', $psId)->delete();
        }

        return $count;
    }

    /**
     * The « member:competence » keys the user may change, as the single edit
     * (QualificationService::canEdit), within their own section like the list.
     *
     * @param  list<int|string>  $ids
     * @return list<array{0: int, 1: int}>
     */
    private function editable(array $ids, User $user): array
    {
        $service = app(QualificationService::class);
        $out = [];
        foreach ($ids as $key) {
            [$pid, $psId] = array_map('intval', explode(':', (string) $key) + [1 => 0]);
            $section = DB::table('pompier')->where('P_ID', $pid)->value('P_SECTION');
            $poste = $service->poste($psId);
            if ($section !== null && (int) $section === (int) $user->P_SECTION && $poste !== null
                && $service->canEdit($user, $poste, $pid, (int) $section)) {
                $out[] = [$pid, $psId];
            }
        }

        return $out;
    }
}
