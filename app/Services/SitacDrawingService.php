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

use App\Models\SitacFeature;
use App\Models\SitacSnapshot;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/**
 * SITAC drawing: points (symbols), lines, areas and texts of an activity
 * (ob_sitac_feature, GeoJSON geometry in [lng, lat]), and frozen situations
 * (ob_sitac_snapshot) taken by hand or at each main courante entry. The legacy
 * flags and traces (geolocalisation F, 1-4) are not carried over.
 */
class SitacDrawingService
{
    /**
     * Colour families of the graphic chart: green people, red fire, blue water, orange special
     * risks, magenta command, black routes and default.
     */
    public const COLORS = ['green', 'red', 'blue', 'orange', 'magenta', 'black'];

    private const MAX_VERTICES = 2000;

    /** @return list<array<string, mixed>> The activity's features, oldest first. */
    public function features(int $code): array
    {
        if (! Schema::hasTable('ob_sitac_feature')) {
            return [];
        }

        return SitacFeature::query()->where('e_code', $code)->orderBy('id')->get()
            ->map(fn (SitacFeature $f) => $this->present($f))->all();
    }

    /** @return array<string, mixed> */
    public function present(SitacFeature $f): array
    {
        return [
            'id' => $f->id,
            'kind' => $f->kind,
            'geometry' => $f->geometry,
            'symbol' => $f->symbol,
            'label' => $f->label,
            'style' => $f->style ?? [],
            'updated_at' => $f->updated_at?->toIso8601String(),
        ];
    }

    /** @param  array<string, mixed>  $data */
    public function create(int $code, array $data, User $by): SitacFeature
    {
        $clean = $this->validated($data, true);
        $f = SitacFeature::query()->create($clean + ['e_code' => $code, 'created_by' => (int) $by->P_ID, 'updated_by' => (int) $by->P_ID]);
        Audit::activity('sitac.feature_add', ['event' => $code, 'feature' => $f->id, 'kind' => $f->kind]);

        return $f;
    }

    /** @param  array<string, mixed>  $data */
    public function update(int $code, int $id, array $data, User $by): SitacFeature
    {
        $f = $this->find($code, $id);
        $clean = $this->validated($data + ['kind' => $f->kind], false);
        unset($clean['kind']);
        $f->fill($clean + ['updated_by' => (int) $by->P_ID])->save();

        return $f;
    }

    public function delete(int $code, int $id, User $by): void
    {
        $f = $this->find($code, $id);
        $f->forceFill(['updated_by' => (int) $by->P_ID])->save();
        $f->delete();
        Audit::activity('sitac.feature_delete', ['event' => $code, 'feature' => $id]);
    }

    /** Brings back a deleted feature (undo). */
    public function restore(int $code, int $id, User $by): SitacFeature
    {
        $f = SitacFeature::onlyTrashed()->where('e_code', $code)->findOrFail($id);
        $f->restore();
        $f->forceFill(['updated_by' => (int) $by->P_ID])->save();

        return $f;
    }

    private function find(int $code, int $id): SitacFeature
    {
        return SitacFeature::query()->where('e_code', $code)->findOrFail($id);
    }

    /**
     * Checks and normalises a feature: geometry matching its kind, finite coordinates, at most
     * MAX_VERTICES vertices, an area ring closed; label trimmed; style limited to known keys.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public function validated(array $data, bool $creating): array
    {
        $kind = (string) ($data['kind'] ?? '');
        if (! in_array($kind, SitacFeature::KINDS, true)) {
            throw ValidationException::withMessages(['kind' => __('sitac.invalid_kind')]);
        }
        $out = ['kind' => $kind];
        if ($creating || array_key_exists('geometry', $data)) {
            $out['geometry'] = $this->geometry($kind, $data['geometry'] ?? null);
        }
        if (array_key_exists('label', $data)) {
            $label = trim((string) $data['label']);
            $out['label'] = $label === '' ? null : mb_substr($label, 0, 120);
        }
        if (array_key_exists('symbol', $data)) {
            $symbol = (string) $data['symbol'];
            if ($symbol !== '' && preg_match('/^[a-z0-9_.-]{1,40}$/', $symbol) !== 1) {
                throw ValidationException::withMessages(['symbol' => __('sitac.invalid_symbol')]);
            }
            $out['symbol'] = $symbol === '' ? null : $symbol;
        }
        if (array_key_exists('style', $data)) {
            $s = (array) $data['style'];
            $style = [];
            if (isset($s['color'])) {
                if (! in_array($s['color'], self::COLORS, true)) {
                    throw ValidationException::withMessages(['style' => __('sitac.invalid_style')]);
                }
                $style['color'] = $s['color'];
            }
            if (isset($s['width'])) {
                $style['width'] = max(1, min(12, (int) $s['width']));
            }
            if (isset($s['rotation'])) {
                $style['rotation'] = ((int) $s['rotation'] % 360 + 360) % 360;
            }
            if (isset($s['size'])) {
                $style['size'] = round(max(0.5, min(3.0, (float) $s['size'])), 2);
            }
            if (! empty($s['planned'])) {
                $style['planned'] = true;
            }
            if (isset($s['level'])) {
                $style['level'] = max(1, min(4, (int) $s['level']));
            }
            // Short codes of the chart (EMUL, PRV…), position (R+1) and planned time (1500).
            foreach (['code' => 8, 'position' => 8, 'time' => 5] as $key => $max) {
                if (isset($s[$key]) && trim((string) $s[$key]) !== '') {
                    $v = mb_strtoupper(trim((string) $s[$key]));
                    if (preg_match('/^[A-Z0-9+\-\/ ]{1,'.$max.'}$/u', $v) !== 1) {
                        throw ValidationException::withMessages(['style' => __('sitac.invalid_style')]);
                    }
                    $style[$key] = $v;
                }
            }
            $out['style'] = $style;
        }

        return $out;
    }

    /** @return array{type: string, coordinates: mixed} */
    private function geometry(string $kind, mixed $geometry): array
    {
        $fail = fn () => throw ValidationException::withMessages(['geometry' => __('sitac.invalid_geometry')]);
        if (! is_array($geometry) || ! isset($geometry['type'], $geometry['coordinates']) || ! is_array($geometry['coordinates'])) {
            $fail();
        }
        $point = function (mixed $p) use ($fail): array {
            if (! is_array($p) || count($p) < 2 || ! is_numeric($p[0]) || ! is_numeric($p[1])) {
                $fail();
            }
            $lng = (float) $p[0];
            $lat = (float) $p[1];
            if (! is_finite($lng) || ! is_finite($lat) || $lng < -180 || $lng > 180 || $lat < -90 || $lat > 90) {
                $fail();
            }

            return [round($lng, 7), round($lat, 7)];
        };
        $c = $geometry['coordinates'];

        return match ($kind) {
            'point', 'text' => $geometry['type'] === 'Point' ? ['type' => 'Point', 'coordinates' => $point($c)] : $fail(),
            'line' => $geometry['type'] === 'LineString' && count($c) >= 2 && count($c) <= self::MAX_VERTICES
                ? ['type' => 'LineString', 'coordinates' => array_map($point, array_values($c))]
                : $fail(),
            'area' => (function () use ($geometry, $c, $point, $fail): array {
                $ring = $geometry['type'] === 'Polygon' && isset($c[0]) && is_array($c[0]) ? array_map($point, array_values($c[0])) : $fail();
                if ($ring !== [] && $ring[0] !== $ring[count($ring) - 1]) {
                    $ring[] = $ring[0];
                }
                if (count($ring) < 4 || count($ring) > self::MAX_VERTICES) {
                    $fail();
                }

                return ['type' => 'Polygon', 'coordinates' => [$ring]];
            })(),
            default => $fail(),
        };
    }

    /**
     * Freezes the situation: the drawing and the live positions (teams, interventions, centres).
     *
     * @param  array<string, mixed>  $board  SitacService::board() of the activity
     */
    public function snapshot(int $code, array $board, string $reason, ?User $by, ?string $label = null): SitacSnapshot
    {
        $features = array_map(fn (array $f) => ['type' => 'Feature', 'geometry' => $f['geometry'],
            'properties' => ['id' => $f['id'], 'kind' => $f['kind'], 'symbol' => $f['symbol'], 'label' => $f['label'], 'style' => $f['style']]], $board['features'] ?? []);
        foreach (['teams' => 'team', 'interventions' => 'intervention', 'cavs' => 'cav'] as $key => $live) {
            foreach ($board[$key] ?? [] as $item) {
                if (! empty($item['at'])) {
                    $features[] = ['type' => 'Feature', 'geometry' => ['type' => 'Point', 'coordinates' => [$item['at'][1], $item['at'][0]]],
                        'properties' => ['live' => $live, 'id' => $item['id'], 'label' => $item['name'] ?? $item['title'] ?? '',
                            'status' => $item['status_label'] ?? null, 'closed' => $item['closed'] ?? null]];
                }
            }
        }

        return SitacSnapshot::query()->create([
            'e_code' => $code,
            'taken_at' => now(),
            'taken_by' => $by?->P_ID,
            'reason' => $reason,
            'label' => $label !== null && trim($label) !== '' ? mb_substr(trim($label), 0, 120) : null,
            'geojson' => (string) json_encode(['type' => 'FeatureCollection', 'features' => $features], JSON_UNESCAPED_UNICODE),
        ]);
    }

    /** @return list<array{id: int, taken_at: string, reason: string, label: ?string}> Newest first. */
    public function snapshots(int $code): array
    {
        return SitacSnapshot::query()->where('e_code', $code)->orderByDesc('taken_at')->orderByDesc('id')->limit(200)
            ->get(['id', 'taken_at', 'reason', 'label'])
            ->map(fn (SitacSnapshot $s) => ['id' => $s->id, 'taken_at' => $s->taken_at->toIso8601String(), 'reason' => $s->reason, 'label' => $s->label])
            ->all();
    }

    /** True when the activity has a SITAC drawing (only those get a snapshot per main courante entry). */
    public function hasDrawing(int $code): bool
    {
        return Schema::hasTable('ob_sitac_feature') && SitacFeature::query()->where('e_code', $code)->exists();
    }
}
