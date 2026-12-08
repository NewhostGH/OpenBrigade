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

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Group or role definition (section-scoped habilitation model).
 *
 * Table: ob_group. `id` preserves the legacy GP_ID so that pompier.GP_ID /
 * GP_ID2 (global group membership) keep referencing it.
 */
class ObGroup extends Model
{
    protected $table = 'ob_group';

    public $incrementing = false;

    protected $keyType = 'int';

    protected $fillable = ['id', 'name', 'kind', 'usage', 'org_type', 'ordering', 'is_system', 'password_policy_id'];

    protected $casts = [
        'is_system' => 'boolean',
        'ordering' => 'integer',
        'org_type' => 'integer',
    ];

    public const KIND_GROUP = 'group';

    public const KIND_ROLE = 'role';

    /** Feature grants attached to this group/role. */
    public function permissions(): HasMany
    {
        return $this->hasMany(ObGroupPermission::class, 'group_id');
    }

    public function passwordPolicy(): BelongsTo
    {
        return $this->belongsTo(ObPasswordPolicy::class, 'password_policy_id');
    }

    /** @param Builder $query */
    public function scopeGroups($query)
    {
        return $query->where('kind', self::KIND_GROUP);
    }

    /** @param Builder $query */
    public function scopeRoles($query)
    {
        return $query->where('kind', self::KIND_ROLE);
    }

    public function isProtected(): bool
    {
        $reserved = array_merge(
            array_map('intval', array_keys((array) config('habilitations.base_groups', []))),
            [(int) config('habilitations.block_group_id', -1)],
        );

        return $this->is_system || in_array((int) $this->id, $reserved, true);
    }
}
