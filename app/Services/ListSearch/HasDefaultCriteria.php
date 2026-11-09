<?php

namespace App\Services\ListSearch;

/**
 * A list that opens already narrowed (UI plan D2.7: the former page toggles,
 * e.g. Personnel « Actif »). The defaults apply while the request carries no
 * `c` and no `cs=1` (« criteria set »: sent by the search form and « Effacer »).
 */
interface HasDefaultCriteria
{
    /** @return list<array{f: string, o: string, v: string}> */
    public function defaultCriteria(): array;
}
