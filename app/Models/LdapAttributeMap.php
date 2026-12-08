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
 * @property string $ldap_attr
 * @property string $local_field
 * @property bool $overwrite
 */
class LdapAttributeMap extends Model
{
    protected $table = 'ldap_attribute_maps';

    protected $fillable = ['ldap_domain_id', 'ldap_attr', 'local_field', 'overwrite'];

    protected $casts = ['overwrite' => 'boolean'];

    public function domain(): BelongsTo
    {
        return $this->belongsTo(LdapDomain::class, 'ldap_domain_id');
    }
}
