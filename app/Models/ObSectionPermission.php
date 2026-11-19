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
 * A feature (F_ID) refused by a section's ceiling (deny-list). A row denies the
 * feature for the section and all its descendants; absence of rows = nothing
 * denied. Table: ob_section_permission.
 */
class ObSectionPermission extends Model
{
    protected $table = 'ob_section_permission';

    protected $fillable = ['section_id', 'feature_id'];

    protected $casts = [
        'section_id' => 'integer',
        'feature_id' => 'integer',
    ];

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'section_id', 'S_ID');
    }

    public function feature(): BelongsTo
    {
        return $this->belongsTo(LegacyFeature::class, 'feature_id', 'F_ID');
    }
}
