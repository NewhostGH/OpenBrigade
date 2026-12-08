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

use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;
use App\Services\SectionScopeService;

/**
 * Historique SMS list (UI plan D2.4n). Field keys match the column keys of
 * SmsHistoryController::columns().
 */
class SmsHistoryList implements ListDefinition
{
    public function __construct(private readonly SectionScopeService $scope) {}

    public function key(): string
    {
        return 'sms_history';
    }

    public function fields(): array
    {
        return [
            new ListField('name', 'p.P_NOM', 'communication.sms_col_name'),
            ListField::sections('section', 'p.P_SECTION', 'communication.sms_col_section', $this->scope->options(), sortColumn: 'se.S_CODE'),
            new ListField('date', 's.S_DATE', 'communication.sms_col_date', ListField::DATE),
            new ListField('nb', 's.S_NB', 'communication.sms_col_nb', ListField::NUMBER),
            new ListField('account', 'sm.S_CODE', 'communication.sms_col_account'),
            new ListField('text', 's.S_TEXTE', 'communication.sms_col_text'),
        ];
    }

    public function defaultColumns(): array
    {
        return ['name', 'section', 'date', 'nb', 'account', 'text'];
    }
}
