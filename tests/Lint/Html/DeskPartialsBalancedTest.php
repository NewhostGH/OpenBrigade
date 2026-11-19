<?php

// The activity desk (D8): each document's body is its own partial, laid inside
// a lifted pane. A stray closing tag there closes the desk's layer early and
// pushes the next documents out of it.

it('keeps every desk document partial balanced', function (string $file) {
    $html = file_get_contents(dirname(__DIR__, 3).'/resources/views/event/desk/'.$file);
    foreach (['div', 'section', 'form', 'table'] as $tag) {
        expect(preg_match_all('/<'.$tag.'\b/', $html))->toBe(preg_match_all('/<\/'.$tag.'>/', $html), "$file: <$tag> not balanced");
    }
})->with(array_map('basename', glob(dirname(__DIR__, 3).'/resources/views/event/desk/*.blade.php')));
