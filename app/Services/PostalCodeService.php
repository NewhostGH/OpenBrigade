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

use App\Support\Audit;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use RuntimeException;
use ZipArchive;

/**
 * Postal codes for the postcode → city autocomplete (#60, replaces eBrigade's
 * zipcode.php / buildzipcode.php, France only). Imported on request, per
 * country, from GeoNames (download.geonames.org/export/zip, CC-BY 4.0).
 */
class PostalCodeService
{
    private const SOURCE = 'https://download.geonames.org/export/zip/%s.zip';

    /** Countries already imported, with their number of codes. @return array<string, int> */
    public function countries(): array
    {
        return DB::table('ob_postal_code')->groupBy('country')->orderBy('country')
            ->pluck(DB::raw('COUNT(*)'), 'country')->map(fn ($n) => (int) $n)->all();
    }

    /** Download and replace one country's codes. Returns the number imported. */
    public function import(string $country): int
    {
        $country = strtoupper(trim($country));
        if (preg_match('/^[A-Z]{2}$/', $country) !== 1) {
            throw new RuntimeException("Invalid country code: {$country}");
        }
        $response = Http::timeout(120)->get(sprintf(self::SOURCE, $country));
        if (! $response->successful()) {
            throw new RuntimeException("No postal code list for {$country} (HTTP {$response->status()}).");
        }
        $zipPath = tempnam(sys_get_temp_dir(), 'pc');
        file_put_contents($zipPath, $response->body());
        try {
            return $this->importZip($country, $zipPath);
        } finally {
            @unlink($zipPath);
        }
    }

    /** Import a GeoNames zip (CC.txt, tab-separated) for $country. */
    public function importZip(string $country, string $zipPath): int
    {
        $zip = new ZipArchive;
        if ($zip->open($zipPath) !== true) {
            throw new RuntimeException('Unreadable postal code archive.');
        }
        $content = $zip->getFromName($country.'.txt');
        $zip->close();
        if ($content === false) {
            throw new RuntimeException("{$country}.txt missing from the archive.");
        }

        return $this->importText($country, $content);
    }

    /**
     * GeoNames columns: country, postal code, place name, admin name1,
     * admin code1, admin name2, … One row per code and place.
     */
    public function importText(string $country, string $content): int
    {
        $rows = [];
        foreach (preg_split('/\r?\n/', $content) ?: [] as $line) {
            $cols = explode("\t", $line);
            if (count($cols) < 4 || trim($cols[1]) === '' || trim($cols[2]) === '') {
                continue;
            }
            $key = $cols[1].'|'.$cols[2];
            $rows[$key] = ['country' => $country, 'code' => mb_substr(trim($cols[1]), 0, 20), 'place' => mb_substr(trim($cols[2]), 0, 180),
                'region' => mb_substr(trim($cols[5] ?? '') !== '' ? trim($cols[5]) : trim($cols[3]), 0, 100) ?: null];
        }
        DB::transaction(function () use ($country, $rows): void {
            DB::table('ob_postal_code')->where('country', $country)->delete();
            foreach (array_chunk(array_values($rows), 500) as $chunk) {
                DB::table('ob_postal_code')->insert($chunk);
            }
        });
        Audit::activity('postal_codes.imported', ['country' => $country, 'count' => count($rows)]);

        return count($rows);
    }

    /**
     * Suggestions for a code or a place prefix.
     *
     * @return list<array{code: string, place: string, region: ?string, country: string}>
     */
    public function suggest(?string $code, ?string $place, int $limit = 15): array
    {
        $code = trim((string) $code);
        $place = trim((string) $place);
        if (mb_strlen($code) < 2 && mb_strlen($place) < 2) {
            return [];
        }

        return DB::table('ob_postal_code')
            ->when(mb_strlen($code) >= 2, fn ($q) => $q->where('code', 'like', str_replace(['%', '_'], '', $code).'%'))
            ->when(mb_strlen($place) >= 2, fn ($q) => $q->where('place', 'like', str_replace(['%', '_'], '', $place).'%'))
            ->orderBy('code')->orderBy('place')->limit($limit)
            ->get(['code', 'place', 'region', 'country'])
            ->map(fn ($r) => ['code' => (string) $r->code, 'place' => (string) $r->place, 'region' => $r->region, 'country' => (string) $r->country])
            ->all();
    }
}
