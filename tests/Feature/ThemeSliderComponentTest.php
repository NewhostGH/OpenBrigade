<?php

use Illuminate\Support\Facades\Blade;

test('the theme slider shows Jour, Système and Nuit and checks the current choice', function () {
    $html = Blade::render('<x-ob-theme-slider value="nuit" />');

    expect($html)->toContain('ob-theme-slider')
        ->toContain('Jour')->toContain('Système')->toContain('Nuit')
        ->toContain(route('preferences.ui'))
        ->and(preg_match('/value="nuit"\s+checked/', $html))->toBe(1)
        ->and(substr_count($html, 'type="radio"'))->toBe(3)
        ->and(strpos($html, 'value="transition"'))->toBeLessThan(strpos($html, 'value="auto"'))
        ->and(strpos($html, 'value="auto"'))->toBeLessThan(strpos($html, 'value="nuit"'));
});

test('the theme slider follows the device when nothing is chosen', function () {
    $html = Blade::render('<x-ob-theme-slider />');

    expect(preg_match('/value="auto"\s+checked/', $html))->toBe(1);
});
