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
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * One photo album, section-scoped.
 *
 * @property int $id
 * @property int $S_ID
 * @property string $name
 * @property string|null $description
 * @property int|null $cover_photo_id
 * @property int|null $created_by
 */
class ObPhotoAlbum extends Model
{
    protected $table = 'ob_photo_album';

    protected $fillable = ['S_ID', 'name', 'description', 'cover_photo_id', 'created_by'];

    protected $casts = [
        'S_ID' => 'integer',
        'cover_photo_id' => 'integer',
        'created_by' => 'integer',
    ];

    /** @return HasMany<ObPhoto, $this> */
    public function photos(): HasMany
    {
        return $this->hasMany(ObPhoto::class, 'album_id')->orderBy('sort_order')->orderBy('id');
    }

    public function coverPhoto(): BelongsTo
    {
        return $this->belongsTo(ObPhoto::class, 'cover_photo_id');
    }
}
