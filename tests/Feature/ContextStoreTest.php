<?php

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
