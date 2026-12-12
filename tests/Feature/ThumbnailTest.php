<?php

use App\Enums\ContentType;
use App\Enums\PaperFormat;
use App\Enums\ThumbnailStatus;
use App\Files\FileProperties;
use App\Files\PatternFileStore;
use App\Jobs\GenerateThumbnail;
use App\Livewire\CreatePattern;
use App\Livewire\EditPattern;
use App\Models\Pattern;
use App\Models\PatternFile;
use App\Thumbnails\ThumbnailGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\DummyPdf;

beforeEach(function () {
    Storage::fake(PatternFile::DISK);
    Storage::fake('local');
});

function storeFile(Pattern $pattern, UploadedFile $upload, ContentType $type = ContentType::Instructions): PatternFile
{
    return app(PatternFileStore::class)->store(
        $pattern,
        $upload,
        new FileProperties($type, PaperFormat::A4, false, false),
    );
}

/** Builds the thumbnail synchronously and returns it as an Imagick image (or null). */
function thumbnailOf(Pattern $pattern): ?Imagick
{
    (new GenerateThumbnail($pattern))->handle(app(ThumbnailGenerator::class));
    $pattern->refresh();
    $path = "{$pattern->id}/thumbnail.jpg";

    if (! Storage::disk(PatternFile::DISK)->exists($path)) {
        return null;
    }
    $image = new Imagick;
    $image->readImageBlob(Storage::disk(PatternFile::DISK)->get($path));

    return $image;
}

/** Average colour of the image as [r, g, b] in 0–255. */
function averageColour(Imagick $image): array
{
    $copy = clone $image;
    $copy->scaleImage(1, 1);
    $pixel = $copy->getImagePixelColor(0, 0)->getColor();

    return [$pixel['r'], $pixel['g'], $pixel['b']];
}

function ratio(Imagick $image): float
{
    return round($image->getImageWidth() / $image->getImageHeight(), 2);
}

it('uses the product photo from the first page of the instructions', function (string $encoding) {
    $pattern = Pattern::factory()->create();
    storeFile($pattern, DummyPdf::upload('Anleitung.pdf', images: [
        ['width' => 900, 'height' => 1200, 'encoding' => $encoding, 'color' => '#c00000'],
    ]));

    $thumbnail = thumbnailOf($pattern);

    expect($pattern->thumbnail_status)->toBe(ThumbnailStatus::Ready)
        ->and($pattern->thumbnail_updated_at)->not->toBeNull()
        ->and(ratio($thumbnail))->toBe(0.75)
        ->and(max($thumbnail->getImageWidth(), $thumbnail->getImageHeight()))->toBeLessThanOrEqual(800);
    [$r, $g, $b] = averageColour($thumbnail);
    expect($r)->toBeGreaterThan(150)->and($g)->toBeLessThan(60)->and($b)->toBeLessThan(60);
})->with(['jpeg', 'flate']);

it('picks the largest photo of the first two pages', function () {
    $pattern = Pattern::factory()->create();
    storeFile($pattern, DummyPdf::upload('Anleitung.pdf', pages: 3, images: [
        ['width' => 500, 'height' => 500, 'page' => 1, 'color' => '#c00000'],
        ['width' => 800, 'height' => 1000, 'page' => 2, 'color' => '#0000c0'],
        ['width' => 1600, 'height' => 2000, 'page' => 3, 'color' => '#00c000'],
    ]));

    [$r, $g, $b] = averageColour(thumbnailOf($pattern));

    expect($b)->toBeGreaterThan(150)->and($r)->toBeLessThan(60)->and($g)->toBeLessThan(60);
});

it('ignores logos and banners and renders the first page instead', function () {
    $pattern = Pattern::factory()->create();
    storeFile($pattern, DummyPdf::upload('Anleitung.pdf', images: [
        ['width' => 120, 'height' => 60, 'color' => '#c00000'],
        ['width' => 2400, 'height' => 300, 'color' => '#c00000'],
    ]));

    $thumbnail = thumbnailOf($pattern);

    // A4 portrait page, not one of the images.
    expect($pattern->thumbnail_status)->toBe(ThumbnailStatus::Ready)
        ->and(ratio($thumbnail))->toBe(0.71);
});

it('renders the first page when there is no photo', function () {
    $pattern = Pattern::factory()->create();
    storeFile($pattern, DummyPdf::upload('Anleitung.pdf', pages: 2));

    $thumbnail = thumbnailOf($pattern);

    [$r, $g, $b] = averageColour($thumbnail);
    expect(ratio($thumbnail))->toBe(0.71)
        ->and(min($r, $g, $b))->toBeGreaterThan(200); // mostly white paper
});

it('renders even huge projector pages within bounds', function () {
    $pattern = Pattern::factory()->create();
    storeFile($pattern, DummyPdf::upload('Beamer.pdf', pageSize: [12582, 5925]), ContentType::Combined);

    $thumbnail = thumbnailOf($pattern);

    expect(max($thumbnail->getImageWidth(), $thumbnail->getImageHeight()))->toBeLessThanOrEqual(800)
        ->and(ratio($thumbnail))->toBe(2.12);
});

it('prefers instructions, then combined, then any other PDF', function (array $files, string $expectedColour) {
    $pattern = Pattern::factory()->create();
    foreach ($files as [$name, $type, $colour]) {
        storeFile($pattern, DummyPdf::upload($name, images: [['width' => 600, 'height' => 800, 'color' => $colour]]), $type);
    }

    [$r, $g, $b] = averageColour(thumbnailOf($pattern));
    $dominant = ['red' => $r, 'green' => $g, 'blue' => $b];
    arsort($dominant);

    expect(array_key_first($dominant))->toBe($expectedColour);
})->with([
    'instructions first' => [[
        ['Schnitt.pdf', ContentType::PatternSheet, '#c00000'],
        ['Kombi.pdf', ContentType::Combined, '#00c000'],
        ['Anleitung.pdf', ContentType::Instructions, '#0000c0'],
    ], 'blue'],
    'then combined' => [[
        ['Schnitt.pdf', ContentType::PatternSheet, '#c00000'],
        ['Kombi.pdf', ContentType::Combined, '#00c000'],
    ], 'green'],
    'then first PDF' => [[
        ['Schnitt A.pdf', ContentType::PatternSheet, '#c00000'],
        ['Schnitt B.pdf', ContentType::PatternSheet, '#00c000'],
    ], 'red'],
]);

it('skips files that are not PDFs', function () {
    $pattern = Pattern::factory()->create();
    storeFile($pattern, UploadedFile::fake()->createWithContent('Anleitung.pdf', '<html>not a pdf</html>'));
    storeFile($pattern, UploadedFile::fake()->createWithContent('Plotter.svg', '<svg/>'), ContentType::PatternSheet);

    expect(thumbnailOf($pattern))->toBeNull()
        ->and($pattern->thumbnail_status)->toBeNull();
});

it('marks a broken PDF as failed instead of waiting forever', function () {
    $pattern = Pattern::factory()->create();
    storeFile($pattern, UploadedFile::fake()->createWithContent('Anleitung.pdf', "%PDF-1.4\nthis is broken"));

    expect(thumbnailOf($pattern))->toBeNull()
        ->and($pattern->thumbnail_status)->toBe(ThumbnailStatus::Failed);

    $this->get(route('library'))
        ->assertSee('data-tile-placeholder', false)
        ->assertDontSee('wire:poll', false);
});

it('removes the thumbnail when the pattern no longer has a PDF', function () {
    $pattern = Pattern::factory()->create();
    $file = storeFile($pattern, DummyPdf::upload('Anleitung.pdf'));
    thumbnailOf($pattern);

    Storage::disk(PatternFile::DISK)->delete($file->storage_path);
    $file->delete();

    expect(thumbnailOf($pattern))->toBeNull()
        ->and($pattern->thumbnail_status)->toBeNull()
        ->and($pattern->thumbnail_updated_at)->toBeNull();
});

it('queues the thumbnail after creating a pattern with a PDF', function () {
    Queue::fake();

    Livewire::test(CreatePattern::class)
        ->set('craft', 'sewing')
        ->set('title', 'Coat')
        ->set('newFiles', [DummyPdf::upload('Anleitung.pdf')])
        ->call('save');

    $pattern = Pattern::sole();
    expect($pattern->thumbnail_status)->toBe(ThumbnailStatus::Pending);
    Queue::assertPushed(GenerateThumbnail::class, fn ($job) => $job->pattern->is($pattern));
});

it('queues nothing for a pattern without PDF', function () {
    Queue::fake();

    Livewire::test(CreatePattern::class)
        ->set('craft', 'sewing')
        ->set('title', 'Coat')
        ->set('newFiles', [UploadedFile::fake()->createWithContent('Plotter.svg', '<svg/>')])
        ->call('save');

    expect(Pattern::sole()->thumbnail_status)->toBeNull();
    Queue::assertNothingPushed();
});

it('shows a turning gear while the thumbnail is being made and polls for it', function () {
    Pattern::factory()->create(['thumbnail_status' => ThumbnailStatus::Pending]);

    $this->get(route('library'))
        ->assertSee('data-tile-pending', false)
        ->assertSee(__('library.tile_pending'))
        ->assertSee('wire:poll', false);
});

it('shows the thumbnail on the tile once it is ready', function () {
    $pattern = Pattern::factory()->create();
    storeFile($pattern, DummyPdf::upload('Anleitung.pdf'));
    thumbnailOf($pattern);

    $this->get(route('library'))
        ->assertSee('data-tile-image', false)
        ->assertSee(route('patterns.thumbnail', ['pattern' => $pattern, 'v' => $pattern->thumbnail_updated_at->timestamp]), false)
        ->assertDontSee('data-tile-placeholder', false)
        ->assertDontSee('wire:poll', false);

    $this->get(route('patterns.thumbnail', $pattern))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/jpeg');
});

it('returns 404 for a thumbnail that does not exist', function () {
    $pattern = Pattern::factory()->create();

    $this->get(route('patterns.thumbnail', $pattern))->assertNotFound();
});

it('queues the thumbnails of all existing patterns on request', function () {
    Queue::fake();
    $withPdf = Pattern::factory()->create();
    storeFile($withPdf, DummyPdf::upload('Anleitung.pdf'));
    $withoutPdf = Pattern::factory()->create();

    $this->artisan('patterns:thumbnails')->assertSuccessful();

    expect($withPdf->refresh()->thumbnail_status)->toBe(ThumbnailStatus::Pending)
        ->and($withoutPdf->refresh()->thumbnail_status)->toBeNull();
    Queue::assertPushed(GenerateThumbnail::class, 1);
});

it('keeps the thumbnail when editing leaves the source PDF unchanged', function () {
    Queue::fake();
    $pattern = Pattern::factory()->create(['craft' => 'sewing', 'title' => 'Coat']);
    storeFile($pattern, DummyPdf::upload('Anleitung.pdf'));
    $pattern->update(['thumbnail_status' => ThumbnailStatus::Ready, 'thumbnail_updated_at' => now()]);

    Livewire::test(EditPattern::class, ['pattern' => $pattern])
        ->set('title', 'Winter coat')
        ->call('save');

    expect($pattern->fresh()->thumbnail_status)->toBe(ThumbnailStatus::Ready);
    Queue::assertNotPushed(GenerateThumbnail::class);
});

it('makes a new thumbnail when an edit changes the source PDF', function () {
    Queue::fake();
    $pattern = Pattern::factory()->create(['craft' => 'sewing', 'title' => 'Coat']);
    storeFile($pattern, DummyPdf::upload('Schnittbogen.pdf'), ContentType::PatternSheet);
    $pattern->update(['thumbnail_status' => ThumbnailStatus::Ready, 'thumbnail_updated_at' => now()]);

    Livewire::test(EditPattern::class, ['pattern' => $pattern])
        ->set('newFiles', [DummyPdf::upload('Anleitung.pdf')])
        ->call('save');

    expect($pattern->fresh()->thumbnail_status)->toBe(ThumbnailStatus::Pending);
    Queue::assertPushed(GenerateThumbnail::class);
});

it('makes a thumbnail on edit when there is none yet', function () {
    Queue::fake();
    $pattern = Pattern::factory()->create(['craft' => 'sewing', 'title' => 'Coat']);
    storeFile($pattern, DummyPdf::upload('Anleitung.pdf'));

    Livewire::test(EditPattern::class, ['pattern' => $pattern])
        ->set('title', 'Winter coat')
        ->call('save');

    Queue::assertPushed(GenerateThumbnail::class);
});

it('polls on the detail page while the thumbnail is being made', function () {
    $pending = Pattern::factory()->create(['thumbnail_status' => ThumbnailStatus::Pending]);
    $ready = Pattern::factory()->create(['thumbnail_status' => ThumbnailStatus::Ready, 'thumbnail_updated_at' => now()]);

    $this->get(route('patterns.show', $pending))->assertSee('wire:poll', false);
    $this->get(route('patterns.show', $ready))->assertDontSee('wire:poll', false);
});
