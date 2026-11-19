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

/**
 * A plugin registry: a URL serving a registry.json catalog (KASM-style:
 * admins can add third-party registries next to the official one).
 *
 * @property int $id
 * @property string $name
 * @property string $url
 * @property bool $enabled
 * @property bool $is_default
 * @property bool $verify_ssl
 * @property bool $verify_checksum
 */
class PluginRegistry extends Model
{
    protected $table = 'ob_plugin_registry';

    protected $fillable = ['name', 'url', 'enabled', 'is_default', 'verify_ssl', 'verify_checksum'];

    protected $attributes = [
        'enabled' => true,
        'is_default' => false,
        'verify_ssl' => true,
        'verify_checksum' => true,
    ];

    protected function casts(): array
    {
        return [
            'enabled' => 'boolean',
            'is_default' => 'boolean',
            'verify_ssl' => 'boolean',
            'verify_checksum' => 'boolean',
        ];
    }
}
