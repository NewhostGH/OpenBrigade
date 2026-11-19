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
use Illuminate\Support\Carbon;

/**
 * An installed plugin (code under plugins/<slug>, see App\Services\Plugins).
 *
 * @property int $id
 * @property string $slug
 * @property string $name
 * @property string $version
 * @property string $min_app_version
 * @property string $max_app_version
 * @property bool $enabled
 * @property Carbon|null $installed_at
 */
class Plugin extends Model
{
    protected $table = 'ob_plugin';

    protected $fillable = ['slug', 'name', 'version', 'min_app_version', 'max_app_version', 'enabled', 'installed_at'];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'installed_at' => 'datetime',
        ];
    }
}
