<?php

/*
 * The URL conventions (docs/dev/conventions.md §11 URLs) hold for every route, link, tab and modal:
 * php artisan ob:urls:lint.
 */
test('every URL follows the conventions', function () {
    $this->artisan('ob:urls:lint')->assertSuccessful();
});
