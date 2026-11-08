<?php

namespace App\Services\ListSearch\Lists;

use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;

/**
 * Astreintes list under the month board (UI plan D2.4m). Field keys match the
 * column keys of DutyController::onCallColumns(); the month stays a page toggle.
 */
class OnCallList implements ListDefinition
{
    public function key(): string
    {
        return 'on_call';
    }

    public function fields(): array
    {
        return [
            new ListField('debut', 'a.AS_DEBUT', 'duty.on_call_col_start', ListField::DATE),
            new ListField('fin', 'a.AS_FIN', 'duty.on_call_col_end', ListField::DATE),
            new ListField('personnel', 'p.P_NOM', 'duty.on_call_col_member'),
            new ListField('role', 'a.GP_ID', 'duty.on_call_col_role', searchable: false, sortColumn: 'GP_DESCRIPTION'),
        ];
    }

    public function defaultColumns(): array
    {
        return ['debut', 'fin', 'personnel', 'role'];
    }
}
