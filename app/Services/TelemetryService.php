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

// This program is free software; you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation; either version 2 of the License, or
// (at your option) any later version.

// This program is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
// You should have received a copy of the GNU General Public License
// along with this program; if not, write to the Free Software
// Foundation, Inc., 59 Temple Place, Suite 330, Boston, MA  02111-1307  USA

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Anonymous telemetry (legacy push_monitor.php / push_monitoring_info()),
 * opt-in through configuration row 80 (`ameliorations`).
 *
 * The payload is strictly anonymous and fully listed in payload(): a stable
 * instance hash derived from the app key, version numbers, the organisation
 * type and a member count rounded to the nearest ten. No names, e-mails,
 * hostnames or IPs, unlike legacy.
 */
class TelemetryService
{
    private const LAST_KEY = 'ob.telemetry.last';

    public function __construct(
        private readonly GeneralSettingService $settings,
        private readonly OrganisationSetupService $setup,
    ) {}

    public function enabled(): bool
    {
        return $this->settings->telemetryEnabled();
    }

    public function endpoint(): string
    {
        return (string) config('brigade.telemetry_url');
    }

    /** @return array{instance: string, app_version: string, php_version: string, laravel_version: string, org_type: int, members_rounded: int} */
    public function payload(): array
    {
        try {
            $members = (int) DB::table('pompier')->where('P_OLD_MEMBER', 0)->where('P_STATUT', '<>', 'EXT')->count();
        } catch (\Throwable) {
            $members = 0;
        }
        try {
            $orgType = $this->setup->orgType();
        } catch (\Throwable) {
            $orgType = 0;
        }

        return [
            // Stable, non-reversible instance identifier.
            'instance' => substr(hash('sha256', (string) config('app.key')), 0, 16),
            'app_version' => (string) config('brigade.version'),
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'org_type' => $orgType,
            'members_rounded' => (int) (round($members / 10) * 10),
        ];
    }

    /**
     * Send the payload if the opt-in is on and an endpoint is configured.
     * Best-effort: never throws. Returns whether the endpoint accepted it.
     */
    public function send(): bool
    {
        if (! $this->enabled() || $this->endpoint() === '') {
            return false;
        }

        try {
            $ok = Http::timeout(5)->post($this->endpoint(), $this->payload())->successful();
        } catch (\Throwable $e) {
            Log::debug('Telemetry: send failed', ['error' => $e->getMessage()]);
            $ok = false;
        }
        Cache::forever(self::LAST_KEY, ['at' => now()->toIso8601String(), 'ok' => $ok]);

        return $ok;
    }

    /** @return array{at: string, ok: bool}|null */
    public function last(): ?array
    {
        $last = Cache::get(self::LAST_KEY);

        return is_array($last) ? $last : null;
    }
}
