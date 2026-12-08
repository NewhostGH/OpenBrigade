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

use App\Services\TelemetryService;
use Illuminate\Console\Command;

/**
 * Anonymous weekly telemetry ping: the "Aider à améliorer" opt-in
 * (configuration row 80, `ameliorations`). Payload: TelemetryService.
 */
class TelemetryPing extends Command
{
    protected $signature = 'ob:telemetry:ping';

    protected $description = 'Send the anonymous weekly telemetry ping (opt-in, setting 80)';

    public function handle(TelemetryService $telemetry): int
    {
        if (! $telemetry->enabled()) {
            $this->info('Telemetry is disabled (setting 80): nothing sent.');

            return self::SUCCESS;
        }
        if ($telemetry->endpoint() === '') {
            $this->info('No telemetry endpoint configured: nothing sent.');

            return self::SUCCESS;
        }

        // Best-effort by design: an unreachable endpoint is never an error.
        $this->info($telemetry->send() ? 'Telemetry ping sent.' : 'Telemetry endpoint did not accept the ping.');

        return self::SUCCESS;
    }
}
