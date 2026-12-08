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

use App\Models\User;
use App\Models\UserShortcut;
use App\Support\Habilitations\BaseHabilitations;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * The sidebar menu and pinned shortcuts, from config/navigation.php: items filtered by permission and module, labels from
 * lang/fr/nav.php or the organisation's vocabulary, highlight by route name.
 */
class NavigationService
{
    public function __construct(private readonly FeatureService $features) {}

    /**
     * The menu for the sidebar. Groups: code, label, icon, url (direct link
     * groups only), active, dim (the active role never uses it), items. Items:
     * key, label, url, icon, active, pinned.
     *
     * @return list<array<string, mixed>>
     */
    public function getNavGroups(?User $user): array
    {
        $pinned = array_flip($user ? UserShortcut::keysForUser($user->P_ID) : []);
        $activeKey = $this->activeKey($user);
        $archetype = $this->activeArchetype($user);
        $groups = [];

        foreach (config('navigation.top', []) as $group) {
            if (isset($group['route'])) {
                if (! Route::has($group['route'])) {
                    continue;
                }
                $groups[] = [
                    'code' => $group['code'], 'label' => $this->label($group), 'icon' => $group['icon'],
                    'url' => route($group['route']), 'active' => Route::currentRouteName() === $group['route'],
                    'dim' => false, 'items' => [],
                ];

                continue;
            }

            $items = [];
            foreach ($this->visibleItems($group, $user) as $item) {
                $items[] = $this->present($item) + [
                    'active' => $item['key'] === $activeKey,
                    'pinned' => isset($pinned[$item['key']]),
                ];
            }
            if ($items === []) {
                continue; // empty groups disappear
            }
            $owners = $group['owners'] ?? null;
            $groups[] = [
                'code' => $group['code'], 'label' => $this->label($group), 'icon' => $group['icon'], 'url' => null,
                'active' => collect($items)->contains('active', true),
                'dim' => $archetype !== null && $owners !== null && ! in_array($archetype, $owners, true),
                'items' => $items,
            ];
        }

        return $groups;
    }

    /** Pinned shortcuts for the navbar, in the user's order. @return list<array<string, string>> */
    public function getPinnedShortcuts(?User $user): array
    {
        if (! $user) {
            return [];
        }
        $map = $this->itemMap($user);

        return array_values(array_filter(array_map(fn ($key) => $map[$key] ?? null, UserShortcut::keysForUser($user->P_ID))));
    }

    /** Toggle a shortcut pin for a user. Returns the new pinned state. */
    public function toggleShortcut(User $user, string $key): bool
    {
        if (! isset($this->itemMap($user)[$key])) {
            return false;
        }
        $existing = UserShortcut::where('user_id', $user->P_ID)->where('item_key', $key)->first();
        if ($existing) {
            $existing->delete();

            return false;
        }
        UserShortcut::create([
            'user_id' => $user->P_ID,
            'item_key' => $key,
            'sort_order' => UserShortcut::where('user_id', $user->P_ID)->max('sort_order') + 1,
        ]);

        return true;
    }

    /**
     * The key of the single highlighted item: the one whose `active` pattern
     * matching the current route is the most specific (longest), so two
     * entries leading to related pages never light up together.
     */
    public function activeKey(?User $user, ?string $routeName = null): ?string
    {
        $routeName ??= Route::currentRouteName() ?? '';
        $best = null;
        $bestScore = -1;
        foreach (config('navigation.top', []) as $group) {
            foreach ($this->visibleItems($group, $user) as $item) {
                // A plugin item may carry a plain `url` instead of a route: it lights up on that path.
                if (! isset($item['route']) && ! isset($item['active'])) {
                    $path = trim((string) parse_url($item['url'], PHP_URL_PATH), '/');
                    if ($path !== '' && request()->is($path, $path.'/*') && strlen($path) > $bestScore) {
                        [$best, $bestScore] = [$item['key'], strlen($path)];
                    }

                    continue;
                }
                foreach ($item['active'] ?? [$item['route']] as $pattern) {
                    $score = Str::is($pattern, $routeName) ? strlen(rtrim($pattern, '*')) + (str_ends_with($pattern, '*') ? 0 : 1000) : -1;
                    if ($score > $bestScore) {
                        [$best, $bestScore] = [$item['key'], $score];
                    }
                }
            }
        }

        return $best;
    }

    /** The highlighted menu entry (key, label, url, icon), e.g. to title a window. @return array<string, string>|null */
    public function activeItem(?User $user): ?array
    {
        $key = $this->activeKey($user);
        if ($key === null || $user === null) {
            return null;
        }

        return $this->itemMap($user)[$key] ?? null;
    }

    /** @return array<string, array<string, string>> key => presented item */
    private function itemMap(User $user): array
    {
        $map = [];
        foreach (config('navigation.top', []) as $group) {
            foreach ($this->visibleItems($group, $user) as $item) {
                $map[$item['key']] = $this->present($item);
            }
        }

        return $map;
    }

    /**
     * @param  array<string, mixed>  $group
     * @return list<array<string, mixed>>
     */
    private function visibleItems(array $group, ?User $user): array
    {
        return array_values(array_filter($group['items'] ?? [], fn ($item) => is_array($item)
            && (isset($item['route']) ? Route::has($item['route']) : isset($item['url']))
            && (! isset($item['permission']) || $this->can($user, $item['permission']))
            && $this->featureOk($item)));
    }

    /**
     * @param  array<string, mixed>  $item
     * @return array{key: string, label: string, url: string, icon: string}
     */
    private function present(array $item): array
    {
        return [
            'key' => $item['key'],
            'label' => $this->label($item),
            'url' => isset($item['route']) ? route($item['route'], $item['params'] ?? []) : $item['url'],
            'icon' => $item['icon'] ?? '',
        ];
    }

    /**
     * A vocabulary term, a key of lang/fr/nav.php, a plugin's namespaced key (`plugin::file.key`),
     * or else the label as written (a plugin's plain text). @param  array<string, mixed>  $node
     */
    private function label(array $node): string
    {
        if (isset($node['vocab'])) {
            return vocab($node['vocab']);
        }
        $label = (string) $node['label'];
        if (str_contains($label, '::')) {
            return (string) __($label);
        }

        return Lang::has('nav.'.$label) ? (string) __('nav.'.$label) : $label;
    }

    /** Archetype (chef, formation…) of the role the user acts as, null for "all my roles". */
    private function activeArchetype(?User $user): ?string
    {
        if ($user === null) {
            return null;
        }
        try {
            $roleId = app(PermissionResolver::class)->activeRoleId($user);
            if ($roleId === null) {
                return null;
            }
            $type = app(OrganisationSetupService::class)->orgType();
            $habilitations = new BaseHabilitations;
            foreach ((array) (config("habilitations.roles_by_org_type.{$type}") ?? config('habilitations.roles_by_org_type.0')) as $index => $def) {
                if ($habilitations->roleId($type, (int) $index) === $roleId) {
                    return (string) $def['archetype'];
                }
            }
        } catch (\Throwable) {
            // no role tables (tests, setup): nothing fades
        }

        return null;
    }

    /** @param  int|list<int>  $permission  one permission, or a list where any one is enough */
    private function can(?User $user, int|array $permission): bool
    {
        if ($user === null) {
            return false;
        }
        foreach ((array) $permission as $fid) {
            if ($user->hasPermission((int) $fid)) {
                return true;
            }
        }

        return false;
    }

    /** @param  array<string, mixed>  $node */
    private function featureOk(array $node): bool
    {
        return $this->features->routeEnabled($node['route'] ?? null);
    }
}
