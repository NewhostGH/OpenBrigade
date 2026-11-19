<?php

// project: OpenBrigade

namespace App\Console\Commands;

use App\Services\PostalCodeService;
use Illuminate\Console\Command;
use Throwable;

/**
 * php artisan ob:postal-codes:import FR BE: download GeoNames postal codes for
 * the postcode → city autocomplete (#60). Re-running replaces a country.
 */
class PostalCodesImport extends Command
{
    protected $signature = 'ob:postal-codes:import {countries* : two-letter country codes, e.g. FR BE CH}';

    protected $description = 'Import postal codes (GeoNames, CC-BY 4.0) for the postcode → city autocomplete';

    public function handle(PostalCodeService $codes): int
    {
        $status = self::SUCCESS;
        foreach ((array) $this->argument('countries') as $country) {
            try {
                $this->info(strtoupper($country).': '.$codes->import($country).' codes imported.');
            } catch (Throwable $e) {
                $this->error(strtoupper($country).': '.$e->getMessage());
                $status = self::FAILURE;
            }
        }

        return $status;
    }
}
