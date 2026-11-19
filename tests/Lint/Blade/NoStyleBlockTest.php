<?php

// All CSS must live in resources/css/<module>.css and be bundled via Vite.
// Rule: Convention §4: "No <style> blocks in Blade views."
test('no inline style blocks in blade views', function () {
    $views = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator(resource_path('views'))
    );

    $violations = [];
    foreach ($views as $file) {
        if ($file->getExtension() !== 'php') {
            continue;
        }
        $rel = str_replace(base_path().DIRECTORY_SEPARATOR, '', $file->getRealPath());
        $lines = file($file->getRealPath());
        foreach ($lines as $n => $line) {
            // Allow @vite directives and HTML comments, flag actual <style> tags
            if (preg_match('/<style[\s>]/i', $line) && ! str_contains($line, '{{--')) {
                $violations[] = "$rel:".($n + 1).' - '.trim($line);
            }
        }
    }

    expect($violations)
        ->toBeEmpty(
            "Inline <style> blocks found in Blade views (Convention §4).\n"
            ."Move CSS to resources/css/<module>.css and bundle via Vite.\n\n"
            .implode("\n", $violations)
        );
});
