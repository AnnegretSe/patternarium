<?php

use App\Enums\Craft;
use App\Files\FilePropertySuggester;
use App\Import\ImportTitle;

function importTitle(): ImportTitle
{
    $config = require __DIR__.'/../../config/import.php';

    return new ImportTitle($config['keywords'], $config['title_stopwords'], $config['languages']);
}

it('cleans titles from shop downloads', function (string $name, string $expected) {
    expect(importTitle()->clean($name))->toBe($expected);
})->with([
    'article number block' => ['1000-ABCD-465-D__Wiesental_Strickjacke_mit_Kapuze', 'Wiesental Strickjacke mit Kapuze'],
    'language word and compressed' => ['Musterwort deutsch.-min', 'Musterwort'],
    'in english, last version, copy' => ['MUSTERWORT-in-english-last-version(1)', 'Musterwort'],
    'copy suffix only' => ['Nordlicht - Cardigan (1)', 'Nordlicht - Cardigan'],
    'joined words and number' => ['AnleitungSockenwunder1', 'Sockenwunder 1'],
    'final and v2' => ['Wolkenschal_final_v2', 'Wolkenschal'],
    'number inside stays' => ['Socke Nummer 3 Anleitung', 'Socke Nummer 3'],
    'hyphenated name stays' => ['Lisa-Marie Kleid', 'Lisa-Marie Kleid'],
    'keyword phrase' => ['Mantel Wilma copy shop', 'Mantel Wilma'],
    'short code only in capitals' => ['Kleid EN', 'Kleid'],
    'lower-case de is a word' => ['Rock de luxe', 'Rock de luxe'],
    'abbreviation stays' => ['Shirt XL', 'Shirt XL'],
    'single letter file' => ['a', 'a'],
]);

it('keeps the original name when nothing is left', function (string $name) {
    expect(importTitle()->clean($name))->toBe($name);
})->with([
    'only keywords' => ['Anleitung'],
    'only article number' => ['1000-ABCD-465-D'],
]);

it('recognises keywords in joined words and next to digits', function () {
    $config = require __DIR__.'/../../config/import.php';
    $suggester = new FilePropertySuggester($config['keywords'], $config['title_stopwords']);

    expect($suggester->hasKeyword('AnleitungSockenwunder1.pdf', Craft::Knitting))->toBeTrue()
        ->and($suggester->hasKeyword('SockenwunderAnleitung.pdf', Craft::Knitting))->toBeTrue()
        ->and($suggester->hasKeyword('Sockenwunder1.pdf', Craft::Knitting))->toBeFalse()
        ->and($suggester->suggest(['WilmaA0Schnitt.pdf'], Craft::Sewing)[0]->paperFormat->value)->toBe('a0');
});
