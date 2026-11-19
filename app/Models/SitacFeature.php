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
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * One drawn element of an activity's SITAC: a point (symbol), a line, an area or a text.
 *
 * @property int $id
 * @property int $e_code
 * @property string $kind
 * @property array<string, mixed> $geometry
 * @property string|null $symbol
 * @property string|null $label
 * @property array<string, mixed>|null $style
 * @property int|null $created_by
 * @property int|null $updated_by
 * @property Carbon|null $updated_at
 */
class SitacFeature extends Model
{
    use SoftDeletes;

    public const KINDS = ['point', 'line', 'area', 'text'];

    protected $table = 'ob_sitac_feature';

    protected $fillable = ['e_code', 'kind', 'geometry', 'symbol', 'label', 'style', 'created_by', 'updated_by'];

    protected $casts = ['e_code' => 'integer', 'geometry' => 'array', 'style' => 'array'];
}
