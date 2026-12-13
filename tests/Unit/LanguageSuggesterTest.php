<?php

use App\Enums\Craft;
use App\Files\FilePropertySuggester;
use App\Files\LanguageSuggester;

function languages(): LanguageSuggester
{
    $config = require __DIR__.'/../../config/import.php';

    return new LanguageSuggester($config['languages']);
}

it('suggests the language from words in the filename', function (string $name, ?string $expected) {
    expect(languages()->suggest($name))->toBe($expected);
})->with([
    ['Wolkenschal deutsch.pdf', 'de'],
    ['Wolkenschal_Deutsch-min.pdf', 'de'],
    ['Wolkenschal german.pdf', 'de'],
    ['WOLKENSCHAL-in-english-last-version(1).pdf', 'en'],
    ['Wolkenschal Englisch.pdf', 'en'],
    ['Wolkenschal suomeksi1.pdf', 'fi'],
    ['Wolkenschal finnish.pdf', 'fi'],
    ['Wolkenschal français.pdf', 'fr'],
    ['Wolkenschal francais.pdf', 'fr'],
    ['Wolkenschal Französisch.pdf', 'fr'],
    ['Wolkenschal nederlands.pdf', 'nl'],
    ['Wolkenschal dutch.pdf', 'nl'],
    ['Wolkenschal Niederländisch.pdf', 'nl'],
    ['Wolkenschal_DE.pdf', 'de'],
    ['Wolkenschal EN.pdf', 'en'],
    ['Wolkenschal.pdf', null],
    ['Wolkenschal Anleitung.pdf', null],
]);

it('matches short codes only as an upper-case whole word', function (string $name) {
    // "de" and "en" are ordinary words in many languages ("Pull de Noël", "Mantel en Kapuze").
    expect(languages()->suggest($name))->toBeNull();
})->with([
    'Pull de Noel.pdf',
    'Jas en sjaal.pdf',
    'Denim Jacke.pdf',
    'Endlosschal.pdf',
]);

it('suggests nothing when a name mentions two languages', function () {
    expect(languages()->suggest('Wolkenschal deutsch english.pdf'))->toBeNull();
});

it('lists the known language codes', function () {
    expect(languages()->codes())->toContain('de', 'en', 'fi', 'fr', 'nl');
});

it('adds the language to the suggested file properties', function () {
    $config = require __DIR__.'/../../config/import.php';
    $suggester = new FilePropertySuggester($config['keywords'], $config['title_stopwords'], languages: languages());

    $properties = $suggester->suggest(['Wolkenschal deutsch.pdf', 'Wolkenschal english.pdf', 'Wolkenschal.pdf'], Craft::Knitting);

    expect(array_map(fn ($p) => $p->language, $properties))->toBe(['de', 'en', null]);
});
