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
 * The SITAC of an activity frozen at one moment (by hand, or at a main courante entry): a GeoJSON
 * FeatureCollection of the drawing and the live positions.
 *
 * @property int $id
 * @property int $e_code
 * @property Carbon $taken_at
 * @property int|null $taken_by
 * @property string $reason
 * @property string|null $label
 * @property string $geojson
 */
class SitacSnapshot extends Model
{
    public $timestamps = false;

    protected $table = 'ob_sitac_snapshot';

    protected $fillable = ['e_code', 'taken_at', 'taken_by', 'reason', 'label', 'geojson'];

    protected $casts = ['e_code' => 'integer', 'taken_at' => 'datetime'];
}
