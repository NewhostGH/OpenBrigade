<?php

namespace App\Services\ListSearch\Lists;

use App\Services\CustomFieldService;
use App\Services\FeatureService;
use App\Services\ListSearch\ListDefinition;
use App\Services\ListSearch\ListField;
use App\Services\SectionScopeService;

/**
 * Personnel list (UI plan D2.4d). Field keys match the column keys of
 * PersonnelController::personnelColumns(); custom fields are showable only.
 */
class PersonnelList implements ListDefinition
{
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
                ? new ListField('section', 'pompier.P_SECTION', 'personnel.col_section', ListField::ENUM,
                    collect($this->scope->options())->mapWithKeys(fn ($s) => [$s['S_ID'] => $s['S_CODE']])->all())
                : null,
            new ListField('entree', 'pompier.P_DATE_ENGAGEMENT', 'personnel.col_entry', ListField::DATE),
            new ListField('statut', 'pompier.P_STATUT', 'personnel.col_status', ListField::ENUM, (array) config('personnel.statuts')),
            new ListField('etat', 'pompier.P_OLD_MEMBER', 'personnel.col_position', sortable: false, searchable: false),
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

    public function defaultColumns(): array
    {
        return ['photo', 'grade', 'name', 'birthdate', 'phone', 'code', 'section', 'entree', 'statut', 'etat'];
    }
}
