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
 * Notes de frais list. Field keys match the column keys of
 * ExpenseNoteController::listColumns(). Read-only: no mass action.
 */
class ExpenseNoteList implements ListDefinition
{
    public function __construct(private readonly SectionScopeService $scope) {}

    public function key(): string
    {
        return 'expense';
    }

    public function fields(): array
    {
        return [
            new ListField('numero', 'n.NF_CODE3', 'expense.col_number', sortColumn: 'n.NF_ID'),
            new ListField('date', 'n.NF_CREATE_DATE', 'expense.col_date', ListField::DATE),
            new ListField('personne', 'p.P_NOM', 'expense.col_person'),
            ListField::sections('section', 'n.S_ID', 'expense.col_section', $this->scope->options(ignoreChosen: true), sortColumn: 's.S_CODE'),
            ListField::custom('statut', 'expense.col_status', ListField::ENUM, [
                'CRE' => 'expense.status.CRE', 'ATTV' => 'expense.status.ATTV', 'VAL' => 'expense.status.VAL',
                'VAL2' => 'expense.status.VAL2', 'REMB' => 'expense.status.REMB', 'REJ' => 'expense.status.REJ', 'ANN' => 'expense.status.ANN',
            ], function ($q, string $op, string $value): void {
                // « Validée une fois » is VAL or the legacy VAL1.
                $codes = $value === 'VAL' ? ['VAL', 'VAL1'] : [$value];
                $op === 'is_not' ? $q->whereNotIn('n.FS_CODE', $codes) : $q->whereIn('n.FS_CODE', $codes);
            }, showable: true),
            new ListField('montant', 'n.TOTAL_AMOUNT', 'expense.col_amount', ListField::NUMBER),
        ];
    }

    public function defaultColumns(): array
    {
        return ['numero', 'date', 'personne', 'section', 'statut', 'montant'];
    }
}
