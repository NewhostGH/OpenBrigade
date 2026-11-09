<?php

namespace App\Services\ListSearch;

use App\Models\User;

/**
 * A list that is not read-only (UI plan D2.10): mass « Modifier » (set one
 * field on the selected rows) and « Supprimer », from the footer « Actions »
 * panel. The list applies the same permission and per-row checks as its
 * single-row actions and returns how many rows it changed.
 */
interface HasBulkActions
{
    /** Permission needed to use the panel at all (also checked by the route). */
    public function bulkPermission(): int;

    /** @return list<ListField> fields « Modifier » may set (type, options) */
    public function bulkFields(): array;

    /** @param list<int|string> $ids row keys (a composite key reads « a:b ») */
    public function bulkUpdate(array $ids, string $field, string $value, User $user): int;

    /** @param list<int|string> $ids */
    public function bulkDelete(array $ids, User $user): int;
}
