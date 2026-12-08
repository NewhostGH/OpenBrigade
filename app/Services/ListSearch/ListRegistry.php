<?php

namespace App\Services\ListSearch;

/**
 * Finds a list definition by key (config/list_search.php).
 */
class ListRegistry
{
    public function find(string $key): ?ListDefinition
    {
        $class = config("list_search.lists.{$key}");
        if (! is_string($class) || ! class_exists($class)) {
            return null;
        }
        $list = app($class);

        return $list instanceof ListDefinition ? $list : null;
    }
}
