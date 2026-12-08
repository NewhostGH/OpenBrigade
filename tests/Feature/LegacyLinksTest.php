<?php

/*
 * No screen links to the legacy app any more, except the forms still awaiting
 * their native version (#120) and the chat (#121). Remove an entry from the
 * allow-list when its native screen lands.
 */

test('views and menus only link to legacy pages that have no native version yet', function () {
    $allowed = ['ins_company.php', 'upd_company.php', 'astreinte_edit.php', 'remplacement_edit.php', 'chat.php'];
    $files = [config_path('navigation.php')];
    foreach ([resource_path('views'), resource_path('js')] as $dir) {
        foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($dir, FilesystemIterator::SKIP_DOTS)) as $file) {
            if (preg_match('/\.(php|js)$/', $file->getFilename()) === 1) {
                $files[] = $file->getPathname();
            }
        }
    }

    $found = [];
    foreach ($files as $file) {
        preg_match_all('#/legacy/([a-z0-9_\-]+\.php)#i', (string) file_get_contents($file), $m);
        foreach ($m[1] as $page) {
            if (! in_array($page, $allowed, true)) {
                $found[] = str_replace(base_path().'/', '', $file).': '.$page;
            }
        }
    }

    expect($found)->toBe([]);
});
