<?php

namespace App\Services\ListSearch\Lists;

use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;
use Illuminate\Support\Facades\DB;

/**
 * Absences list (UI plan D2.4h). Field keys match the column keys of
 * UnavailabilityController::indispoColumns(); the row actions always show.
 */
class UnavailabilityList implements ListDefinition
{
    public function key(): string
    {
        return 'unavailability';
    }

    public function fields(): array
    {
        $types = DB::table('type_indisponibilite')->orderBy('TI_LIBELLE')->pluck('TI_LIBELLE', 'TI_CODE')
            ->map(fn ($label, $code) => (string) ($label ?: $code))->all();

        return [
            new ListField('personnel', 'p.P_NOM', 'unavailability.col_person'),
            new ListField('type', 'i.TI_CODE', 'unavailability.col_type', ListField::ENUM, $types),
            new ListField('debut', 'i.I_DEBUT', 'unavailability.col_start', ListField::DATE),
            new ListField('fin', 'i.I_FIN', 'unavailability.col_end', ListField::DATE),
            new ListField('statut', 'i.I_STATUS', 'unavailability.col_status', ListField::ENUM, [
                'ATT' => 'unavailability.state_pending',
                'VAL' => 'unavailability.state_accepted',
                'REF' => 'unavailability.state_rejected',
                'ANN' => 'unavailability.state_cancelled',
            ]),
            new ListField('commentaire', 'i.I_COMMENT', 'unavailability.col_comment'),
        ];
    }

    public function defaultColumns(): array
    {
        return ['personnel', 'type', 'debut', 'fin', 'statut'];
    }
}
