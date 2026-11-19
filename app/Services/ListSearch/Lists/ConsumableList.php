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
use App\Services\ConsumableService;
use App\Services\FeatureService;
use App\Services\ListSearch\Concerns\BulkByColumns;
use App\Services\ListSearch\HasBulkActions;
use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;
use App\Services\SectionScopeService;
use Illuminate\Support\Facades\DB;

/**
 * Consommables list (UI plan D2.4c). Field keys match the column keys of
 * ConsumableController::consommableColumns().
 */
class ConsumableList implements HasBulkActions, ListDefinition
{
    use BulkByColumns;

    public function __construct(
        private readonly FeatureService $features,
        private readonly SectionScopeService $scope,
    ) {}

    public function key(): string
    {
        return 'consumable';
    }

    public function fields(): array
    {
        $types = DB::table('type_consommable')->orderBy('TC_DESCRIPTION')->pluck('TC_DESCRIPTION', 'TC_ID')
            ->map(fn ($label, $id) => (string) ($label ?: $id))->all();

        return array_values(array_filter([
            new ListField('type', 'c.TC_ID', 'consumable.col_type', ListField::ENUM, $types),
            new ListField('description', 'c.C_DESCRIPTION', 'consumable.col_description'),
            $this->features->isEnabled('multi_site')
                ? ListField::sections('section', 'c.S_ID', 'consumable.col_section', $this->scope->options())
                : null,
            new ListField('qte_min', 'c.C_NOMBRE', 'consumable.col_quantity', ListField::NUMBER),
            new ListField('minimum', 'c.C_MINIMUM', 'consumable.col_minimum', ListField::NUMBER),
            new ListField('lieu', 'c.C_LIEU_STOCKAGE', 'consumable.col_place'),
            new ListField('peremption', 'c.C_DATE_PEREMPTION', 'consumable.col_expiry', ListField::DATE),
            new ListField('statut', 'alert_level', 'consumable.col_status', searchable: false),
            // Former « Alertes seulement » switch: expiring within 90 days or under the minimum.
            ListField::custom('alerte', 'consumable.field_alert', ListField::BOOL, [], function ($q, string $op, string $value): void {
                $soon = now()->addDays(90)->toDateString();
                $alert = fn ($w) => $w->where(fn ($d) => $d->whereNotNull('c.C_DATE_PEREMPTION')->where('c.C_DATE_PEREMPTION', '<=', $soon))
                    ->orWhere(fn ($m) => $m->where('c.C_MINIMUM', '>', 0)->whereColumn('c.C_NOMBRE', '<', 'c.C_MINIMUM'));
                $value === '1' ? $q->where($alert) : $q->whereNot($alert);
            }),
        ]));
    }

    public function defaultColumns(): array
    {
        return ['type', 'description', 'section', 'qte_min', 'lieu', 'peremption', 'statut'];
    }

    public function bulkPermission(): int
    {
        return 71;
    }

    protected function bulkTable(): string
    {
        return 'consommable';
    }

    protected function bulkKey(): string
    {
        return 'C_ID';
    }

    protected function bulkSectionColumn(): ?string
    {
        return 'S_ID';
    }

    protected function bulkEditable(): array
    {
        return ['type', 'description', 'section', 'qte_min', 'minimum', 'lieu', 'peremption'];
    }

    /** Per stock, as the edit form (ConsumableService::canEdit: permission 71 in its section). */
    protected function editableIds(array $ids, User $user): array
    {
        $service = app(ConsumableService::class);

        return array_values(array_filter($ids, fn ($id) => ($stock = $service->stock($id)) !== null && $service->canEdit($user, $stock)));
    }

    /** As the single delete (ConsumableService::delete: movements kept, unlinked). */
    protected function deleteOne(int $id, User $user): bool
    {
        $service = app(ConsumableService::class);
        $stock = $service->stock($id);
        if ($stock === null || ! $service->canEdit($user, $stock)) {
            return false;
        }
        $service->delete($stock);

        return true;
    }
}
