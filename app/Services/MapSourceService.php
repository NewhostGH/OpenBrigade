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

namespace App\Services;

use App\Models\MapSource;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Map sources (ob_map_source) and the caching map proxy. A source with `cache` is served to the
 * browser through /maps/proxy/{id}/{scheme}:{host}/{path}: the server fetches each tile, style,
 * font or icon once, keeps it in storage/app/…/maps/{id}, and rewrites the URLs inside style /
 * TileJSON documents so that what they point to goes through the proxy too. Only origins of the
 * source's own URL, or found in its documents, may be fetched.
 */
class MapSourceService
{
    private const DISK = 'local';

    /** @return Collection<int, MapSource> Enabled sources of one type (all types when null), main first. */
    public function sources(?string $type = null, bool $enabledOnly = true): Collection
    {
        // Before the migrations (fresh install, bare test database): the defaults, loaded directly.
        if (! Schema::hasTable('ob_map_source')) {
            return collect((array) config('maps.defaults'))
                ->map(fn (array $row, int $i) => (new MapSource)->forceFill($row + ['id' => $i + 1, 'position' => $i + 1, 'cache' => false, 'prefetch' => false, 'enabled' => true]))
                ->when($type !== null, fn ($c) => $c->where('type', $type))
                ->values();
        }

        return MapSource::query()
            ->when($type !== null, fn ($q) => $q->where('type', $type))
            ->when($enabledOnly, fn ($q) => $q->where('enabled', true))
            ->orderBy('type')->orderBy('position')->orderBy('id')
            ->get();
    }

    /**
     * What the browser needs, per type: [{id, name, format, url, attribution, max_zoom, coverage,
     * encoding, layer, height}], in order.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function clientConfig(): array
    {
        $out = array_fill_keys(array_keys((array) config('maps.types')), []);
        foreach ($this->sources() as $s) {
            $out[$s->type][] = [
                'id' => $s->id,
                'name' => $s->name,
                'format' => $s->format,
                'url' => $this->clientUrl($s),
                'attribution' => self::cleanAttribution($s->attribution),
                'max_zoom' => $s->max_zoom,
                'coverage' => $s->boxes(),
                'encoding' => $s->encoding,
                'layer' => $s->layer,
                'height' => $s->height_field,
            ];
        }

        return $out;
    }

    /** @return list<array<string, mixed>> Raster plan sources, for the Leaflet maps. */
    public function leafletConfig(): array
    {
        return array_values(array_filter($this->clientConfig()['plan'] ?? [], fn ($s) => $s['format'] === 'raster'));
    }

    public function clientUrl(MapSource $s): string
    {
        return $s->cache ? $this->proxify($s, $s->url) : $s->url;
    }

    /** An absolute http(s) URL, rewritten through the proxy; placeholders ({z}, {fontstack}…) stay as they are. */
    public function proxify(MapSource $s, string $url): string
    {
        $origin = self::origin($url);
        if ($origin === null) {
            return $url;
        }

        return url('/maps/proxy/'.$s->id).'/'.str_replace('://', ':', $origin).substr($url, strlen($origin));
    }

    /** "https://host[:port]" of a URL, or null when it is not absolute http(s). */
    public static function origin(string $url): ?string
    {
        return preg_match('#^(https?://[^/?\#]+)#i', $url, $m) === 1 ? strtolower($m[1]) : null;
    }

    /** The upstream URL of the part after /maps/proxy/{id}/ ("https:host/path?query"), or null. */
    public function upstream(string $rest): ?string
    {
        if (preg_match('#^(https?):([a-z0-9.\-]+(?::\d+)?)(/.*)?$#i', $rest, $m) !== 1) {
            return null;
        }

        return strtolower($m[1]).'://'.strtolower($m[2]).($m[3] ?? '/');
    }

    /** Origins this source may fetch: its own URL's and those found in its documents. */
    public function allowed(MapSource $s, string $upstream): bool
    {
        $origin = self::origin($upstream);

        return $origin !== null && ($origin === self::origin($s->url) || in_array($origin, $this->knownOrigins($s), true));
    }

    /** @return list<string> */
    private function knownOrigins(MapSource $s): array
    {
        $raw = Storage::disk(self::DISK)->get($this->dir($s).'/origins.json');

        return $raw === null ? [] : (array) json_decode($raw, true);
    }

    /** @param  list<string>  $origins */
    private function remember(MapSource $s, array $origins): void
    {
        $known = $this->knownOrigins($s);
        $all = array_values(array_unique([...$known, ...$origins]));
        if (count($all) !== count($known)) {
            Storage::disk(self::DISK)->put($this->dir($s).'/origins.json', (string) json_encode($all));
        }
    }

    /**
     * One upstream resource, from the cache when fresh. JSON documents come back with their URLs
     * rewritten through the proxy.
     *
     * @return array{status: int, type: string, body: string}
     */
    public function get(MapSource $s, string $upstream): array
    {
        $disk = Storage::disk(self::DISK);
        $file = $this->dir($s).'/'.substr($key = sha1($upstream), 0, 2).'/'.$key;
        $meta = $disk->exists($file.'.json') ? (array) json_decode((string) $disk->get($file.'.json'), true) : null;
        $fresh = $meta !== null && (int) ($meta['at'] ?? 0) > time() - ((int) ($meta['status'] ?? 0) === 200 ? (int) config('maps.cache_days', 30) * 86400 : 86400);

        if (! $fresh) {
            try {
                $response = Http::timeout((int) config('maps.timeout', 15))
                    ->withHeaders(['User-Agent' => 'OpenBrigade/'.config('brigade.version', '6').' map cache'])
                    ->get($upstream);
                $status = $response->status() === 200 ? 200 : ($response->status() === 404 || $response->status() === 204 ? 404 : $response->status());
                $meta = ['status' => $status, 'type' => (string) $response->header('Content-Type'), 'at' => time()];
                if ($status === 200 || $status === 404) {
                    $disk->put($file, $status === 200 ? $response->body() : '');
                    $disk->put($file.'.json', (string) json_encode($meta));
                } else {
                    // Upstream trouble: serve the stale copy when there is one.
                    $stale = $disk->exists($file) && $disk->exists($file.'.json') ? (array) json_decode((string) $disk->get($file.'.json'), true) : null;
                    if ($stale !== null && (int) ($stale['status'] ?? 0) === 200) {
                        $meta = $stale;
                    } else {
                        return ['status' => $status >= 400 ? $status : 502, 'type' => 'text/plain', 'body' => ''];
                    }
                }
            } catch (Throwable) {
                if ($meta === null || (int) ($meta['status'] ?? 0) !== 200) {
                    return ['status' => 504, 'type' => 'text/plain', 'body' => ''];
                }
            }
        }

        $body = (int) $meta['status'] === 200 ? (string) $disk->get($file) : '';
        $type = (string) ($meta['type'] ?? 'application/octet-stream');
        if ($body !== '' && (str_contains($type, 'json') || ($upstream === $s->url && in_array($s->format, ['style', 'vector'], true)))) {
            $body = $this->rewriteJson($s, $body);
        }

        return ['status' => (int) $meta['status'], 'type' => $type, 'body' => $body];
    }

    /** Rewrites the URLs of a style or TileJSON document through the proxy and remembers their origins. */
    public function rewriteJson(MapSource $s, string $body): string
    {
        $doc = json_decode($body, true);
        if (! is_array($doc)) {
            return $body;
        }
        $origins = [];
        $map = function (string $url) use ($s, &$origins): string {
            $origin = self::origin($url);
            if ($origin !== null) {
                $origins[] = $origin;
            }

            return $this->proxify($s, $url);
        };
        if (is_string($doc['sprite'] ?? null)) {
            $doc['sprite'] = $map($doc['sprite']);
        } elseif (is_array($doc['sprite'] ?? null)) {
            foreach ($doc['sprite'] as $i => $sprite) {
                if (is_array($sprite) && is_string($sprite['url'] ?? null)) {
                    $doc['sprite'][$i]['url'] = $map($sprite['url']);
                }
            }
        }
        if (is_string($doc['glyphs'] ?? null)) {
            $doc['glyphs'] = $map($doc['glyphs']);
        }
        if (is_array($doc['tiles'] ?? null)) {
            $doc['tiles'] = array_map(fn ($t) => is_string($t) ? $map($t) : $t, $doc['tiles']);
        }
        foreach ((array) ($doc['sources'] ?? []) as $id => $source) {
            if (! is_array($source)) {
                continue;
            }
            if (is_string($source['url'] ?? null)) {
                $doc['sources'][$id]['url'] = $map($source['url']);
            }
            if (is_array($source['tiles'] ?? null)) {
                $doc['sources'][$id]['tiles'] = array_map(fn ($t) => is_string($t) ? $map($t) : $t, $source['tiles']);
            }
        }
        $this->remember($s, $origins);

        return (string) json_encode($doc, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    }

    /**
     * Downloads every tile of the box [west, south, east, north] between two zooms, for the
     * sources that may be prefetched. Returns the number of tiles fetched (cached ones included).
     *
     * @param  list<string>  $types
     */
    public function prefetch(array $box, int $minZoom, int $maxZoom, array $types = [], ?callable $progress = null): int
    {
        $limit = (int) config('maps.prefetch_limit', 50000);
        $count = 0;
        foreach ($this->sources() as $s) {
            if (! $s->cache || ! $s->prefetch || ($types !== [] && ! in_array($s->type, $types, true)) || ! $this->covers($s, $box)) {
                continue;
            }
            foreach ($this->templates($s) as [$template, $sourceMax]) {
                $top = min($maxZoom, $s->max_zoom ?? 22, $sourceMax);
                for ($z = $minZoom; $z <= $top; $z++) {
                    [$x0, $y0] = self::tile($box[0], $box[3], $z);
                    [$x1, $y1] = self::tile($box[2], $box[1], $z);
                    for ($x = $x0; $x <= $x1; $x++) {
                        for ($y = $y0; $y <= $y1; $y++) {
                            if ($count >= $limit) {
                                return $count;
                            }
                            $this->get($s, str_replace(['{z}', '{x}', '{y}'], [(string) $z, (string) $x, (string) $y], $template));
                            $count++;
                            if ($progress !== null) {
                                $progress($s, $count);
                            }
                        }
                    }
                }
            }
        }

        return $count;
    }

    /** @param  array{0: float, 1: float, 2: float, 3: float}  $box */
    private function covers(MapSource $s, array $box): bool
    {
        $boxes = $s->boxes();

        return $boxes === [] || array_filter($boxes, fn ($b) => $b[0] <= $box[2] && $b[2] >= $box[0] && $b[1] <= $box[3] && $b[3] >= $box[1]) !== [];
    }

    /** @return list<array{0: string, 1: int}> Upstream tile templates of a source, with their max zoom. */
    private function templates(MapSource $s): array
    {
        if (str_contains($s->url, '{z}')) {
            return [[$s->url, 22]];
        }
        $doc = json_decode($this->raw($s, $s->url), true);
        if (! is_array($doc)) {
            return [];
        }
        $out = [];
        $add = function (array $tileJson) use (&$out): void {
            foreach ((array) ($tileJson['tiles'] ?? []) as $t) {
                if (is_string($t)) {
                    $out[] = [$t, (int) ($tileJson['maxzoom'] ?? 22)];
                }
            }
        };
        $add($doc);
        foreach ((array) ($doc['sources'] ?? []) as $source) {
            if (! is_array($source) || ! in_array($source['type'] ?? '', ['vector', 'raster', 'raster-dem'], true)) {
                continue;
            }
            if (is_string($source['url'] ?? null)) {
                $tileJson = json_decode($this->raw($s, $source['url']), true);
                if (is_array($tileJson)) {
                    $add($tileJson);
                }
            }
            $add($source);
        }

        return $out;
    }

    /** A document as upstream wrote it (URLs not rewritten), through the cache. */
    private function raw(MapSource $s, string $upstream): string
    {
        $this->get($s, $upstream);
        $file = $this->dir($s).'/'.substr($key = sha1($upstream), 0, 2).'/'.$key;

        return (string) Storage::disk(self::DISK)->get($file);
    }

    /** @return array{0: int, 1: int} Web Mercator tile of a point at a zoom. */
    public static function tile(float $lng, float $lat, int $z): array
    {
        $n = 2 ** $z;
        $lat = max(-85.0511, min(85.0511, $lat));
        $x = (int) floor(($lng + 180) / 360 * $n);
        $y = (int) floor((1 - log(tan(deg2rad($lat)) + 1 / cos(deg2rad($lat))) / M_PI) / 2 * $n);

        return [max(0, min($n - 1, $x)), max(0, min($n - 1, $y))];
    }

    /** @return array{files: int, bytes: int} */
    public function cacheSize(): array
    {
        return Cache::remember('maps.cache_size', 600, function () {
            $disk = Storage::disk(self::DISK);
            $files = 0;
            $bytes = 0;
            foreach ($disk->allFiles('maps') as $f) {
                if (! str_ends_with($f, '.json')) {
                    $files++;
                    $bytes += $disk->size($f);
                }
            }

            return ['files' => $files, 'bytes' => $bytes];
        });
    }

    public function clearCache(?MapSource $s = null): void
    {
        Storage::disk(self::DISK)->deleteDirectory($s === null ? 'maps' : $this->dir($s));
        Cache::forget('maps.cache_size');
    }

    /**
     * The OpenStreetMap object at a point (Nominatim reverse, called by the server, kept a day).
     *
     * @return array<string, mixed>|null
     */
    public function lookup(float $lat, float $lng): ?array
    {
        $url = (string) config('maps.lookup_url');
        if ($url === '') {
            return null;
        }

        return Cache::remember('maps.lookup.'.round($lat, 5).','.round($lng, 5), 86400, function () use ($url, $lat, $lng) {
            try {
                $r = Http::timeout(10)
                    ->withHeaders(['User-Agent' => 'OpenBrigade/'.config('brigade.version', '6').' ('.config('app.url').')'])
                    ->get($url, ['format' => 'jsonv2', 'lat' => $lat, 'lon' => $lng, 'zoom' => 18, 'extratags' => 1, 'accept-language' => 'fr']);
                $data = $r->ok() ? $r->json() : null;
            } catch (Throwable) {
                $data = null;
            }
            if (! is_array($data) || isset($data['error'])) {
                return null;
            }

            return [
                'name' => (string) ($data['display_name'] ?? ''),
                'osm_type' => (string) ($data['osm_type'] ?? ''),
                'osm_id' => (string) ($data['osm_id'] ?? ''),
                'category' => (string) ($data['category'] ?? ''),
                'type' => (string) ($data['type'] ?? ''),
                'tags' => array_map('strval', array_filter((array) ($data['extratags'] ?? []), 'is_scalar')),
            ];
        });
    }

    /** @return list<string> Origins the browser loads directly (sources without the proxy). */
    public function directOrigins(): array
    {
        $origins = [];
        foreach ($this->sources() as $s) {
            if (! $s->cache && ($o = self::origin($s->url)) !== null) {
                $origins[] = $o;
                $origins = [...$origins, ...$this->knownOrigins($s)];
            }
        }

        return array_values(array_unique($origins));
    }

    /** Credits as plain text with https links only. */
    public static function cleanAttribution(string $html): string
    {
        $text = strip_tags($html, '<a>');

        return (string) preg_replace_callback('/<a\b[^>]*>/i', function (array $m): string {
            return preg_match('/href\s*=\s*["\'](https?:\/\/[^"\']+)["\']/i', $m[0], $h) === 1
                ? '<a href="'.e($h[1], false).'" target="_blank" rel="noopener">'
                : '<a>';
        }, $text);
    }

    private function dir(MapSource $s): string
    {
        return 'maps/'.$s->id;
    }
}
