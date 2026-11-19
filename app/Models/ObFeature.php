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

use App\Services\FeatureService;
use Illuminate\Database\Eloquent\Model;

/**
 * Canonical feature/module flag. Unifies the legacy `configuration` TAB 1
 * (Fonctionnalités) and TAB 6 (Modules) buckets behind a single registry that
 * drives the Administration ▸ Fonctionnalités screen and the runtime
 * `feature:<key>` gate. Table: ob_feature.
 *
 * @see FeatureService
 */
class ObFeature extends Model
{
    protected $table = 'ob_feature';

    protected $fillable = [
        'key', 'name', 'description', 'group', 'status', 'icon',
        'enabled', 'ordering', 'legacy_config_id',
    ];

    protected $casts = [
        'enabled' => 'boolean',
        'ordering' => 'integer',
        'legacy_config_id' => 'integer',
    ];

    /** Not yet migrated to the native app: surfaced with a WIP marker. */
    public function isWip(): bool
    {
        return $this->status === 'wip';
    }
}
