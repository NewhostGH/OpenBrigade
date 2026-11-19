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

class UserShortcut extends Model
{
    protected $table = 'ob_user_shortcuts';

    protected $fillable = ['user_id', 'item_key', 'sort_order'];

    public static function keysForUser(int $userId): array
    {
        return self::where('user_id', $userId)
            ->orderBy('sort_order')
            ->orderBy('created_at')
            ->pluck('item_key')
            ->all();
    }
}
