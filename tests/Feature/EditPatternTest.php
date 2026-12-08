<?php

use App\Enums\ContentType;
use App\Enums\Craft;
use App\Enums\PaperFormat;
use App\Files\FileProperties;
use App\Files\PatternFileStore;
use App\Jobs\GenerateThumbnail;
use App\Livewire\EditPattern;
use App\Livewire\ShowPattern;
use App\Models\Pattern;
use App\Models\PatternFile;
use App\Models\PatternImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\DummyPdf;

beforeEach(function () {
    Storage::fake(PatternFile::DISK);
    Storage::fake('local');
    Queue::fake();
});

function patternWithFile(
    Craft $craft = Craft::Sewing,
    string $name = 'Schnitt A0.pdf',
    ContentType $type = ContentType::PatternSheet,
    PaperFormat $format = PaperFormat::A0,
    bool $layers = true,
    bool $guessed = true,
): array {
    $pattern = Pattern::factory()->create(['craft' => $craft, 'title' => 'Coat']);
    $file = app(PatternFileStore::class)->store($pattern, DummyPdf::upload($name), new FileProperties($type, $format, $layers, $guessed));

    return [$pattern, $file];
}

it('opens the edit form from the pattern page with the current values', function () {
    [$pattern, $file] = patternWithFile();

    $this->get(route('patterns.show', $pattern))->assertSee(route('patterns.edit', $pattern), false);

    Livewire::test(EditPattern::class, ['pattern' => $pattern])
        ->assertSet('craft', 'sewing')
        ->assertSet('title', 'Coat')
        ->assertSet('existing.0.id', $file->id)
        ->assertSet('existing.0.name', 'Schnitt A0.pdf')
        ->assertSet('existing.0.content_type', 'pattern_sheet')
        ->assertSet('existing.0.paper_format', 'a0')
        ->assertSet('existing.0.has_layers', true)
        ->assertSee(__('patterns.edit.title'));
});

it('saves title and file properties and returns to the pattern', function () {
    [$pattern, $file] = patternWithFile();

    Livewire::test(EditPattern::class, ['pattern' => $pattern])
        ->set('title', '  Wintermantel  ')
        ->set('existing.0.content_type', 'combined')
        ->set('existing.0.paper_format', 'projector')
        ->set('existing.0.has_layers', false)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('patterns.show', $pattern));

    expect($pattern->refresh()->title)->toBe('Wintermantel')
        ->and($file->refresh())
        ->content_type->toBe(ContentType::Combined)
        ->paper_format->toBe(PaperFormat::Projector)
        ->has_layers->toBeFalse()
        ->guessed->toBeFalse();
});

it('keeps a file guessed when its properties were not touched', function () {
    [$pattern, $file] = patternWithFile();

    Livewire::test(EditPattern::class, ['pattern' => $pattern])->set('title', 'Other')->call('save');

    expect($file->refresh()->guessed)->toBeTrue();
});

it('validates like the create form', function () {
    [$pattern] = patternWithFile();

    Livewire::test(EditPattern::class, ['pattern' => $pattern])
        ->set('title', '')
        ->set('existing.0.paper_format', 'a3')
        ->call('save')
        ->assertHasErrors(['title' => 'required', 'existing.0.paper_format']);
});

it('hides but keeps paper format and layers when switching to knitting', function () {
    [$pattern, $file] = patternWithFile();

    Livewire::test(EditPattern::class, ['pattern' => $pattern])
        ->set('craft', 'knitting')
        ->assertDontSee(__('files.fields.paper_format'))
        ->call('save')
        ->assertHasNoErrors();

    expect($pattern->refresh()->craft)->toBe(Craft::Knitting)
        ->and($file->refresh())
        ->paper_format->toBe(PaperFormat::A0)
        ->has_layers->toBeTrue();
    $this->get(route('patterns.show', $pattern))->assertDontSee('data-badge', false);

    Livewire::test(EditPattern::class, ['pattern' => $pattern->refresh()])->set('craft', 'sewing')->call('save');
    $this->get(route('patterns.show', $pattern))->assertSee('data-badge', false);
});

it('keeps an existing chart when switching to sewing but offers no new charts there', function () {
    [$pattern, $file] = patternWithFile(Craft::Knitting, 'Strickschrift.pdf', ContentType::Chart, PaperFormat::A4, false, false);
    $pattern->files()->create([...$file->only(['storage_path', 'paper_format', 'has_layers', 'size_bytes', 'checksum_sha256', 'guessed']), 'original_name' => 'Anleitung.pdf', 'content_type' => ContentType::Instructions]);

    Livewire::test(EditPattern::class, ['pattern' => $pattern])
        ->set('craft', 'sewing')
        ->call('save')
        ->assertHasNoErrors();
    expect($file->refresh()->content_type)->toBe(ContentType::Chart);

    Livewire::test(EditPattern::class, ['pattern' => $pattern->refresh()])
        ->set('existing.1.content_type', 'chart')
        ->call('save')
        ->assertHasErrors(['existing.1.content_type']);
});

it('adds new files with suggestions that take the existing files into account', function () {
    [$pattern] = patternWithFile(name: 'Lotte Naehanleitung.pdf', type: ContentType::Instructions, format: PaperFormat::A4, layers: false, guessed: false);

    Livewire::test(EditPattern::class, ['pattern' => $pattern])
        ->set('newFiles', [DummyPdf::upload('A0-Lotte Oberstoff.pdf')])
        ->assertSet('rows.0.content_type', 'pattern_sheet')
        ->assertSet('rows.0.paper_format', 'a0')
        ->assertSet('rows.0.guessed', false)
        ->call('save')
        ->assertHasNoErrors();

    expect($pattern->files()->pluck('original_name')->sort()->values()->all())
        ->toBe(['A0-Lotte Oberstoff.pdf', 'Lotte Naehanleitung.pdf']);
    Queue::assertPushed(GenerateThumbnail::class);
});

it('uses an existing instructions file even if its name gives no hint', function () {
    [$pattern] = patternWithFile(name: '12345.pdf', type: ContentType::Instructions, format: PaperFormat::A4, layers: false, guessed: false);

    Livewire::test(EditPattern::class, ['pattern' => $pattern])
        ->set('newFiles', [DummyPdf::upload('Beamer-12345.pdf')])
        ->assertSet('rows.0.content_type', 'pattern_sheet')
        ->assertSet('rows.0.guessed', false);
});

it('adds images and keeps the existing cover', function () {
    [$pattern] = patternWithFile();
    $cover = PatternImage::factory()->for($pattern)->create();
    $pattern->update(['cover_image_id' => $cover->id]);
    $jpeg = (function () {
        $image = new Imagick;
        $image->newImage(100, 100, new ImagickPixel('red'));
        $image->setImageFormat('jpeg');

        return $image->getImageBlob();
    })();

    Livewire::test(EditPattern::class, ['pattern' => $pattern])
        ->set('newFiles', [UploadedFile::fake()->createWithContent('Cover neu.jpg', $jpeg)])
        ->assertSet('coverIndex', null)
        ->call('save')
        ->assertHasNoErrors();

    expect($pattern->refresh()->cover_image_id)->toBe($cover->id)
        ->and($pattern->images()->count())->toBe(2);
});

it('deletes a single file from disk and database', function () {
    [$pattern, $file] = patternWithFile();
    $other = app(PatternFileStore::class)->store($pattern, DummyPdf::upload('Anleitung.pdf'), new FileProperties(ContentType::Instructions, PaperFormat::A4, false, false));

    Livewire::test(EditPattern::class, ['pattern' => $pattern])
        ->call('deleteFile', $file->id)
        ->assertCount('existing', 1)
        ->assertSet('existing.0.id', $other->id);

    expect($file->fresh())->toBeNull();
    Storage::disk(PatternFile::DISK)->assertMissing($file->storage_path);
    Storage::disk(PatternFile::DISK)->assertExists($other->storage_path);
    Queue::assertPushed(GenerateThumbnail::class);
});

it('refuses to delete a file of another pattern', function () {
    [$pattern] = patternWithFile();
    [, $foreign] = patternWithFile();

    Livewire::test(EditPattern::class, ['pattern' => $pattern])
        ->call('deleteFile', $foreign->id)
        ->assertNotFound();

    expect($foreign->fresh())->not->toBeNull();
});

it('deletes a whole pattern with files, images and folder', function () {
    [$pattern, $file] = patternWithFile();
    $image = PatternImage::factory()->for($pattern)->create();
    Storage::disk(PatternFile::DISK)->put($image->storage_path, 'x');
    Storage::disk(PatternFile::DISK)->put($pattern->thumbnailPath(), 'x');
    $pattern->update(['cover_image_id' => $image->id]);
    [$other, $otherFile] = patternWithFile();

    Livewire::test(ShowPattern::class, ['pattern' => $pattern])
        ->call('deletePattern')
        ->assertRedirect(route('library'));

    expect($pattern->fresh())->toBeNull()
        ->and(PatternFile::find($file->id))->toBeNull()
        ->and(PatternImage::find($image->id))->toBeNull()
        ->and(Storage::disk(PatternFile::DISK)->exists((string) $pattern->id))->toBeFalse();
    Storage::disk(PatternFile::DISK)->assertExists($otherFile->storage_path);
    $this->get(route('library'))->assertSee(__('patterns.delete.deleted', ['title' => 'Coat']));
});

it('asks before deleting', function () {
    [$pattern] = patternWithFile();

    $this->get(route('patterns.show', $pattern))
        ->assertSee('role="alertdialog"', false)
        ->assertSee(__('patterns.delete.confirm', ['title' => 'Coat']));
    $this->get(route('patterns.edit', $pattern))
        ->assertSee(__('files.delete_confirm', ['name' => 'Schnitt A0.pdf']))
        ->assertSee(__('files.delete_for_good'));
});

it('returns 404 when editing an unknown pattern', function () {
    $this->get('/patterns/999/edit')->assertNotFound();
});
