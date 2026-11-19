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
use App\Services\ListSearch\HasDefaultCriteria;
use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;
use App\Services\SectionScopeService;
use Illuminate\Support\Facades\DB;

/**
 * Cotisations sheet (UI plan D2.4l): the member columns are list fields; the
 * payment inputs (payé, montant, date, commentaire) always show, since a
 * hidden input would clear its value on save.
 */
class DuesList implements HasBulkActions, HasDefaultCriteria, ListDefinition
{
    use BulkByColumns;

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
                ? ListField::sections('section', 'p.P_SECTION', 'dues.col_section', $this->scope->options(), sortColumn: 's.S_CODE')
                : null,
            new ListField('entree', 'p.P_DATE_ENGAGEMENT', 'dues.col_entry', ListField::DATE),
            new ListField('fin', 'p.P_FIN', 'dues.col_exit', ListField::DATE),
            // Former footer selects: payment mode, paid, archived members.
            new ListField('mode', 'p.TP_ID', 'dues.mode_label', ListField::ENUM,
                DB::table('type_paiement')->orderBy('TP_DESCRIPTION')->pluck('TP_DESCRIPTION', 'TP_ID')->map(fn ($l) => (string) $l)->all(),
                searchable: true),
            ListField::custom('paye', 'dues.col_paid', ListField::BOOL, [], fn ($q, string $op, string $value) => $value === '1'
                ? $q->whereNotNull('pc.PC_DATE') : $q->whereNull('pc.PC_DATE')),
            ListField::custom('archive', 'dues.archived', ListField::BOOL, [], fn ($q, string $op, string $value) => $value === '1'
                ? $q->where(fn ($w) => $w->where('p.P_OLD_MEMBER', '>', 0)->orWhere('p.SUSPENDU', '<>', 0))
                : $q->where('p.P_OLD_MEMBER', 0)->where('p.SUSPENDU', 0)),
        ]));
    }

    /** As the former « Membres actifs » default. */
    public function defaultCriteria(): array
    {
        return [['f' => 'archive', 'o' => 'is', 'v' => '0']];
    }

    public function defaultColumns(): array
    {
        return ['name', 'statut', 'section', 'mode', 'entree', 'fin'];
    }

    public function bulkPermission(): int
    {
        return 53;
    }

    /** « Supprimer » clears the period's payment of the ticked members (they stay). */
    public function bulkDeleteLabel(): string
    {
        return 'dues.bulk_clear';
    }

    protected function bulkTable(): string
    {
        return 'pompier';
    }

    protected function bulkKey(): string
    {
        return 'P_ID';
    }

    protected function bulkSectionColumn(): ?string
    {
        return 'P_SECTION';
    }

    protected function bulkEditable(): array
    {
        return ['mode'];
    }

    /** The payment of the sheet's period (year + periode sent with the sheet), refunds kept. */
    protected function deleteOne(int $id, User $user): bool
    {
        return DB::table('personnel_cotisation')->where('P_ID', $id)
            ->where('ANNEE', (int) request()->integer('year', now()->year))
            ->where('PERIODE_CODE', (string) request()->string('periode', 'A'))
            ->where('REMBOURSEMENT', 0)->delete() > 0;
    }
}
