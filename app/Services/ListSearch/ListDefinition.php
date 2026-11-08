<?php

namespace App\Services\ListSearch;

/**
 * What a list exposes to the list search: its storage key and its fields.
 * One implementation per list (D2.3).
 */
interface ListDefinition
{
    /** Stable key used to store columns and saved searches, e.g. `vehicle`. */
    public function key(): string;

    /** @return list<ListField> */
    public function fields(): array;

    /** @return list<string> field keys shown when nobody chose columns */
    public function defaultColumns(): array;
}
