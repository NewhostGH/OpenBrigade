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

use App\Services\GeocodingService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * php artisan ob:geo:geocode: place existing activities, sections and members on
 * the maps with Nominatim (#60). One request per second (Nominatim usage
 * policy); addresses already geocoded are skipped unless --force.
 */
class GeoGeocode extends Command
{
    protected $signature = 'ob:geo:geocode
        {--type=all : E (activities), S (sections), P (members) or all}
        {--from= : only activities starting on or after this date (Y-m-d), default: today}
        {--force : geocode again addresses already placed}';

    protected $description = 'Geocode the addresses of activities, sections and members with OpenStreetMap Nominatim';

    public function handle(GeocodingService $geocoding): int
    {
        if (! $geocoding->enabled()) {
            $this->error('Geocoding is off: enable it in Administration ▸ Configuration ▸ Localisation.');

            return self::FAILURE;
        }
        $type = strtoupper((string) $this->option('type'));
        $from = (string) ($this->option('from') ?: now()->toDateString());
        $targets = [
            'E' => fn () => DB::table('evenement as e')->join('evenement_horaire as eh', 'eh.E_CODE', '=', 'e.E_CODE')->where('e.E_CANCELED', 0)
                ->where(fn ($q) => $q->where('eh.EH_DATE_FIN', '>=', $from)->orWhere('eh.EH_DATE_DEBUT', '>=', $from))
                ->where(fn ($q) => $q->where('e.E_ADDRESS', '<>', '')->orWhere('e.E_LIEU', '<>', ''))->distinct()->pluck('e.E_CODE'),
            'S' => fn () => DB::table('section')->where(fn ($q) => $q->where('S_ADDRESS', '<>', '')->orWhere('S_CITY', '<>', ''))->pluck('S_ID'),
            'P' => fn () => DB::table('pompier')->where('P_OLD_MEMBER', 0)->where(fn ($q) => $q->where('P_ADDRESS', '<>', '')->orWhere('P_CITY', '<>', ''))->pluck('P_ID'),
        ];
        $placed = 0;
        foreach ($targets as $key => $ids) {
            if ($type !== 'ALL' && $type !== $key) {
                continue;
            }
            $list = $ids();
            $this->info("{$key}: {$list->count()} to check");
            $bar = $this->output->createProgressBar($list->count());
            foreach ($list as $code) {
                if ($geocoding->locate($key, (int) $code, (bool) $this->option('force'))) { // spaced 1 s by the service
                    $placed++;
                }
                $bar->advance();
            }
            $bar->finish();
            $this->newLine();
        }
        $this->info("{$placed} placed.");

        return self::SUCCESS;
    }
}
