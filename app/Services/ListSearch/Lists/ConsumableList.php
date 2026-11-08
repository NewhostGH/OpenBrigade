<?php

namespace App\Services\ListSearch\Lists;

use App\Services\FeatureService;
use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;
use App\Services\SectionScopeService;
use Illuminate\Support\Facades\DB;

/**
 * Consommables list (UI plan D2.4c). Field keys match the column keys of
 * ConsumableController::consommableColumns().
 */
class ConsumableList implements ListDefinition
{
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
                ? new ListField('section', 'c.S_ID', 'consumable.col_section', ListField::ENUM,
                    collect($this->scope->options())->mapWithKeys(fn ($s) => [$s['S_ID'] => $s['S_CODE']])->all())
                : null,
            new ListField('qte_min', 'c.C_NOMBRE', 'consumable.col_quantity', ListField::NUMBER),
            new ListField('minimum', 'c.C_MINIMUM', 'consumable.col_minimum', ListField::NUMBER),
            new ListField('lieu', 'c.C_LIEU_STOCKAGE', 'consumable.col_place'),
            new ListField('peremption', 'c.C_DATE_PEREMPTION', 'consumable.col_expiry', ListField::DATE),
            new ListField('statut', 'alert_level', 'consumable.col_status', searchable: false),
        ]));
    }

    public function defaultColumns(): array
    {
        return ['type', 'description', 'section', 'qte_min', 'lieu', 'peremption', 'statut'];
    }
}
