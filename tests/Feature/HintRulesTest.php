<?php

use App\Enums\ContentType;
use App\Enums\Craft;
use App\Enums\PaperFormat;
use App\Hints\Rules\CrypticTitle;
use App\Hints\Rules\GuessedFileProperties;
use App\Hints\Rules\MissingCover;
use App\Hints\Rules\MissingManufacturer;
use App\Hints\Rules\NoCategory;
use App\Hints\Rules\NoFiles;
use App\Models\Category;
use App\Models\Manufacturer;
use App\Models\Pattern;
use App\Models\PatternImage;

function withFile(Pattern $pattern, bool $guessed = false): Pattern
{
    $pattern->files()->create([
        'storage_path' => "{$pattern->id}/files/x.pdf", 'original_name' => 'x.pdf',
        'content_type' => ContentType::Combined, 'paper_format' => PaperFormat::A4, 'has_layers' => false,
        'size_bytes' => 1, 'checksum_sha256' => str_repeat('0', 64), 'guessed' => $guessed,
    ]);

    return $pattern;
}

it('cryptic_title', function (string $title, bool $cryptic) {
    $pattern = Pattern::factory()->create(['title' => $title]);

    expect((new CrypticTitle)->check($pattern))->toBe($cryptic ? [null] : []);
})->with([
    ['12345', true],
    ['12 345-6', true],
    ['scan_001', true],
    ['IMG_1234', true],
    ['download (3)', true],
    ['Download', true],
    ['schnittmuster-10908', true],
    ['Untitled', true],
    ['Bluse Frieda', false],
    ['Shirt 2024', false],
    ['Schnittmuster Lotte', false],
]);

it('missing_manufacturer', function () {
    $pattern = Pattern::factory()->create();
    expect((new MissingManufacturer)->check($pattern))->toBe([null]);

    $pattern->update(['manufacturer_id' => Manufacturer::create(['name' => 'nadelwerk'])->id]);
    expect((new MissingManufacturer)->check($pattern->refresh()))->toBe([]);
});

it('missing_cover: only an own image counts', function () {
    $pattern = Pattern::factory()->create(['thumbnail_status' => 'ready']);
    expect((new MissingCover)->check($pattern))->toBe([null]);

    $image = PatternImage::factory()->for($pattern)->create();
    $pattern->update(['cover_image_id' => $image->id]);
    expect((new MissingCover)->check($pattern->refresh()))->toBe([]);
});

it('guessed_file_properties', function () {
    $pattern = withFile(Pattern::factory()->create());
    expect((new GuessedFileProperties)->check($pattern))->toBe([]);

    withFile($pattern, guessed: true);
    expect((new GuessedFileProperties)->check($pattern->fresh()))->toBe([null]);
});

it('no_category', function () {
    $pattern = Pattern::factory()->create(['craft' => Craft::Sewing]);
    expect((new NoCategory)->check($pattern))->toBe([null]);

    $pattern->categories()->attach(Category::where('craft', Craft::Sewing)->firstOrFail());
    expect((new NoCategory)->check($pattern->fresh()))->toBe([]);
});

it('no_files', function () {
    $pattern = Pattern::factory()->create();
    expect((new NoFiles)->check($pattern))->toBe([null]);

    expect((new NoFiles)->check(withFile($pattern)->fresh()))->toBe([]);
});
