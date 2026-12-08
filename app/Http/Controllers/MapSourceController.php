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

namespace App\Http\Controllers;

use App\Models\MapSource;
use App\Services\MapSourceService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\Rule;

/** Administration ▸ Configuration ▸ Localisation: the map sources (main + fallbacks per type). */
class MapSourceController extends Controller
{
    private const TAB = 6;

    public function __construct(private readonly MapSourceService $maps) {}

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);
        $data['position'] = (int) MapSource::query()->where('type', $data['type'])->max('position') + 1;
        MapSource::query()->create($data);

        return $this->back(__('admin.maps.saved'));
    }

    public function update(Request $request, MapSource $source): RedirectResponse
    {
        $data = $this->validated($request, $source->type);
        if ($data['url'] !== $source->url) {
            $this->maps->clearCache($source);
        }
        $source->update($data);

        return $this->back(__('admin.maps.saved'));
    }

    public function destroy(MapSource $source): RedirectResponse
    {
        $this->maps->clearCache($source);
        $source->delete();

        return $this->back(__('admin.maps.deleted'));
    }

    /** Moves a source up or down within its type. */
    public function move(Request $request, MapSource $source): RedirectResponse
    {
        $up = $request->validate(['dir' => ['required', 'in:up,down']])['dir'] === 'up';
        $list = MapSource::query()->where('type', $source->type)->orderBy('position')->orderBy('id')->get()->values();
        $i = $list->search(fn (MapSource $s) => $s->id === $source->id);
        $j = $up ? $i - 1 : $i + 1;
        if ($i !== false && $j >= 0 && $j < $list->count()) {
            $items = $list->all();
            [$items[$i], $items[$j]] = [$items[$j], $items[$i]];
            foreach ($items as $pos => $s) {
                $s->update(['position' => $pos + 1]);
            }
        }

        return $this->back(null);
    }

    public function clearCache(): RedirectResponse
    {
        $this->maps->clearCache();

        return $this->back(__('admin.maps.cache_cleared'));
    }

    /** @return array<string, mixed> */
    private function validated(Request $request, ?string $type = null): array
    {
        $types = (array) config('maps.types');
        // A new source names its type; an existing one keeps it.
        $type ??= (string) $request->validate(['type' => ['required', Rule::in(array_keys($types))]])['type'];
        $v = $request->validate([
            'name' => ['required', 'string', 'max:80'],
            'format' => ['required', Rule::in($types[$type] ?? [])],
            'url' => ['required', 'string', 'max:500', 'regex:#^https?://[^\s/?\#]+[^\s]*$#i'],
            'attribution' => ['nullable', 'string', 'max:500'],
            'max_zoom' => ['nullable', 'integer', 'between:0,24'],
            'coverage' => ['nullable', 'string', 'max:2000', 'regex:/^\s*(-?\d+(\.\d+)?\s*,\s*-?\d+(\.\d+)?\s*,\s*-?\d+(\.\d+)?\s*,\s*-?\d+(\.\d+)?\s*(\R+|$))*$/'],
            'encoding' => [$type === 'terrain' ? 'required' : 'nullable', 'in:terrarium,mapbox'],
            'layer' => [$type === 'buildings' ? 'required' : 'nullable', 'string', 'max:64'],
            'height_field' => [$type === 'buildings' ? 'required' : 'nullable', 'string', 'max:64'],
        ]);

        return [
            'type' => $type,
            'name' => $v['name'],
            'format' => $v['format'],
            'url' => $v['url'],
            'attribution' => MapSourceService::cleanAttribution((string) ($v['attribution'] ?? '')),
            'max_zoom' => $v['max_zoom'] ?? null,
            'coverage' => trim((string) ($v['coverage'] ?? '')) ?: null,
            'encoding' => $type === 'terrain' ? $v['encoding'] : null,
            'layer' => $type === 'buildings' ? $v['layer'] : null,
            'height_field' => $type === 'buildings' ? $v['height_field'] : null,
            'cache' => $request->boolean('cache'),
            'prefetch' => $request->boolean('prefetch'),
            'enabled' => $request->boolean('enabled'),
        ];
    }

    private function back(?string $message): RedirectResponse
    {
        Cache::forget('maps.direct_origins');
        $r = redirect()->route('admin.settings')->with('_settings_tab', self::TAB);

        return $message === null ? $r : $r->with('success', $message);
    }
}
