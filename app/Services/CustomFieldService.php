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

namespace App\Services;

use App\Models\Personnel;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use stdClass;

/**
 * Custom fields (legacy `custom_field` + one values table per object type).
 *
 * Admins define extra fields (checkbox, text, textarea) for an object type
 * (CF_ENTITY); each object gets one value per field. Only members exist so
 * far; another type needs an ENTITIES entry, a values table and a screen that
 * renders the fields.
 *
 * Member rules, ported from upd_personnel.php / save_personnel.php:
 *  - a manager (permission 2) sees and edits every field of every member;
 *  - otherwise a field is shown only when CF_USER_VISIBLE, and the member may
 *    edit it on their own profile only when CF_USER_MODIFIABLE as well.
 * An empty text or an unchecked box deletes the stored value.
 */
class CustomFieldService
{
    public const TYPES = ['checkbox', 'text', 'textarea'];

    public const PERSONNEL = 'personnel';

    /**
     * Object types that can carry custom fields: label (lang key), the table
     * holding the values and its column pointing at the object.
     *
     * @var array<string, array{label: string, values_table: string, owner_key: string}>
     */
    public const ENTITIES = [
        self::PERSONNEL => [
            'label' => 'admin.references.custom_field.entity_personnel',
            'values_table' => 'custom_field_personnel', // legacy table, still read by the legacy profile
            'owner_key' => 'P_ID',
        ],
    ];

    /**
     * Fields in display order, for one object type or all of them.
     *
     * @return Collection<int, stdClass>
     */
    public function fields(?string $entity = null): Collection
    {
        return DB::table('custom_field')
            ->when($entity !== null, fn ($q) => $q->where('CF_ENTITY', $entity))
            ->orderByRaw('CF_ORDER IS NULL')
            ->orderBy('CF_ORDER')
            ->orderBy('CF_ID')
            ->get();
    }

    /** Delete a field and every object's value for it. */
    public function delete(int $cfId): void
    {
        $entity = DB::table('custom_field')->where('CF_ID', $cfId)->value('CF_ENTITY');
        $table = self::ENTITIES[$entity]['values_table'] ?? null;

        DB::transaction(function () use ($cfId, $table): void {
            if ($table !== null) {
                DB::table($table)->where('CF_ID', $cfId)->delete();
            }
            DB::table('custom_field')->where('CF_ID', $cfId)->delete();
        });
    }

    /**
     * Number of objects with a value, per field id.
     *
     * @return array<int, int>
     */
    public function usageCounts(): array
    {
        $counts = [];
        foreach (self::ENTITIES as $entity) {
            foreach (DB::table($entity['values_table'])->groupBy('CF_ID')->selectRaw('CF_ID, COUNT(*) as nb')->get() as $row) {
                $counts[(int) $row->CF_ID] = (int) $row->nb;
            }
        }

        return $counts;
    }

    /**
     * Fields the viewer may see on $personnel's profile, each with its stored
     * `value` and a `editable` flag.
     *
     * @return Collection<int, stdClass>
     */
    public function forProfile(Personnel $personnel, User $viewer): Collection
    {
        $manager = $viewer->hasPermission(2);
        $self = (int) $viewer->P_ID === (int) $personnel->P_ID;

        $values = DB::table('custom_field_personnel')
            ->where('P_ID', $personnel->P_ID)
            ->pluck('CFP_VALUE', 'CF_ID');

        return $this->fields(self::PERSONNEL)
            ->filter(fn ($f) => $manager || (int) $f->CF_USER_VISIBLE === 1)
            ->map(function ($f) use ($values, $manager, $self) {
                $f->value = $values[$f->CF_ID] ?? null;
                $f->editable = $manager || ($self && (int) $f->CF_USER_MODIFIABLE === 1);

                return $f;
            })
            ->values();
    }

    /**
     * Save the posted `cf<CF_ID>` inputs for every field the viewer may edit;
     * other fields are left untouched whatever was posted.
     */
    public function save(Personnel $personnel, User $viewer, array $input): void
    {
        foreach ($this->forProfile($personnel, $viewer)->where('editable', true) as $field) {
            $raw = $input['cf'.$field->CF_ID] ?? '';
            $value = $field->CF_TYPE === 'checkbox'
                ? ($raw ? '1' : '')
                : trim((string) $raw);

            $key = ['P_ID' => $personnel->P_ID, 'CF_ID' => $field->CF_ID];

            if ($value === '') {
                DB::table('custom_field_personnel')->where($key)->delete();
            } elseif ($value !== $field->value) {
                DB::table('custom_field_personnel')->updateOrInsert($key, [
                    'CFP_VALUE' => $value,
                    'CFP_DATE' => now(),
                ]);
            }
        }
    }

    /**
     * Validation rules for the posted values, built from each field's type,
     * max length and numeric flag.
     *
     * @return array<string, list<string>>
     */
    public function rules(Personnel $personnel, User $viewer): array
    {
        $rules = [];
        foreach ($this->forProfile($personnel, $viewer)->where('editable', true) as $field) {
            if ($field->CF_TYPE === 'checkbox') {
                $rules['cf'.$field->CF_ID] = ['nullable', 'boolean'];

                continue;
            }
            $max = (int) $field->CF_MAXLENGTH > 0 ? (int) $field->CF_MAXLENGTH : 1000;
            // With `numeric`, Laravel reads max:N as a value, not a length.
            $rule = (int) $field->CF_NUMERIC === 1
                ? ['nullable', 'numeric', 'regex:/^.{0,'.$max.'}$/su']
                : ['nullable', 'string', 'max:'.$max];
            $rules['cf'.$field->CF_ID] = $rule;
        }

        return $rules;
    }

    /**
     * Field titles keyed by input name, so validation messages name the field.
     *
     * @return array<string, string>
     */
    public function attributeNames(): array
    {
        return $this->fields(self::PERSONNEL)
            ->mapWithKeys(fn ($f) => ['cf'.$f->CF_ID => (string) $f->CF_TITLE])
            ->all();
    }

    /**
     * Every stored value, keyed by member then field, for list columns and exports.
     *
     * @return array<int, array<int, string>>
     */
    public function valuesByPerson(): array
    {
        $map = [];
        foreach (DB::table('custom_field_personnel')->get(['P_ID', 'CF_ID', 'CFP_VALUE']) as $row) {
            $map[(int) $row->P_ID][(int) $row->CF_ID] = (string) $row->CFP_VALUE;
        }

        return $map;
    }
}
