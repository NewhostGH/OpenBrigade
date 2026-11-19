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
use App\Services\CompanyService;
use App\Services\ListSearch\Concerns\BulkByColumns;
use App\Services\ListSearch\HasBulkActions;
use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;
use Illuminate\Support\Facades\DB;

/**
 * Clients list (UI plan D2.4i). Field keys match the column keys of
 * CompanyController::companyColumns().
 */
class CompanyList implements HasBulkActions, ListDefinition
{
    use BulkByColumns;

    public function key(): string
    {
        return 'company';
    }

    public function fields(): array
    {
        $types = DB::table('type_company')->orderBy('TC_LIBELLE')->pluck('TC_LIBELLE', 'TC_CODE')
            ->map(fn ($label, $code) => (string) ($label ?: $code))->all();

        return [
            new ListField('nom', 'c.C_NAME', 'company.col_name'),
            new ListField('type', 'c.TC_CODE', 'company.col_type', ListField::ENUM, $types),
            new ListField('contact', 'c.C_CONTACT_NAME', 'company.col_contact'),
            new ListField('ville', 'c.C_CITY', 'company.col_city'),
            new ListField('cp', 'c.C_ZIP_CODE', 'company.col_zip'),
            new ListField('telephone', 'c.C_PHONE', 'company.col_phone'),
            new ListField('email', 'c.C_EMAIL', 'company.col_email'),
        ];
    }

    public function defaultColumns(): array
    {
        return ['nom', 'type', 'ville', 'telephone', 'email'];
    }

    public function bulkPermission(): int
    {
        return 29;
    }

    protected function bulkTable(): string
    {
        return 'company';
    }

    protected function bulkKey(): string
    {
        return 'C_ID';
    }

    protected function bulkSectionColumn(): ?string
    {
        return 'S_ID';
    }

    protected function bulkEditable(): array
    {
        return ['type', 'contact', 'ville', 'cp', 'telephone', 'email'];
    }

    /** Per client, as the edit form (CompanyService::canEdit); never the « private person » row. */
    protected function editableIds(array $ids, User $user): array
    {
        $service = app(CompanyService::class);

        return array_values(array_filter($ids, fn ($id) => $id !== CompanyService::PRIVATE_PERSON
            && ($c = $service->company($id)) !== null && $service->canEdit($user, $c)));
    }

    /** As the single delete (CompanyService::canDelete, then delete()). */
    protected function deleteOne(int $id, User $user): bool
    {
        $service = app(CompanyService::class);
        $company = $service->company($id);
        if ($company === null || ! $service->canDelete($user, $company)) {
            return false;
        }
        $service->delete($company);

        return true;
    }
}
