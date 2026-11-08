<?php

namespace App\Services\ListSearch\Lists;

use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;
use Illuminate\Support\Facades\DB;

/**
 * Clients list (UI plan D2.4i). Field keys match the column keys of
 * CompanyController::companyColumns().
 */
class CompanyList implements ListDefinition
{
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
}
