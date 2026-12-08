<?php

// project: OpenBrigade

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
