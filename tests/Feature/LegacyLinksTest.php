<?php

/*
 * No screen links to the legacy app any more (the last ones, the chat, went
 * native in #121). Legacy URLs are only reached from old bookmarks and
 * e-mails, through routes/web_legacy_bridge.php.
 */

test('views and menus never link to legacy pages', function () {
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
            $found[] = str_replace(base_path().'/', '', $file).': '.$page;
        }
    }

    expect($found)->toBe([]);
});
