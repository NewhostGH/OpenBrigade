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
use Illuminate\Support\Carbon;

/**
 * One row of the unified observability log (ob_log_entry).
 *
 * Written by App\Logging\DatabaseLogHandler; read by the Journal d'activité
 * admin screens. Entries are immutable: only `created_at` is tracked.
 *
 * @property int $id
 * @property string $level
 * @property string $channel
 * @property string $message
 * @property array<string,mixed>|null $context
 * @property string|null $exception_class
 * @property string|null $exception_message
 * @property string|null $exception_trace
 * @property int|null $p_id
 * @property string|null $ip
 * @property string|null $method
 * @property string|null $url
 * @property string|null $user_agent
 * @property int|null $duration_ms
 * @property int|null $memory_mb
 * @property Carbon|null $created_at
 */
class ObLogEntry extends Model
{
    public const UPDATED_AT = null;

    protected $table = 'ob_log_entry';

    protected $guarded = [];

    protected $casts = [
        'context' => 'array',
        'created_at' => 'datetime',
        'p_id' => 'integer',
        'duration_ms' => 'integer',
        'memory_mb' => 'integer',
    ];

    /** PSR-3 levels in ascending severity: shared by the service and the UI. */
    public const LEVELS = [
        'debug', 'info', 'notice', 'warning',
        'error', 'critical', 'alert', 'emergency',
    ];

    /** The pompier who triggered the entry, if any. */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(Personnel::class, 'p_id', 'P_ID');
    }
}
