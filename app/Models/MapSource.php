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
 * One map source (Administration ▸ Configuration ▸ Localisation): a vector style, raster tiles,
 * terrain-RGB tiles or building vector tiles, used in `position` order within its `type`.
 *
 * @property int $id
 * @property string $type
 * @property int $position
 * @property string $name
 * @property string $format
 * @property string $url
 * @property string $attribution
 * @property int|null $max_zoom
 * @property string|null $coverage
 * @property string|null $encoding
 * @property string|null $layer
 * @property string|null $height_field
 * @property bool $cache
 * @property bool $prefetch
 * @property bool $enabled
 */
class MapSource extends Model
{
    protected $table = 'ob_map_source';

    protected $fillable = ['type', 'position', 'name', 'format', 'url', 'attribution', 'max_zoom', 'coverage', 'encoding', 'layer', 'height_field', 'cache', 'prefetch', 'enabled'];

    protected $casts = [
        'position' => 'integer',
        'max_zoom' => 'integer',
        'cache' => 'boolean',
        'prefetch' => 'boolean',
        'enabled' => 'boolean',
    ];

    /** @return list<array{0: float, 1: float, 2: float, 3: float}> Boxes [west, south, east, north]; empty = worldwide. */
    public function boxes(): array
    {
        $boxes = [];
        foreach (preg_split('/\R/', (string) $this->coverage) ?: [] as $line) {
            $n = array_map('floatval', array_map('trim', explode(',', $line)));
            if (count($n) === 4 && trim($line) !== '') {
                $boxes[] = [$n[0], $n[1], $n[2], $n[3]];
            }
        }

        return $boxes;
    }
}
