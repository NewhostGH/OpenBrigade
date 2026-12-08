<?php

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
