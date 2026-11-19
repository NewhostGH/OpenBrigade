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

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Cache;

/**
 * Tiny job dispatched by the scheduler every five minutes. When a worker picks
 * it up it stamps a cache key; the queue health probe reads that stamp to prove
 * the scheduler → queue → worker chain works end to end. A stale stamp means a
 * stalled or dead worker (see HealthCheckService::checkQueue()).
 */
class QueueHeartbeatJob implements ShouldQueue
{
    use Queueable;

    public const CACHE_KEY = 'ob:queue:heartbeat';

    /** A heartbeat is not worth retrying: the next one is 5 minutes away. */
    public int $tries = 1;

    public function handle(): void
    {
        Cache::put(self::CACHE_KEY, now()->getTimestamp(), now()->addDay());
    }
}
