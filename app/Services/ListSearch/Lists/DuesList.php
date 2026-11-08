<?php

namespace App\Services\ListSearch\Lists;

use App\Services\FeatureService;
use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;
use App\Services\SectionScopeService;

/**
 * Cotisations sheet (UI plan D2.4l): the member columns are list fields; the
 * payment inputs (payé, montant, date, commentaire) always show, since a
 * hidden input would clear its value on save.
 */
class DuesList implements ListDefinition
{
    public function __construct(
        private readonly FeatureService $features,
        private readonly SectionScopeService $scope,
    ) {}

    public function key(): string
    {
        return 'dues';
    }

    public function fields(): array
    {
        return array_values(array_filter([
            new ListField('name', 'p.P_NOM', 'dues.col_name'),
            new ListField('statut', 'p.P_STATUT', 'dues.col_status', ListField::ENUM, (array) config('personnel.statuts')),
            $this->features->isEnabled('multi_site')
                ? new ListField('section', 'p.P_SECTION', 'dues.col_section', ListField::ENUM,
                    collect($this->scope->options())->mapWithKeys(fn ($s) => [$s['S_ID'] => $s['S_CODE']])->all(), sortColumn: 's.S_CODE')
                : null,
            new ListField('entree', 'p.P_DATE_ENGAGEMENT', 'dues.col_entry', ListField::DATE),
            new ListField('fin', 'p.P_FIN', 'dues.col_exit', ListField::DATE),
        ]));
    }

    public function defaultColumns(): array
    {
        return ['name', 'statut', 'section', 'entree', 'fin'];
    }
}
