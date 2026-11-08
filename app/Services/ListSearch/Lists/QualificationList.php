<?php

namespace App\Services\ListSearch\Lists;

use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;
use Illuminate\Support\Facades\DB;

/**
 * Compétences list (UI plan D2.4e). Field keys match the column keys of
 * PersonnelController::qualificationsColumns().
 */
class QualificationList implements ListDefinition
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
            new ListField('statut', 'status', 'personnel.qual_col_status', searchable: false),
        ];
    }

    public function defaultColumns(): array
    {
        return ['personnel', 'type', 'valeur', 'expiration', 'statut'];
    }
}
