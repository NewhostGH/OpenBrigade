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

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $ldap_domain_id
 * @property string $ou_dn
 * @property string|null $extra_filter
 * @property string $action allow|deny|assign
 * @property int|null $group_id
 * @property int|null $section_id
 * @property int $priority
 */
class LdapOuRule extends Model
{
    protected $table = 'ldap_ou_rules';

    protected $fillable = [
        'ldap_domain_id', 'ou_dn', 'extra_filter', 'action',
        'group_id', 'role_id', 'section_id', 'priority',
    ];

    protected $casts = ['priority' => 'integer'];

    public function domain(): BelongsTo
    {
        return $this->belongsTo(LdapDomain::class, 'ldap_domain_id');
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(ObGroup::class, 'group_id');
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(ObGroup::class, 'role_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'section_id', 'S_ID');
    }
}
