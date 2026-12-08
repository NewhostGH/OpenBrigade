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

use App\Services\MapSourceService;
use Illuminate\Console\Command;

/**
 * Downloads the map tiles of an area ahead of time (before an operation, for a poor network on
 * site), into the map proxy cache. Sources without « Pré-chargement » are skipped (the
 * OpenStreetMap tile servers forbid bulk downloads).
 */
class MapsPrefetch extends Command
{
    protected $signature = 'ob:maps:prefetch {west} {south} {east} {north}
        {--min=10 : First zoom} {--max=17 : Last zoom}
        {--type=* : plan, satellite, terrain or buildings (all when omitted)}';

    protected $description = 'Download the map tiles of an area into the map cache';

    public function handle(MapSourceService $maps): int
    {
        $box = array_map('floatval', [$this->argument('west'), $this->argument('south'), $this->argument('east'), $this->argument('north')]);
        if ($box[0] >= $box[2] || $box[1] >= $box[3]) {
            $this->error('The box must be west south east north, with west < east and south < north.');

            return self::INVALID;
        }
        $min = max(0, (int) $this->option('min'));
        $max = min(22, max($min, (int) $this->option('max')));
        $count = $maps->prefetch($box, $min, $max, (array) $this->option('type'), function ($source, int $n): void {
            if ($n % 500 === 0) {
                $this->line("{$n} tiles…");
            }
        });
        $this->info("{$count} tiles in the map cache.");

        return self::SUCCESS;
    }
}
