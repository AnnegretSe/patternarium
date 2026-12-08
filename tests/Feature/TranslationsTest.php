<?php

use Illuminate\Support\Arr;

it('has the same translation keys in every language', function (string $file) {
    $de = array_keys(Arr::dot(require lang_path("de/{$file}.php")));
    $en = array_keys(Arr::dot(require lang_path("en/{$file}.php")));

    expect(array_values(array_diff($de, $en)))->toBe([], "missing in en/{$file}.php")
        ->and(array_values(array_diff($en, $de)))->toBe([], "missing in de/{$file}.php");
})->with(fn () => array_map(
    fn (string $path) => basename($path, '.php'),
    glob(__DIR__.'/../../lang/de/*.php'),
));

it('uses German as the default locale', function () {
    expect(config('app.locale'))->toBe('de');
});
