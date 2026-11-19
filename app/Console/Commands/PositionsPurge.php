<?php

namespace App\Console\Commands;

use App\Services\LocationShareService;
use Illuminate\Console\Command;

/** Shared positions are kept 24 hours; finished location requests expire (#122). */
class PositionsPurge extends Command
{
    protected $signature = 'ob:positions:purge';

    protected $description = 'Delete shared positions older than 24 hours and expire finished location requests';

    public function handle(LocationShareService $locate): int
    {
        [$positions, $requests] = $locate->purge();
        $this->info("{$positions} position(s) deleted, {$requests} request(s) expired.");

        return self::SUCCESS;
    }
}
