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
use App\Services\FeatureService;
use App\Services\ListSearch\Concerns\BulkByColumns;
use App\Services\ListSearch\HasBulkActions;
use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;
use App\Services\SectionScopeService;
use Illuminate\Support\Facades\DB;

/**
 * Véhicules list (UI plan D2.4a). Field keys match the column keys of
 * VehicleController::vehicleColumns(); columns are those of its list query.
 */
class VehicleList implements HasBulkActions, ListDefinition
{
    use BulkByColumns;

    public function __construct(
        private readonly FeatureService $features,
        private readonly SectionScopeService $scope,
    ) {}

    public function key(): string
    {
        return 'vehicle';
    }

    public function fields(): array
    {
        $types = DB::table('type_vehicule')->orderBy('TV_CODE')->pluck('TV_LIBELLE', 'TV_CODE')
            ->map(fn ($label, $code) => $label ?: $code)->all();
        $positions = DB::table('vehicule_position')->orderByDesc('VP_OPERATIONNEL')->orderBy('VP_LIBELLE')
            ->pluck('VP_LIBELLE', 'VP_ID')->all();

        return array_values(array_filter([
            new ListField('type', 'vehicule.TV_CODE', 'vehicle.col_type', ListField::ENUM, $types),
            new ListField('indicatif', 'vehicule.V_INDICATIF', 'vehicle.col_indicatif'),
            new ListField('immat', 'vehicule.V_IMMATRICULATION', 'vehicle.col_immat'),
            $this->features->isEnabled('multi_site')
                ? ListField::sections('section', 'vehicule.S_ID', 'vehicle.col_section', $this->scope->options())
                : null,
            new ListField('modele', 'vehicule.V_MODELE', 'vehicle.col_modele'),
            new ListField('annee', 'vehicule.V_ANNEE', 'vehicle.col_annee', ListField::NUMBER),
            new ListField('statut', 'vehicule.VP_ID', 'vehicle.col_statut', ListField::ENUM, $positions),
            new ListField('assurance', 'vehicule.V_ASS_DATE', 'vehicle.col_assurance', ListField::DATE),
            new ListField('ct', 'vehicule.V_CT_DATE', 'vehicle.col_ct', ListField::DATE),
            new ListField('revision', 'vehicule.V_REV_DATE', 'vehicle.col_revision', ListField::DATE),
            new ListField('titre', 'vehicule.V_TITRE_DATE', 'vehicle.col_titre', ListField::DATE),
            new ListField('neige', 'vehicule.V_FLAG1', 'vehicle.col_neige', ListField::BOOL),
            new ListField('clim', 'vehicule.V_FLAG2', 'vehicle.col_clim', ListField::BOOL),
            new ListField('pa', 'vehicule.V_FLAG3', 'vehicle.col_pa', ListField::BOOL),
            new ListField('att', 'vehicule.V_FLAG4', 'vehicle.col_att', ListField::BOOL),
        ]));
    }

    public function defaultColumns(): array
    {
        return ['type', 'indicatif', 'immat', 'section', 'modele', 'statut', 'assurance', 'ct'];
    }

    public function bulkPermission(): int
    {
        return 17;
    }

    protected function bulkDeletePermission(): int
    {
        return 19;
    }

    protected function bulkTable(): string
    {
        return 'vehicule';
    }

    protected function bulkKey(): string
    {
        return 'V_ID';
    }

    protected function bulkSectionColumn(): ?string
    {
        return 'S_ID';
    }

    protected function bulkEditable(): array
    {
        return ['statut', 'section', 'modele', 'annee', 'assurance', 'ct', 'revision', 'titre', 'neige', 'clim', 'pa', 'att'];
    }

    /** As VehicleController::destroy(): off its activities, then gone. */
    protected function deleteOne(int $id, User $user): bool
    {
        DB::table('evenement_vehicule')->where('V_ID', $id)->delete();

        return DB::table('vehicule')->where('V_ID', $id)->delete() > 0;
    }
}
