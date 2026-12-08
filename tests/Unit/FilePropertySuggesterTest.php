<?php

use App\Enums\ContentType;
use App\Enums\Craft;
use App\Enums\PaperFormat;
use App\Files\FilePropertySuggester;

function suggester(): FilePropertySuggester
{
    $config = require __DIR__.'/../../config/import.php';

    return new FilePropertySuggester($config['keywords'], $config['title_stopwords']);
}

/**
 * @param  list<string>  $names
 * @return array<string, string> filename => "content|format|layers|guessed"
 */
function suggestFor(array $names, Craft $craft = Craft::Sewing): array
{
    $result = [];
    foreach (suggester()->suggest($names, $craft) as $i => $properties) {
        $result[$names[$i]] = implode('|', [
            $properties->contentType->value,
            $properties->paperFormat->value,
            $properties->hasLayers ? 'layers' : 'flat',
            $properties->guessed ? 'guessed' : 'sure',
        ]);
    }

    return $result;
}

it('recognises single keywords', function (string $name, string $expected) {
    // Second file keeps the "only file" fallback out of the way.
    expect(suggestFor([$name, 'Anleitung.pdf'])[$name])->toBe($expected);
})->with([
    ['Kleid Anleitung.pdf', 'instructions|a4|flat|sure'],
    ['Nähanleitung_Kleid.pdf', 'instructions|a4|flat|sure'],
    ['Kleid-Naehanleitung.pdf', 'instructions|a4|flat|sure'],
    ['1234_naehbeschreibung.pdf', 'instructions|a4|flat|sure'],
    ['dress.instructions.pdf', 'instructions|a4|flat|sure'],
    ['Tutorial Dress.pdf', 'instructions|a4|flat|sure'],
    ['Kleid Schnitt.pdf', 'pattern_sheet|a4|flat|sure'],
    ['Kleid_Schnittbogen_A0.pdf', 'pattern_sheet|a0|flat|sure'],
    ['Schnittteile Druck.pdf', 'pattern_sheet|a4|flat|sure'],
    ['Schnitt print.pdf', 'pattern_sheet|a4|flat|sure'],
    ['Schnitt-Copyshop.pdf', 'pattern_sheet|a0|flat|sure'],
    ['Schnitt Plotter.pdf', 'pattern_sheet|a0|flat|sure'],
    ['Schnitt US-Letter.pdf', 'pattern_sheet|us_letter|flat|sure'],
    ['Schnitt_Beamer.pdf', 'pattern_sheet|projector|flat|sure'],
    ['Schnitt Projektor.pdf', 'pattern_sheet|projector|flat|sure'],
    ['schnitt.projector.pdf', 'pattern_sheet|projector|flat|sure'],
    ['Schnitt A4 Ebenen.pdf', 'pattern_sheet|a4|layers|sure'],
    ['Schnitt_layer.pdf', 'pattern_sheet|a4|layers|sure'],
    ['Schnitt layers A0.pdf', 'pattern_sheet|a0|layers|sure'],
]);

it('only matches whole words', function () {
    expect(suggestFor(['Ausschnitt-Varianten.pdf', 'Anleitungsbuch.pdf', 'Schnitt.pdf']))
        ->toMatchArray([
            'Ausschnitt-Varianten.pdf' => 'pattern_sheet|a4|flat|guessed',
            'Anleitungsbuch.pdf' => 'pattern_sheet|a4|flat|guessed',
        ]);
});

it('treats instructions plus pattern sheet keywords as combined', function () {
    expect(suggestFor(['Anleitung und Schnitt.pdf'])['Anleitung und Schnitt.pdf'])
        ->toBe('combined|a4|flat|sure');
});

it('does not treat the generic words schnittmuster and pattern as content', function () {
    expect(suggestFor(['schnittmuster-1234.pdf']))->toBe(['schnittmuster-1234.pdf' => 'combined|a4|flat|guessed'])
        ->and(suggestFor(['Pattern_A0.pdf', 'Pattern_A4.pdf']))->toBe([
            'Pattern_A0.pdf' => 'pattern_sheet|a0|flat|guessed',
            'Pattern_A4.pdf' => 'pattern_sheet|a4|flat|guessed',
        ]);
});

it('falls back to combined for the only file and pattern sheet for several', function () {
    expect(suggestFor(['12345.pdf']))->toBe(['12345.pdf' => 'combined|a4|flat|guessed'])
        ->and(suggestFor(['12345.pdf', '67890.pdf']))->toBe([
            '12345.pdf' => 'pattern_sheet|a4|flat|guessed',
            '67890.pdf' => 'pattern_sheet|a4|flat|guessed',
        ]);
});

it('treats an A0 or projector file without content keyword as pattern sheet', function (string $name, string $expected) {
    expect(suggestFor([$name])[$name])->toBe($expected);
})->with([
    ['Kleid_A0.pdf', 'pattern_sheet|a0|flat|guessed'],
    ['Kleid Beamer.pdf', 'pattern_sheet|projector|flat|guessed'],
    ['Kleid_A4.pdf', 'combined|a4|flat|guessed'],
]);

it('is sure about format-named files next to recognised instructions', function () {
    expect(suggestFor([
        '3-B-1 Mantel Lotte Naehanleitung D.pdf',
        'A0-Lotte Oberstoff.pdf',
        'A0-Lotte Futterstoff.pdf',
        'A4-Lotte Oberstoff.pdf',
        'Beamer-Lotte Futterstoff.pdf',
        'US-Letter-Lotte Oberstoff.pdf',
    ]))->toBe([
        '3-B-1 Mantel Lotte Naehanleitung D.pdf' => 'instructions|a4|flat|sure',
        'A0-Lotte Oberstoff.pdf' => 'pattern_sheet|a0|flat|sure',
        'A0-Lotte Futterstoff.pdf' => 'pattern_sheet|a0|flat|sure',
        'A4-Lotte Oberstoff.pdf' => 'pattern_sheet|a4|flat|sure',
        'Beamer-Lotte Futterstoff.pdf' => 'pattern_sheet|projector|flat|sure',
        'US-Letter-Lotte Oberstoff.pdf' => 'pattern_sheet|us_letter|flat|sure',
    ]);
});

it('guesses only the file that gives no hint at all', function () {
    expect(suggestFor([
        '123456_naehbeschreibung.pdf',
        'A0-123456-G168.pdf',
        'A0-123456-K168.pdf',
        'E-123456.pdf',
    ]))->toBe([
        '123456_naehbeschreibung.pdf' => 'instructions|a4|flat|sure',
        'A0-123456-G168.pdf' => 'pattern_sheet|a0|flat|sure',
        'A0-123456-K168.pdf' => 'pattern_sheet|a0|flat|sure',
        'E-123456.pdf' => 'pattern_sheet|a4|flat|guessed',
    ]);
});

it('is case insensitive and normalises umlauts in both directions', function () {
    expect(suggestFor(['NÄHANLEITUNG.PDF', 'x.pdf'])['NÄHANLEITUNG.PDF'])->toBe('instructions|a4|flat|sure')
        ->and(suggestFor(['naehbeschreibung.pdf', 'x.pdf'])['naehbeschreibung.pdf'])->toBe('instructions|a4|flat|sure');
});

it('ignores the file extension', function () {
    expect(suggestFor(['scan.a0'])['scan.a0'])->toBe('combined|a4|flat|guessed');
});

it('recognises charts and knitting instructions for knitting and crochet', function (Craft $craft) {
    expect(suggestFor([
        'Mütze Strickschrift.pdf',
        'Mütze Häkelschrift.pdf',
        'hat_chart.pdf',
        'Diagramm.pdf',
        'Strickanleitung.pdf',
        'Haekelanleitung.pdf',
    ], $craft))->toBe([
        'Mütze Strickschrift.pdf' => 'chart|a4|flat|sure',
        'Mütze Häkelschrift.pdf' => 'chart|a4|flat|sure',
        'hat_chart.pdf' => 'chart|a4|flat|sure',
        'Diagramm.pdf' => 'chart|a4|flat|sure',
        'Strickanleitung.pdf' => 'instructions|a4|flat|sure',
        'Haekelanleitung.pdf' => 'instructions|a4|flat|sure',
    ]);
})->with([Craft::Knitting, Craft::Crochet]);

it('ignores format and layer keywords for knitting and crochet', function () {
    expect(suggestFor(['Anleitung A0 Ebenen.pdf', 'Schal_Beamer.pdf'], Craft::Knitting))->toBe([
        'Anleitung A0 Ebenen.pdf' => 'instructions|a4|flat|sure',
        'Schal_Beamer.pdf' => 'instructions|a4|flat|guessed',
    ]);
});

it('guesses instructions for knitting and crochet without keywords', function () {
    expect(suggestFor(['12345.pdf'], Craft::Crochet))->toBe(['12345.pdf' => 'instructions|a4|flat|guessed']);
});

it('never suggests a chart for sewing', function () {
    expect(suggestFor(['Strickschrift.pdf'], Craft::Sewing)['Strickschrift.pdf'])->toBe('combined|a4|flat|guessed');
});

it('exposes the suggestion as enums', function () {
    $properties = suggester()->suggest(['Schnitt A0.pdf'], Craft::Sewing)[0];

    expect($properties->contentType)->toBe(ContentType::PatternSheet)
        ->and($properties->paperFormat)->toBe(PaperFormat::A0);
});

it('takes the content of files already in the pattern into account', function () {
    $suggestions = suggester()->suggest(['Kleid_A0.pdf'], Craft::Sewing, [ContentType::Instructions]);

    expect($suggestions[0]->contentType)->toBe(ContentType::PatternSheet)
        ->and($suggestions[0]->guessed)->toBeFalse();

    $alone = suggester()->suggest(['12345.pdf'], Craft::Sewing, [ContentType::PatternSheet]);
    expect($alone[0]->contentType)->toBe(ContentType::PatternSheet); // not the only file any more
});

describe('title suggestion', function () {
    it('uses the words all files share, without keywords, numbers and single letters', function (array $names, string $title) {
        expect(suggester()->suggestTitle($names))->toBe($title);
    })->with([
        'pattern package' => [['3-B-1 Mantel Wilma Naehanleitung D.pdf', 'A0-Wilma Oberstoff.pdf', 'Beamer-Wilma Futterstoff.pdf'], 'Wilma'],
        'single file' => [['bluse-frieda_schnitt_1234567.pdf'], 'Bluse frieda'],
        'nothing shared: first instructions file' => [['Lotte Shirt Anleitung.pdf', 'Teil B.pdf'], 'Lotte Shirt'],
        'only keywords' => [['Anleitung.pdf', 'A0.pdf'], ''],
        'umlauts kept' => [['Ärmelschoner_Schnittbogen_A4.pdf'], 'Ärmelschoner'],
        'empty' => [[], ''],
    ]);
});

describe('English names (ticket 29)', function () {
    it('recognises the new content keywords', function (string $name, string $expected) {
        expect(suggestFor([$name, 'Anleitung.pdf'])[$name])->toBe($expected);
    })->with([
        ['Wilma sewing guide.pdf', 'instructions|a4|flat|sure'],
        ['Wilma manual.pdf', 'instructions|a4|flat|sure'],
        ['Wilma booklet.pdf', 'instructions|a4|flat|sure'],
        ['Wilma pattern pieces.pdf', 'pattern_sheet|a4|flat|sure'],
        ['Wilma sheets.pdf', 'pattern_sheet|a4|flat|sure'],
    ]);

    it('matches multi-word keywords only as whole, consecutive words', function (string $name, string $format) {
        expect(suggester()->suggest([$name, 'Anleitung.pdf'], Craft::Sewing)[0]->paperFormat->value)->toBe($format);
    })->with([
        'copy shop' => ['Wilma copy shop.pdf', 'a0'],
        'copy_shop' => ['Wilma_Copy_Shop.pdf', 'a0'],
        'large format' => ['Wilma large-format.pdf', 'a0'],
        'wide format' => ['Wilma Wide Format.pdf', 'a0'],
        'words apart' => ['copy of Wilma shop.pdf', 'a4'],
        'wrong order' => ['Wilma shop copy.pdf', 'a4'],
        'projection' => ['Wilma projection.pdf', 'projector'],
    ]);

    it('lets the specific formats win over the generic print', function (string $name, string $format) {
        expect(suggester()->suggest([$name, 'Anleitung.pdf'], Craft::Sewing)[0]->paperFormat->value)->toBe($format);
    })->with([
        ['Wilma A0 print.pdf', 'a0'],
        ['Wilma copy shop print.pdf', 'a0'],
        ['Wilma projector print.pdf', 'projector'],
        ['Wilma US letter print.pdf', 'us_letter'],
        ['Wilma Druck Beamer.pdf', 'projector'],
        ['Wilma print at home.pdf', 'a4'],
    ]);

    it('leaves craft words, ebook, freebook and multi-word keywords out of the title', function (array $names, string $title) {
        expect(suggester()->suggestTitle($names))->toBe($title);
    })->with([
        'sewing' => [['Sewing Blouse Lotte.pdf'], 'Blouse Lotte'],
        'knitting' => [['Knitting Hat Wilma.pdf'], 'Hat Wilma'],
        'crochet' => [['crochet_amigurumi_frieda.pdf'], 'Amigurumi frieda'],
        'German crafts' => [['Nähen Bluse Lotte.pdf', 'Stricken Häkeln Bluse Lotte.pdf'], 'Bluse Lotte'],
        'ebook' => [['eBook Bluse Lotte.pdf'], 'Bluse Lotte'],
        'freebook' => [['Freebook Mütze Wilma.pdf'], 'Mütze Wilma'],
        'copy shop' => [['Copy Shop Bluse Lotte.pdf'], 'Bluse Lotte'],
        'copy alone stays' => [['Copy Cat Dress.pdf'], 'Copy Cat Dress'],
    ]);
});
