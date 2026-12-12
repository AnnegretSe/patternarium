<?php

use App\Files\TitleSuggester;
use Tests\Support\DummyPdf;

/*
 * Release 2, ticket 01: title suggestions read from the instructions PDF
 * (SPEC: Nacharbeiten, "Phase 2 – Titelvorschlag"). All names are invented.
 */

/**
 * @param  list<array{text: string, size: float, page?: int, rotated?: bool}>  $texts
 * @return list<string>
 */
function suggestFrom(array $texts, string $filename = 'download.pdf', ?string $infoTitle = '', int $pages = 1): array
{
    $path = tempnam(sys_get_temp_dir(), 'pdf');
    file_put_contents($path, DummyPdf::make('unused', $pages, texts: $texts, infoTitle: $infoTitle));

    try {
        return app(TitleSuggester::class)->suggest($path, $filename);
    } finally {
        unlink($path);
    }
}

it('puts the largest text of the first page first', function () {
    expect(suggestFrom([
        ['text' => 'Raglanshirt', 'size' => 14],
        ['text' => 'Lindgard', 'size' => 40],
        ['text' => 'Wollweber', 'size' => 9],
    ]))->toBe(['Lindgard', 'Raglanshirt', 'Wollweber']);
});

it('writes words in capitals normally but keeps short abbreviations', function () {
    expect(suggestFrom([
        ['text' => 'FALTENROCK', 'size' => 30],
        ['text' => 'Shirt XL', 'size' => 20],
    ]))->toBe(['Faltenrock', 'Shirt XL']);
});

it('removes article numbers stuck to a word and drops pieces with numbers', function () {
    expect(suggestFrom([
        ['text' => 'Faltenrock480213', 'size' => 30],
        ['text' => '480213', 'size' => 28],
        ['text' => 'Size 34 - 54', 'size' => 26],
    ]))->toBe(['Faltenrock']);
});

it('leaves out filler words and pieces made only of them', function () {
    expect(suggestFrom([
        ['text' => 'Schnittmuster', 'size' => 33],
        ['text' => 'Mit Video-Anleitung', 'size' => 20],
        ['text' => 'Damen Raglanshirt', 'size' => 15],
        ['text' => 'Fortgeschritten', 'size' => 14],
    ]))->toBe(['Raglanshirt']);
});

it('ignores sentences, lowercase words and rotated badges', function () {
    expect(suggestFrom([
        ['text' => 'Bitte erst lesen, dann die Druckeinstellungen beachten!', 'size' => 30],
        ['text' => 'inklusive', 'size' => 25],
        ['text' => 'Neu', 'size' => 40, 'rotated' => true],
        ['text' => 'Lindgard', 'size' => 12],
    ]))->toBe(['Lindgard']);
});

it('reads page 2 when page 1 has no text', function () {
    expect(suggestFrom([['text' => 'Lindgard', 'size' => 30, 'page' => 2]], pages: 2))->toBe(['Lindgard']);
});

it('adds a plausible metadata title', function () {
    expect(suggestFrom([['text' => 'Lindgard', 'size' => 30]], infoTitle: 'Bluse Lindgard'))
        ->toBe(['Lindgard', 'Bluse Lindgard']);
});

it('rejects metadata titles that are paths, program names or the filename', function (string $info) {
    expect(suggestFrom([['text' => 'Lindgard', 'size' => 30]], 'Lindgard_Booklet_A4.pdf', $info))->toBe(['Lindgard']);
})->with([
    'path' => 'C:\\grafik\\kollektion\\e-480213_m16',
    'program file' => 'E-Book_Seiten.cdr',
    'program' => 'PowerPoint-Praesentation',
    'filename' => 'Lindgard_Booklet_A4',
]);

it('suggests the cleaned-up filename of the instructions', function () {
    expect(suggestFrom([], 'LindgardFullGuide.pdf'))->toBe(['Lindgard']);
});

it('falls back to the filename when the file cannot be read', function () {
    $path = tempnam(sys_get_temp_dir(), 'pdf');
    file_put_contents($path, 'not a pdf at all');

    expect(app(TitleSuggester::class)->suggest($path, 'Faltenrock Anleitung.pdf'))->toBe(['Faltenrock']);
    unlink($path);
});

it('gives at most four suggestions without duplicates', function () {
    expect(suggestFrom([
        ['text' => 'Lindgard', 'size' => 40],
        ['text' => 'LINDGARD', 'size' => 35],
        ['text' => 'Raglanshirt', 'size' => 30],
        ['text' => 'Wollweber', 'size' => 25],
        ['text' => 'Sommerkleid', 'size' => 20],
        ['text' => 'Strandtasche', 'size' => 15],
    ], 'Lindgard Anleitung.pdf', 'Bluse Lindgard'))->toBe(['Lindgard', 'Raglanshirt', 'Wollweber', 'Bluse Lindgard']);
});

it('drops what is left too short after cleaning', function () {
    expect(suggestFrom([
        ['text' => 'US Letter', 'size' => 30],
        ['text' => 'Lindgard', 'size' => 20],
    ]))->toBe(['Lindgard']);
});

it('drops cryptic suggestions', function () {
    expect(suggestFrom([['text' => 'Download', 'size' => 30]], 'schnittmuster-48213.pdf'))->toBe([]);
});
