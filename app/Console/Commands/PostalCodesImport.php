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
