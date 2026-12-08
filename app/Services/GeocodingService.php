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

use App\Jobs\GeocodeAddress;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Geocoding with OpenStreetMap Nominatim (#60, replaces eBrigade's Google
 * geocoding in fonctions.php gelocalize()). Positions go to the legacy
 * geolocalisation table: TYPE E (activity), S (section), P (member home),
 * keyed by CODE. Off unless Administration ▸ Configuration ▸ Localisation
 * enables it; only the address text is sent. Nominatim allows one request
 * per second: calls go through the queue (GeocodeAddress) and are spaced.
 */
class GeocodingService
{
    public const TYPES = ['E', 'S', 'P'];

    private const URL = 'https://nominatim.openstreetmap.org/search';

    /** Time of the last request in this process (one request per second). */
    private static float $lastRequest = 0.0;

    public function __construct(private readonly GeneralSettingService $settings) {}

    public function enabled(): bool
    {
        return $this->settings->bool('geocoding_enabled');
    }

    /** Queue the geocoding of one object, when enabled. */
    public function queue(string $type, int $code): void
    {
        if ($this->enabled() && in_array($type, self::TYPES, true)) {
            GeocodeAddress::dispatch($type, $code);
        }
    }

    /** The address text of an object, or null when it has none. */
    public function address(string $type, int $code): ?string
    {
        $parts = match ($type) {
            'E' => (function () use ($code) {
                $e = DB::table('evenement as e')->leftJoin('section as s', 's.S_ID', '=', 'e.S_ID')->where('e.E_CODE', $code)->first(['e.E_ADDRESS', 'e.E_LIEU', 's.S_CITY']);

                return $e === null ? [] : (trim((string) $e->E_ADDRESS) !== '' ? [$e->E_ADDRESS] : [$e->E_LIEU, $e->S_CITY]);
            })(),
            'S' => (array) DB::table('section')->where('S_ID', $code)->first(['S_ADDRESS', 'S_ZIP_CODE', 'S_CITY']),
            'P' => (array) DB::table('pompier')->where('P_ID', $code)->first(['P_ADDRESS', 'P_ZIP_CODE', 'P_CITY']),
            default => [],
        };
        $text = trim(preg_replace('/\s+/', ' ', implode(' ', array_filter(array_map(fn ($p) => trim((string) $p), $parts)))) ?? '');

        return $text === '' ? null : $text;
    }

    /**
     * Geocode and store one object. Returns true when a position was stored;
     * an unchanged address is not looked up again.
     */
    public function locate(string $type, int $code, bool $force = false): bool
    {
        $address = $this->address($type, $code);
        $current = DB::table('geolocalisation')->where(['TYPE' => $type, 'CODE' => $code, 'CODE2' => 0])->first();
        if ($address === null) {
            DB::table('geolocalisation')->where(['TYPE' => $type, 'CODE' => $code, 'CODE2' => 0])->delete();

            return false;
        }
        if (! $force && $current !== null && (string) $current->COMMENT === mb_substr($address, 0, 255)) {
            return false;
        }
        $point = $this->search($address);
        if ($point === null) {
            return false;
        }
        DB::table('geolocalisation')->updateOrInsert(['TYPE' => $type, 'CODE' => $code, 'CODE2' => 0], [
            'LAT' => $point[0], 'LNG' => $point[1], 'COMMENT' => mb_substr($address, 0, 255),
        ]);

        return true;
    }

    /** @return array{0: float, 1: float}|null */
    public function search(string $address): ?array
    {
        try {
            $query = ['q' => $address, 'format' => 'jsonv2', 'limit' => 1];
            $countries = preg_replace('/[^a-z,]/', '', strtolower($this->settings->string('geocoding_countries'))) ?? '';
            if ($countries !== '') {
                $query['countrycodes'] = $countries;
            }
            $email = $this->settings->string('geocoding_email');
            if ($email !== '') {
                $query['email'] = $email;
            }
            $wait = 1.05 - (microtime(true) - self::$lastRequest);
            if ($wait > 0) {
                usleep((int) ($wait * 1_000_000));
            }
            self::$lastRequest = microtime(true);
            $response = Http::timeout(10)->withHeaders(['User-Agent' => 'OpenBrigade/'.config('brigade.version', '6').' ('.config('app.url').')'])->get(self::URL, $query);
            $hit = $response->successful() ? ($response->json()[0] ?? null) : null;

            return $hit === null ? null : [round((float) $hit['lat'], 6), round((float) $hit['lon'], 6)];
        } catch (Throwable $e) {
            Log::warning('Geocoding failed', ['error' => $e->getMessage()]);

            return null;
        }
    }

    /** Position of an object, if known. @return array{0: float, 1: float}|null */
    public function position(string $type, int $code): ?array
    {
        try {
            $g = DB::table('geolocalisation')->where(['TYPE' => $type, 'CODE' => $code, 'CODE2' => 0])->first(['LAT', 'LNG']);
        } catch (Throwable) {
            return null; // pages must still render without the table (tests, partial installs)
        }

        return $g !== null && (float) $g->LAT !== 0.0 ? [(float) $g->LAT, (float) $g->LNG] : null;
    }
}
