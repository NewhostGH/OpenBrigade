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
