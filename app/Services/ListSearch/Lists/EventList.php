<?php

namespace App\Services\ListSearch\Lists;

use App\Services\FeatureService;
use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;
use App\Services\SectionScopeService;
use Illuminate\Support\Facades\DB;

/**
 * Activités list (UI plan D2.4f). Field keys match the column keys of
 * EventController::evenementColumns(). The list is grouped per activity:
 * « Date » searches any of its slots and sorts on the first one.
 */
class EventList implements ListDefinition
{
    public function __construct(
        private readonly FeatureService $features,
        private readonly SectionScopeService $scope,
    ) {}

    public function key(): string
    {
        return 'event';
    }

    public function fields(): array
    {
        $types = DB::table('type_evenement')->where('TE_CODE', '<>', 'MC')->orderBy('TE_LIBELLE')
            ->pluck('TE_LIBELLE', 'TE_CODE')->map(fn ($label, $code) => (string) ($label ?: $code))->all();

        return array_values(array_filter([
            new ListField('icon', 'evenement.TE_CODE', 'event.col_type_icon', sortable: false, searchable: false),
            new ListField('activite', 'evenement.E_LIBELLE', 'event.col_activity'),
            new ListField('type', 'evenement.TE_CODE', 'event.col_type', ListField::ENUM, $types),
            new ListField('lieu', 'evenement.E_LIEU', 'event.col_place'),
            new ListField('date', 'eh.EH_DATE_DEBUT', 'event.col_date', ListField::DATE, sortColumn: 'first_date'),
            $this->features->isEnabled('multi_site')
                ? new ListField('section', 'evenement.S_ID', 'event.col_section', ListField::ENUM,
                    collect($this->scope->options())->mapWithKeys(fn ($s) => [$s['S_ID'] => $s['S_CODE']])->all())
                : null,
            new ListField('statut', 'evenement.E_CLOSED', 'event.col_status', ListField::ENUM,
                ['0' => 'event.status_open', '1' => 'event.status_closed']),
            new ListField('code', 'evenement.E_CODE', 'event.col_code', ListField::NUMBER),
        ]));
    }

    public function defaultColumns(): array
    {
        return ['icon', 'activite', 'lieu', 'date', 'section', 'statut'];
    }
}
