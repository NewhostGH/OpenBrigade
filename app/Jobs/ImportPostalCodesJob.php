<?php

// project: OpenBrigade

namespace App\Jobs;

use App\Services\PostalCodeService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;

/** Postal code import chosen in the setup wizard (#60), run in the background. */
class ImportPostalCodesJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $timeout = 600;

    /** @param  list<string>  $countries */
    public function __construct(public array $countries) {}

    public function handle(PostalCodeService $codes): void
    {
        foreach ($this->countries as $country) {
            $codes->import($country);
        }
    }
}
