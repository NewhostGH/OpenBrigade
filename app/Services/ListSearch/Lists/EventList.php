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
use App\Services\EventDeletionService;
use App\Services\FeatureService;
use App\Services\ListSearch\Concerns\BulkByColumns;
use App\Services\ListSearch\HasBulkActions;
use App\Services\ListSearch\HasDefaultCriteria;
use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;
use App\Services\SectionScopeService;
use Illuminate\Support\Facades\DB;

/**
 * Activités list (UI plan D2.4f). Field keys match the column keys of
 * EventController::evenementColumns(). The list is grouped per activity:
 * « Date » searches any of its slots and sorts on the first one.
 */
class EventList implements HasBulkActions, HasDefaultCriteria, ListDefinition
{
    use BulkByColumns;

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
                ? ListField::sections('section', 'evenement.S_ID', 'event.col_section', $this->scope->options())
                : null,
            new ListField('statut', 'evenement.E_CLOSED', 'event.col_status', ListField::ENUM,
                ['0' => 'event.status_open', '1' => 'event.status_closed']),
            new ListField('code', 'evenement.E_CODE', 'event.col_code', ListField::NUMBER),
            // Former « Période » select: upcoming = a slot ends today or later,
            // past = a slot started before today (an ongoing activity is both).
            ListField::custom('periode', 'event.filter_period', ListField::ENUM, [
                'upcoming' => 'event.filter_upcoming', 'past' => 'event.filter_past',
            ], function ($q, string $op, string $value): void {
                $today = now()->toDateString();
                $slot = fn ($w) => $w->select(DB::raw(1))->from('evenement_horaire as ehp')
                    ->whereColumn('ehp.E_CODE', 'evenement.E_CODE')
                    ->where($value === 'past' ? 'ehp.EH_DATE_DEBUT' : 'ehp.EH_DATE_FIN', $value === 'past' ? '<' : '>=', $today);
                $op === 'is_not' ? $q->whereNotExists($slot) : $q->whereExists($slot);
            }),
        ]));
    }

    /** As the former « À venir » default. */
    public function defaultCriteria(): array
    {
        return [['f' => 'periode', 'o' => 'is', 'v' => 'upcoming']];
    }

    public function defaultColumns(): array
    {
        return ['icon', 'activite', 'lieu', 'date', 'section', 'statut'];
    }

    public function bulkPermission(): int
    {
        return 15;
    }

    protected function bulkDeletePermission(): int
    {
        return 19;
    }

    protected function bulkTable(): string
    {
        return 'evenement';
    }

    protected function bulkKey(): string
    {
        return 'E_CODE';
    }

    /** Only the activities of the member's own sections: those of a parent section stay theirs. */
    protected function bulkSectionColumn(): ?string
    {
        return 'S_ID';
    }

    protected function bulkEditable(): array
    {
        return ['type', 'lieu', 'section', 'statut'];
    }

    /** As the single delete (EventDeletionService: participants, slots, documents…). */
    protected function deleteOne(int $id, User $user): bool
    {
        app(EventDeletionService::class)->delete($id);

        return true;
    }
}
