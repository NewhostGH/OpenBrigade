<?php

/*
 * Every literal translation key used in the app and the views exists in lang/fr: a missing one
 * shows its raw key on screen. Keys built at run time (`__('x.'.$y)`) and plugin keys (`x::y`)
 * are out of reach of this rule.
 */

test('every literal translation key exists in lang/fr', function () {
    $files = [];
    foreach ([app_path(), resource_path('views')] as $dir) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $file) {
            if ($file->getExtension() === 'php') {
                $files[] = $file->getPathname();
            }
        }
    }
    $langFiles = array_map(fn ($f) => basename($f, '.php'), glob(lang_path('fr/*.php')));

    $missing = [];
    foreach ($files as $path) {
        preg_match_all("/(?:__|trans|@lang|trans_choice)\\(\\s*'([a-z_]+)\\.([A-Za-z0-9_.]+)'\\s*[,)]/", (string) file_get_contents($path), $m, PREG_SET_ORDER);
        foreach ($m as [, $file, $rest]) {
            $key = $file.'.'.$rest;
            if (in_array($file, $langFiles, true) && ! str_ends_with($rest, '.') && ! trans()->has($key, 'fr', false)) {
                $missing[] = str_replace(base_path().'/', '', $path).': '.$key;
            }
        }
    }

    expect(array_values(array_unique($missing)))->toBe([]);
});
