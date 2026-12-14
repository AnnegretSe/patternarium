<?php

use App\Thumbnails\MotifRenderer;
use Database\Seeders\Demo\DemoImages;
use Database\Seeders\DemoSeeder;
use Illuminate\Support\Facades\File;

/*
 * Release 4.1, ticket 01: the demo collection for the screenshots. Running it fully takes
 * about 20 seconds and is covered by `npm run screenshots`; here only what keeps the real
 * collection safe and the generated pictures valid.
 */

it('refuses to run against the real storage folder', function () {
    expect(fn () => $this->seed(DemoSeeder::class))
        ->toThrow(RuntimeException::class, 'only runs with LARAVEL_STORAGE_PATH');
});

it('refuses to run against the real database even with a demo storage folder', function () {
    $demo = sys_get_temp_dir().'/patternarium-demo-'.uniqid();
    File::ensureDirectoryExists($demo);
    $realStorage = storage_path();
    app()->useStoragePath($demo);
    config(['database.connections.sqlite.database' => database_path('database.sqlite')]);

    try {
        expect(fn () => $this->seed(DemoSeeder::class))->toThrow(RuntimeException::class);
    } finally {
        app()->useStoragePath($realStorage);
        File::deleteDirectory($demo);
    }
});

it('draws covers as 3:4 JPEGs', function () {
    $image = new Imagick;
    $image->readImageBlob(DemoImages::cover('creature', 'loops', ['#8a6a4f'], '#e9e1d0'));

    expect($image->getImageFormat())->toBe('JPEG')
        ->and($image->getImageWidth())->toBe(DemoImages::WIDTH)
        ->and($image->getImageHeight())->toBe(DemoImages::HEIGHT);
});

it('draws plotter motifs the app can preview', function (string $kind) {
    $preview = app(MotifRenderer::class)->render(DemoImages::motif($kind, '#7a5230'), "{$kind}.svg", 400);

    expect(max($preview->getImageWidth(), $preview->getImageHeight()))->toBe(400);
})->with(['leaf', 'gear', 'star', 'snowflake', 'balloon', 'heart', 'sun']);
