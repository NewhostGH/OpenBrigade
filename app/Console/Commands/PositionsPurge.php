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
