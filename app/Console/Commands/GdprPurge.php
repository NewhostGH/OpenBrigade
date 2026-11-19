<?php

namespace App\Console\Commands;

use App\Services\PersonalDataService;
use Illuminate\Console\Command;

/** Monthly GDPR retention purge (#7): see PersonalDataService::purge(). */
class GdprPurge extends Command
{
    protected $signature = 'ob:gdpr:purge';

    protected $description = 'Anonymise former members and victims past the retention periods (Configuration ▸ Technique)';

    public function handle(PersonalDataService $data): int
    {
        $r = $data->purge();
        $this->info("Anonymised: {$r['members']} former member(s), {$r['victims']} victim(s).");

        return self::SUCCESS;
    }
}
