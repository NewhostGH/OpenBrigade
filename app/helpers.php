<?php

use App\Support\Vocabulary;

if (! function_exists('vocab')) {
    /** A word of the organisation's vocabulary, e.g. vocab('personnel') → "Membres" in an association. */
    function vocab(string $key): string
    {
        return Vocabulary::term($key);
    }
}
