<?php

namespace App\Services\ListSearch\Lists;

use App\Services\FeatureService;
use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;
use App\Services\SectionScopeService;
use Illuminate\Support\Facades\DB;

/**
 * Matériels list (UI plan D2.4b). Field keys match the column keys of
 * EquipmentController::equipmentColumns().
 */
class EquipmentList implements ListDefinition
{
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
                ? new ListField('section', 'm.S_ID', 'equipment.field_section', ListField::ENUM,
                    collect($this->scope->options())->mapWithKeys(fn ($s) => [$s['S_ID'] => $s['S_CODE']])->all())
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
}
