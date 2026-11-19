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
use App\Services\EquipmentService;
use App\Services\FeatureService;
use App\Services\ListSearch\Concerns\BulkByColumns;
use App\Services\ListSearch\HasBulkActions;
use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;
use App\Services\SectionScopeService;
use Illuminate\Support\Facades\DB;

/**
 * Matériels list (UI plan D2.4b). Field keys match the column keys of
 * EquipmentController::equipmentColumns().
 */
class EquipmentList implements HasBulkActions, ListDefinition
{
    use BulkByColumns;

    public function __construct(
        private readonly FeatureService $features,
        private readonly SectionScopeService $scope,
    ) {}

    public function key(): string
    {
        return 'equipment';
    }

    public function fields(): array
    {
        $types = DB::table('type_materiel')->orderBy('TM_DESCRIPTION')->pluck('TM_DESCRIPTION', 'TM_ID')
            ->map(fn ($label, $id) => (string) ($label ?: $id))->all();
        $positions = DB::table('vehicule_position')->orderByDesc('VP_OPERATIONNEL')->orderBy('VP_LIBELLE')
            ->pluck('VP_LIBELLE', 'VP_ID')->all();

        return array_values(array_filter([
            new ListField('type', 'm.TM_ID', 'equipment.col_type', ListField::ENUM, $types),
            new ListField('modele', 'm.MA_MODELE', 'equipment.col_model'),
            $this->features->isEnabled('multi_site')
                ? ListField::sections('section', 'm.S_ID', 'equipment.field_section', $this->scope->options())
                : null,
            new ListField('serie', 'm.MA_NUMERO_SERIE', 'equipment.col_serial'),
            new ListField('inventaire', 'm.MA_INVENTAIRE', 'equipment.field_inventory'),
            new ListField('lieu', 'm.MA_LIEU_STOCKAGE', 'equipment.col_place'),
            new ListField('statut', 'm.VP_ID', 'equipment.field_position', ListField::ENUM, $positions),
            new ListField('annee', 'm.MA_ANNEE', 'equipment.field_year', ListField::NUMBER),
            new ListField('revision', 'm.MA_REV_DATE', 'equipment.col_revision', ListField::DATE),
            new ListField('qte', 'm.MA_NB', 'equipment.col_quantity', ListField::NUMBER),
        ]));
    }

    public function defaultColumns(): array
    {
        return ['type', 'modele', 'section', 'serie', 'lieu', 'revision', 'qte'];
    }

    public function bulkPermission(): int
    {
        return 70;
    }

    protected function bulkTable(): string
    {
        return 'materiel';
    }

    protected function bulkKey(): string
    {
        return 'MA_ID';
    }

    protected function bulkSectionColumn(): ?string
    {
        return 'S_ID';
    }

    protected function bulkEditable(): array
    {
        return ['type', 'modele', 'section', 'lieu', 'statut', 'annee', 'revision', 'qte'];
    }

    /** Per item, as the edit form (EquipmentService::canEdit: section right, 24 for lent items). */
    protected function editableIds(array $ids, User $user): array
    {
        $service = app(EquipmentService::class);

        return array_values(array_filter($ids, fn ($id) => ($item = $service->item($id)) !== null && $service->canEdit($user, $item)));
    }

    /** As the single delete: EquipmentService::canDelete, then delete(). */
    protected function deleteOne(int $id, User $user): bool
    {
        $service = app(EquipmentService::class);
        $item = $service->item($id);
        if ($item === null || ! $service->canDelete($user, $item)) {
            return false;
        }
        $service->delete($item);

        return true;
    }
}
