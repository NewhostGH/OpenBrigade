<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

it('names every command ob:<area>:<verb>, its class after it, and lists it in the admin docs', function (): void {
    $docs = File::get(base_path('docs/admin/maintenance.md'));
    $problems = [];

    foreach (File::files(app_path('Console/Commands')) as $file) {
        preg_match("/signature = '([a-z0-9:-]+)/", $file->getContents(), $m);
        $name = $m[1] ?? '';
        if (preg_match('/^ob:([a-z-]+):([a-z-]+)$/', $name, $parts) !== 1) {
            $problems[] = $file->getFilename().": « $name » is not ob:<area>:<verb>";

            continue;
        }
        $class = Str::studly($parts[1]).Str::studly($parts[2]).'.php';
        if ($file->getFilename() !== $class) {
            $problems[] = $file->getFilename().": should be $class";
        }
        if (! str_contains($docs, '`'.$name.'`')) {
            $problems[] = "$name: missing from docs/admin/maintenance.md";
        }
    }

    expect($problems)->toBe([]);
});
