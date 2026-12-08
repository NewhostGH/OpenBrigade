<?php

use Illuminate\Support\Facades\Route;

/*
 * The menu (config/navigation.php) and the routes must agree (UI migration
 * plan §4): an entry is shown exactly when its page opens. A single menu
 * permission equals the route's `permission:` middleware; a list of
 * permissions (any one is enough) means the route is open (`permission:0`)
 * and the controller checks the list; no permission means `permission:0`.
 * A menu `feature` must also guard the route.
 */

/** @return list<array<string, mixed>> */
function navigationItems(): array
{
    $items = [];
    foreach (config('navigation.top') as $group) {
        if (isset($group['route'])) {
            $items[] = $group + ['key' => $group['code']];
        }
        foreach ($group['items'] ?? [] as $item) {
            $items[] = $item;
        }
    }

    return $items;
}

/** @return list<string> */
function routeMiddleware(string $name): array
{
    $route = Route::getRoutes()->getByName($name);

    return $route ? array_values(array_filter($route->gatherMiddleware(), 'is_string')) : [];
}

it('points every menu entry to an existing route', function () {
    foreach (navigationItems() as $item) {
        expect(Route::has($item['route']))->toBeTrue("menu {$item['key']}: route {$item['route']} is missing");
    }
});

it('uses unique menu keys', function () {
    $keys = array_column(navigationItems(), 'key');

    expect($keys)->toEqual(array_values(array_unique($keys)));
});

it('requires the same permission on the menu entry and its route', function () {
    $mismatches = [];
    foreach (navigationItems() as $item) {
        $menu = $item['permission'] ?? 0;
        $expected = is_array($menu) ? 'permission:0' : "permission:{$menu}";
        $route = array_values(array_filter(routeMiddleware($item['route']), fn ($m) => str_starts_with($m, 'permission:')));
        if ($route !== [$expected] && ! ($route === [] && $expected === 'permission:0')) {
            $mismatches[] = "{$item['key']} ({$item['route']}): menu {$expected}, route ".implode(' ', routeMiddleware($item['route']));
        }
    }

    expect($mismatches)->toBe([]);
});

it('requires the menu module on the route too', function () {
    $mismatches = [];
    foreach (navigationItems() as $item) {
        if (isset($item['feature']) && ! in_array("feature:{$item['feature']}", routeMiddleware($item['route']), true)) {
            $mismatches[] = "{$item['key']} ({$item['route']}): feature:{$item['feature']}";
        }
    }

    expect($mismatches)->toBe([]);
});

it('has a French label for every menu entry and group', function () {
    foreach (config('navigation.top') as $group) {
        foreach (array_merge([$group], $group['items'] ?? []) as $node) {
            if (isset($node['label'])) {
                expect(trans()->has('nav.'.$node['label'], 'fr'))->toBeTrue("nav.{$node['label']}");
            } else {
                expect($node)->toHaveKey('vocab');
                expect(trans()->has('vocabulary/sdis.'.$node['vocab'], 'fr'))->toBeTrue("vocabulary {$node['vocab']}");
            }
        }
    }
});

it('points every menu route to an existing controller method', function () {
    $missing = [];
    foreach (navigationItems() as $item) {
        $action = Route::getRoutes()->getByName($item['route'])?->getActionName() ?? '';
        if (str_contains($action, '@')) {
            [$class, $method] = explode('@', $action);
            if (! method_exists($class, $method)) {
                $missing[] = "{$item['key']}: {$action}";
            }
        }
    }

    expect($missing)->toBe([]);
});
