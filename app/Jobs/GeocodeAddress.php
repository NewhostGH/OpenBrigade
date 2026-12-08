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

use App\Services\GeocodingService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\Middleware\RateLimited;
use Illuminate\Queue\SerializesModels;

/**
 * Geocode one activity (E), section (S) or member home (P) with Nominatim
 * (#60). Throttled to one request per second (Nominatim usage policy).
 */
class GeocodeAddress implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public string $type, public int $code) {}

    /** Throttled jobs are released and retried; give up after an hour. */
    public function retryUntil(): \DateTimeInterface
    {
        return now()->addHour();
    }

    /** @return list<object> */
    public function middleware(): array
    {
        return [new RateLimited('geocoding')];
    }

    public function handle(GeocodingService $geocoding): void
    {
        $geocoding->locate($this->type, $this->code);
    }
}
