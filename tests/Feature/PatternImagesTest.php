<?php

use App\Enums\ContentType;
use App\Enums\PaperFormat;
use App\Enums\ThumbnailStatus;
use App\Files\FileProperties;
use App\Files\PatternFileStore;
use App\Jobs\GenerateThumbnail;
use App\Livewire\CreatePattern;
use App\Livewire\ShowPattern;
use App\Models\Pattern;
use App\Models\PatternFile;
use App\Models\PatternImage;
use App\Thumbnails\ThumbnailGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\DummyPdf;

beforeEach(function () {
    Storage::fake(PatternFile::DISK);
    Storage::fake('local');
});

function photo(string $name, int $width = 1200, int $height = 1600, string $color = '#c00000', string $format = 'jpeg'): UploadedFile
{
    $image = new Imagick;
    $image->newImage($width, $height, new ImagickPixel($color));
    $image->setImageFormat($format);

    return UploadedFile::fake()->createWithContent($name, $image->getImageBlob());
}

function readImage(string $bytes): Imagick
{
    $image = new Imagick;
    $image->readImageBlob($bytes);

    return $image;
}

it('adds images on the pattern page and makes the first one the cover', function () {
    $pattern = Pattern::factory()->create();

    Livewire::test(ShowPattern::class, ['pattern' => $pattern])
        ->set('newImages', [photo('Seite.jpg'), photo('Detail.png', format: 'png')])
        ->assertHasNoErrors()
        ->assertSee('Seite.jpg')
        ->assertSee('Detail.png');

    $images = $pattern->images()->orderBy('id')->get();
    expect($images->pluck('storage_path')->all())->toBe([
        "{$pattern->id}/images/Seite.jpg",
        "{$pattern->id}/images/Detail.png",
    ])
        ->and($pattern->refresh()->cover_image_id)->toBe($images->first()->id);
    Storage::disk(PatternFile::DISK)->assertExists("{$pattern->id}/images/Seite.jpg");
});

it('prefers an image named cover or title as automatic cover', function (string $name) {
    $pattern = Pattern::factory()->create();

    Livewire::test(ShowPattern::class, ['pattern' => $pattern])
        ->set('newImages', [photo('Detail.jpg'), photo($name), photo('Rueckseite.jpg')]);

    expect($pattern->refresh()->coverImage->original_name)->toBe($name);
})->with(['Mantel_Cover.jpg', 'Titel-Mantel.webp', 'coat title.png']);

it('keeps an existing cover when more images are added', function () {
    $pattern = Pattern::factory()->create();
    $component = Livewire::test(ShowPattern::class, ['pattern' => $pattern])
        ->set('newImages', [photo('Erstes.jpg')]);
    $first = $pattern->refresh()->cover_image_id;

    $component->set('newImages', [photo('Cover.jpg')]);

    expect($pattern->refresh()->cover_image_id)->toBe($first);
});

it('accepts only jpg, png and webp images', function (string $name, string $content) {
    $pattern = Pattern::factory()->create();

    Livewire::test(ShowPattern::class, ['pattern' => $pattern])
        ->set('newImages', [UploadedFile::fake()->createWithContent($name, $content)])
        ->assertHasErrors(['newImages.0']);

    expect(PatternImage::count())->toBe(0);
})->with([
    'pdf' => ['Anleitung.pdf', DummyPdf::make()],
    'svg' => ['Logo.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'],
    'text named jpg' => ['Fake.jpg', 'not an image'],
]);

it('changes the cover', function () {
    $pattern = Pattern::factory()->create();
    $component = Livewire::test(ShowPattern::class, ['pattern' => $pattern])
        ->set('newImages', [photo('A.jpg'), photo('B.jpg')]);
    $second = $pattern->images()->where('original_name', 'B.jpg')->sole();

    $component->call('setCover', $second->id)->assertSee(__('images.cover'));

    expect($pattern->refresh()->cover_image_id)->toBe($second->id);
});

it('ignores images of other patterns', function () {
    $pattern = Pattern::factory()->create();
    $foreign = PatternImage::factory()->create();

    Livewire::test(ShowPattern::class, ['pattern' => $pattern])
        ->call('setCover', $foreign->id)
        ->assertNotFound();

    Livewire::test(ShowPattern::class, ['pattern' => $pattern])
        ->call('deleteImage', $foreign->id)
        ->assertNotFound();

    expect($foreign->fresh())->not->toBeNull();
});

it('deletes an image with its files', function () {
    $pattern = Pattern::factory()->create();
    $component = Livewire::test(ShowPattern::class, ['pattern' => $pattern])
        ->set('newImages', [photo('A.jpg'), photo('B.jpg')]);
    $b = $pattern->images()->where('original_name', 'B.jpg')->sole();
    $this->get(route('images.show', [$b, 'tile']))->assertOk(); // creates a preview

    $component->call('deleteImage', $b->id)->assertDontSee('B.jpg');

    expect($b->fresh())->toBeNull();
    Storage::disk(PatternFile::DISK)->assertMissing($b->storage_path);
    expect(Storage::disk(PatternFile::DISK)->allFiles("{$pattern->id}/images"))->toBe(["{$pattern->id}/images/A.jpg"]);
});

it('falls back to the thumbnail when the cover is deleted', function () {
    $pattern = Pattern::factory()->create();
    app(PatternFileStore::class)->store($pattern, DummyPdf::upload('Anleitung.pdf'), new FileProperties(ContentType::Instructions, PaperFormat::A4, false, false));
    (new GenerateThumbnail($pattern))->handle(app(ThumbnailGenerator::class));

    $component = Livewire::test(ShowPattern::class, ['pattern' => $pattern])->set('newImages', [photo('Cover.jpg')]);
    $cover = $pattern->refresh()->coverImage;

    $this->get(route('library'))
        ->assertSee(route('images.show', [$cover, 'tile']), false)
        ->assertDontSee(route('patterns.thumbnail', $pattern), false);

    $component->call('deleteImage', $cover->id);

    expect($pattern->refresh()->cover_image_id)->toBeNull();
    $this->get(route('library'))
        ->assertSee(route('patterns.thumbnail', $pattern), false);
});

it('shows the cover before the thumbnail before the placeholder on tiles', function () {
    $withCover = Pattern::factory()->create(['thumbnail_status' => ThumbnailStatus::Ready, 'thumbnail_updated_at' => now()]);
    $cover = PatternImage::factory()->for($withCover)->create();
    $withCover->update(['cover_image_id' => $cover->id]);
    $withThumbnail = Pattern::factory()->create(['thumbnail_status' => ThumbnailStatus::Ready, 'thumbnail_updated_at' => now()]);
    $plain = Pattern::factory()->create(['title' => 'Plain']);

    $html = $this->get(route('library'))->getContent();

    expect($html)->toContain(route('images.show', [$cover, 'tile']))
        ->not->toContain(route('patterns.thumbnail', ['pattern' => $withCover]))
        ->toContain(route('patterns.thumbnail', ['pattern' => $withThumbnail]))
        ->and(substr_count($html, 'data-tile-placeholder'))->toBe(1);
});

it('serves resized and upright previews and the original on request', function () {
    $pattern = Pattern::factory()->create();
    Livewire::test(ShowPattern::class, ['pattern' => $pattern])
        ->set('newImages', [photo('Gross.jpg', 3000, 4000)]);
    $image = $pattern->images()->sole();

    $tile = readImage($this->get(route('images.show', [$image, 'tile']))
        ->assertOk()->assertHeader('Content-Type', 'image/jpeg')->streamedContent());
    $large = readImage($this->get(route('images.show', [$image, 'large']))->streamedContent());

    expect([$tile->getImageWidth(), $tile->getImageHeight()])->toBe([600, 800])
        ->and([$large->getImageWidth(), $large->getImageHeight()])->toBe([1500, 2000]);

    $this->get(route('images.show', [$image, 'original']))
        ->assertOk()
        ->assertDownload('Gross.jpg');
    $this->get(route('images.show', [$image, 'huge']))->assertNotFound();
});

it('turns photos taken sideways upright', function () {
    $pattern = Pattern::factory()->create();
    $sideways = new Imagick;
    $sideways->newImage(1600, 1200, new ImagickPixel('#c00000'));
    $sideways->setImageFormat('jpeg');
    $jpeg = $sideways->getImageBlob();
    // EXIF segment as a phone camera writes it: Orientation = 6 (rotate 90° clockwise).
    $exif = "Exif\0\0II*\0".pack('V', 8).pack('v', 1).pack('vvVvv', 0x0112, 3, 1, 6, 0).pack('V', 0);
    $jpeg = substr($jpeg, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($jpeg, 2);

    Livewire::test(ShowPattern::class, ['pattern' => $pattern])
        ->set('newImages', [UploadedFile::fake()->createWithContent('Handy.jpg', $jpeg)]);

    $tile = readImage($this->get(route('images.show', [$pattern->images()->sole(), 'tile']))->streamedContent());

    expect([$tile->getImageWidth(), $tile->getImageHeight()])->toBe([600, 800]);
});

it('shows the cover large and the gallery on the pattern page', function () {
    $pattern = Pattern::factory()->create();
    Livewire::test(ShowPattern::class, ['pattern' => $pattern])
        ->set('newImages', [photo('A.jpg'), photo('B.jpg')]);
    [$a, $b] = $pattern->images()->orderBy('id')->get()->all();

    $this->get(route('patterns.show', $pattern))
        ->assertSee('data-pattern-cover', false)
        ->assertSee(route('images.show', [$a, 'large']), false)
        ->assertSee(route('images.show', [$b, 'tile']), false)
        ->assertSee(__('images.title'));
});

it('separates images from pattern files in the create form', function () {
    Livewire::test(CreatePattern::class)
        ->set('craft', 'sewing')
        ->set('title', 'Coat')
        ->set('newFiles', [DummyPdf::upload('Anleitung.pdf'), photo('Rueckseite.jpg'), photo('Mantel Cover.jpg')])
        ->assertCount('rows', 1)
        ->assertCount('imageRows', 2)
        ->assertSet('coverIndex', 1)
        ->set('coverIndex', 0)
        ->call('save')
        ->assertHasNoErrors();

    $pattern = Pattern::sole();
    expect($pattern->files()->pluck('original_name')->all())->toBe(['Anleitung.pdf'])
        ->and($pattern->images()->orderBy('id')->pluck('original_name')->all())->toBe(['Rueckseite.jpg', 'Mantel Cover.jpg'])
        ->and($pattern->coverImage->original_name)->toBe('Rueckseite.jpg');
});

it('removes an image from the create form before saving', function () {
    Livewire::test(CreatePattern::class)
        ->set('craft', 'sewing')
        ->set('title', 'Coat')
        ->set('newFiles', [photo('A.jpg'), photo('B.jpg')])
        ->set('coverIndex', 1)
        ->call('removeImage', 0)
        ->assertCount('imageRows', 1)
        ->assertSet('coverIndex', 0)
        ->call('save');

    expect(Pattern::sole()->coverImage->original_name)->toBe('B.jpg');
});
