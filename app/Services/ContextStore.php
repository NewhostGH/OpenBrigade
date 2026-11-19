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

use Illuminate\Support\Facades\Cache;

/**
 * Active section / role context (navbar switchers), one cache key per
 * session and value. Kept out of the session payload on purpose: every
 * request saves its whole session copy when it ends, so a request started
 * before a switch (avatar, polling) would write the old choice back.
 */
class ContextStore
{
    public const SECTION = 'section';

    public const ROLE = 'role';

    public function get(string $key): ?int
    {
        $v = Cache::get($this->cacheKey($key));

        return ($v !== null && $v !== '') ? (int) $v : null;
    }

    public function has(string $key): bool
    {
        return $this->get($key) !== null;
    }

    public function put(string $key, int $value): void
    {
        Cache::put($this->cacheKey($key), $value, now()->addMinutes(max((int) config('session.lifetime', 120), 1440)));
    }

    public function forget(string $key): void
    {
        Cache::forget($this->cacheKey($key));
    }

    private function cacheKey(string $key): string
    {
        return 'ctx:'.session()->getId().':'.$key;
    }
}
