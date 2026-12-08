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
use App\Services\CustomFieldService;
use App\Services\FeatureService;
use App\Services\ListSearch\Concerns\BulkByColumns;
use App\Services\ListSearch\HasBulkActions;
use App\Services\ListSearch\HasDefaultCriteria;
use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;
use App\Services\SectionScopeService;
use Illuminate\Support\Facades\DB;

/**
 * Personnel list (UI plan D2.4d). Field keys match the column keys of
 * PersonnelController::personnelColumns(); custom fields are showable only.
 */
class PersonnelList implements HasBulkActions, HasDefaultCriteria, ListDefinition
{
    use BulkByColumns;

    public function __construct(
        private readonly FeatureService $features,
        private readonly SectionScopeService $scope,
        private readonly CustomFieldService $customFields,
    ) {}

    public function key(): string
    {
        return 'personnel';
    }

    public function fields(): array
    {
        $fields = array_values(array_filter([
            new ListField('photo', 'pompier.P_PHOTO', 'personnel.col_photo', sortable: false, searchable: false),
            $this->features->isEnabled('grades') ? new ListField('grade', 'pompier.P_GRADE', 'personnel.col_grade') : null,
            new ListField('name', 'pompier.P_NOM', 'personnel.col_name'),
            new ListField('prenom', 'pompier.P_PRENOM', 'personnel.col_first_name'),
            new ListField('birthdate', 'pompier.P_BIRTHDATE', 'personnel.col_birthdate', ListField::DATE),
            new ListField('phone', 'pompier.P_PHONE', 'personnel.col_phone'),
            new ListField('code', 'pompier.P_CODE', 'personnel.col_code'),
            $this->features->isEnabled('multi_site')
                ? ListField::sections('section', 'pompier.P_SECTION', 'personnel.col_section', $this->scope->options())
                : null,
            new ListField('entree', 'pompier.P_DATE_ENGAGEMENT', 'personnel.col_entry', ListField::DATE),
            new ListField('statut', 'pompier.P_STATUT', 'personnel.col_status', ListField::ENUM, (array) config('personnel.statuts')),
            // Former « Position » select: active, archived or blocked account.
            ListField::custom('etat', 'personnel.col_position', ListField::ENUM, [
                'actif' => 'personnel.pos_actif', 'archive' => 'personnel.pos_archive', 'bloqued' => 'personnel.pos_bloqued',
            ], function ($q, string $op, string $value): void {
                $match = fn ($w) => match ($value) {
                    'archive' => $w->where('pompier.P_OLD_MEMBER', '>', 0),
                    'bloqued' => $w->where('pompier.GP_ID', -1)->where('pompier.P_OLD_MEMBER', 0),
                    default => $w->where('pompier.P_OLD_MEMBER', 0)->where('pompier.GP_ID', '<>', -1),
                };
                match ($op) {
                    'is' => $q->where($match),
                    'is_not' => $q->whereNot($match),
                    default => null,
                };
            }, showable: true),
            new ListField('email', 'pompier.P_EMAIL', 'personnel.col_email'),
            new ListField('phone2', 'pompier.P_PHONE2', 'personnel.col_phone2'),
            new ListField('city', 'pompier.P_CITY', 'personnel.col_city'),
            new ListField('zip', 'pompier.P_ZIP_CODE', 'personnel.col_zip'),
            new ListField('profession', 'pompier.P_PROFESSION', 'personnel.col_profession'),
            new ListField('sexe', 'pompier.P_SEXE', 'personnel.col_sex'),
            new ListField('fin', 'pompier.P_FIN', 'personnel.col_end', ListField::DATE),
            new ListField('licence', 'pompier.P_LICENCE', 'personnel.col_licence'),
            new ListField('licenceExpiry', 'pompier.P_LICENCE_EXPIRY', 'personnel.col_licence_expiry', ListField::DATE),
        ]));

        $manager = auth()->user()?->hasPermission(2) ?? false;
        foreach ($this->customFields->fields(CustomFieldService::PERSONNEL) as $f) {
            if ($manager || (int) $f->CF_USER_VISIBLE === 1) {
                $fields[] = new ListField('cf'.(int) $f->CF_ID, 'pompier.P_ID', (string) $f->CF_TITLE, sortable: false, searchable: false);
            }
        }

        return $fields;
    }

    /** As the former « Actif » and « Sauf externes » selects. */
    public function defaultCriteria(): array
    {
        return [
            ['f' => 'etat', 'o' => 'is', 'v' => 'actif'],
            ['f' => 'statut', 'o' => 'is_not', 'v' => 'EXT'],
        ];
    }

    public function defaultColumns(): array
    {
        return ['photo', 'grade', 'name', 'birthdate', 'phone', 'code', 'section', 'entree', 'statut', 'etat'];
    }

    public function bulkPermission(): int
    {
        return 2;
    }

    /** Members are archived, never deleted (their history stays): the panel says so. */
    public function bulkDeleteLabel(): string
    {
        return 'personnel.bulk_archive';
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
        return ['statut', 'section', 'entree', 'fin', 'profession', 'city', 'zip', 'licence', 'licenceExpiry'];
    }

    /** Permission 2 in the member's own section, as the member form. */
    protected function editableIds(array $ids, User $user): array
    {
        $sections = DB::table('pompier')->whereIn('P_ID', $ids)->pluck('P_SECTION', 'P_ID');

        return array_values(array_filter($ids, fn ($id) => $user->hasPermissionInSection(2, (int) ($sections[$id] ?? 0))));
    }

    /** « Supprimer » archives (P_OLD_MEMBER, end date today when empty); never one's own account. */
    protected function deleteOne(int $id, User $user): bool
    {
        if ($id === (int) $user->P_ID || $this->editableIds([$id], $user) === []) {
            return false;
        }

        return DB::table('pompier')->where('P_ID', $id)->where('P_OLD_MEMBER', 0)
            ->update(['P_OLD_MEMBER' => 1, 'P_FIN' => DB::raw('COALESCE(P_FIN, '.DB::getPdo()->quote(now()->toDateString()).')')]) > 0;
    }
}
