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

namespace App\Support\Notifications;

use App\Models\User;

/**
 * What a sender knows about one occurrence of a notification event: template
 * data, the people playing each item role, item addresses, and the sections
 * each scope resolves to (for permission and role targets).
 */
final class NotificationContext
{
    /** @var array<string, scalar|null> */
    public array $tags = [];

    /** @var array<string, list<array<string, scalar|null>>> */
    public array $lists = [];

    /** @var array<string, list<int>> role => P_IDs */
    public array $roles = [];

    /** @var array<string, list<string>> address key => e-mails */
    public array $addresses = [];

    /** @var array<string, array{sections: list<int>, at: int}> scope => sections searched, section the permission is checked in */
    public array $scopes = [];

    public function __construct(
        public ?User $sender = null,
        public ?string $itemType = null,
        public ?int $itemId = null,
    ) {}

    /** @param  array<string, scalar|null>  $tags */
    public function tags(array $tags): self
    {
        $this->tags = array_merge($this->tags, $tags);

        return $this;
    }

    /** @param  list<array<string, scalar|null>>  $rows */
    public function list(string $name, array $rows): self
    {
        $this->lists[$name] = $rows;

        return $this;
    }

    /** @param  iterable<int|string>  $personIds */
    public function role(string $role, iterable $personIds): self
    {
        $ids = [];
        foreach ($personIds as $id) {
            $ids[] = (int) $id;
        }
        $this->roles[$role] = array_values(array_unique(array_merge($this->roles[$role] ?? [], $ids)));

        return $this;
    }

    public function address(string $key, ?string $email): self
    {
        if ($email !== null && trim($email) !== '') {
            $this->addresses[$key][] = trim($email);
        }

        return $this;
    }

    /** @param  list<int>  $sections */
    public function scope(string $scope, array $sections, ?int $at = null): self
    {
        $this->scopes[$scope] = ['sections' => $sections, 'at' => $at ?? ($sections[0] ?? 0)];

        return $this;
    }
}
