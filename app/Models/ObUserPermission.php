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
 * Per-person ACL override (the most specific habilitation tier). A row grants
 * (effect=allow) or refuses (effect=deny) a feature (F_ID) for one person,
 * optionally scoped to a section (section_id = -1 means global, inherited to
 * descendants like a role; 0 is the real root section). Beats every group/role grant and the section
 * ceiling: see {@see App\Services\PermissionResolver}. Table: ob_user_permission.
 */
class ObUserPermission extends Model
{
    public const EFFECT_ALLOW = 'allow';

    public const EFFECT_DENY = 'deny';

    protected $table = 'ob_user_permission';

    protected $fillable = ['person_id', 'section_id', 'feature_id', 'effect'];

    protected $casts = [
        'person_id' => 'integer',
        'section_id' => 'integer',
        'feature_id' => 'integer',
    ];

    protected $attributes = [
        'section_id' => -1, // global by default (SectionScopeService::ALL)
        'effect' => self::EFFECT_ALLOW,
    ];

    public function person(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'person_id', 'P_ID');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'section_id', 'S_ID');
    }

    public function feature(): BelongsTo
    {
        return $this->belongsTo(LegacyFeature::class, 'feature_id', 'F_ID');
    }
}
