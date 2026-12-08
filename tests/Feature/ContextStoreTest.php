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

use App\Services\ContextStore;

/*
 * Section / role context lives outside the session payload, so a request that
 * started before a switch and saves its old session copy cannot restore the
 * previous choice (shell S5 flake).
 */

it('keeps a cleared role cleared when an older session copy is saved', function () {
    $store = new ContextStore;
    $store->put(ContextStore::ROLE, 7);
    $stale = session()->all(); // copy held by a request still running

    $store->forget(ContextStore::ROLE);
    session()->replace($stale);
    session()->save();

    expect($store->get(ContextStore::ROLE))->toBeNull();
});

it('scopes the context to the session', function () {
    $store = new ContextStore;
    $store->put(ContextStore::SECTION, 12);
    expect($store->get(ContextStore::SECTION))->toBe(12);

    session()->setId(str_repeat('a', 40));
    expect($store->get(ContextStore::SECTION))->toBeNull();
});
