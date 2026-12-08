<?php

use App\Enums\ContentType;
use App\Enums\Craft;
use App\Enums\PaperFormat;
use App\Files\FileProperties;
use App\Files\InboxStore;
use App\Files\PatternFileStore;
use App\Livewire\CreatePattern;
use App\Livewire\EditPattern;
use App\Livewire\Inbox;
use App\Livewire\ShowPattern;
use App\Models\InboxFile;
use App\Models\Pattern;
use App\Models\PatternFile;
use App\Patterns\DeletePattern;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\DummyPdf;

function inboxFile(string $name, string $title = 'x'): InboxFile
{
    return app(InboxStore::class)->store(DummyPdf::upload($name, title: $title.$name));
}

describe('selecting in the inbox', function () {
    it('opens the create form with the selected files', function () {
        $a = inboxFile('A0-Wilma Oberstoff.pdf');
        $b = inboxFile('Wilma Naehanleitung.pdf');
        inboxFile('other.pdf');

        Livewire::test(Inbox::class)
            ->set('selected', [(string) $a->id, (string) $b->id])
            ->call('createPattern')
            ->assertRedirect(route('patterns.create', ['inbox' => "{$a->id},{$b->id}"]));
    });

    it('needs a selection', function () {
        Livewire::test(Inbox::class)->call('createPattern')->assertNoRedirect()->assertHasErrors('selected');
    });

    it('finds patterns to add the files to', function () {
        Pattern::factory()->create(['title' => 'Mantel Wilma']);
        Pattern::factory()->create(['title' => 'Bluse Frieda']);
        $file = inboxFile('x.pdf');

        $component = Livewire::test(Inbox::class)
            ->set('selected', [(string) $file->id])
            ->set('patternSearch', 'WILMA')
            ->assertSee('Mantel Wilma')
            ->assertDontSee('Bluse Frieda');

        $wilma = Pattern::firstWhere('title', 'Mantel Wilma');
        $component->call('addToPattern', $wilma->id)
            ->assertRedirect(route('patterns.edit', ['pattern' => $wilma, 'inbox' => (string) $file->id]));
    });
});

describe('new pattern from the inbox', function () {
    it('prefills files, properties and title, and moves the files on save', function () {
        $a = inboxFile('A0-Wilma Oberstoff.pdf');
        $b = inboxFile('3-B-1 Mantel Wilma Naehanleitung D.pdf');

        $component = Livewire::withQueryParams(['inbox' => "{$a->id},{$b->id}"])
            ->test(CreatePattern::class)
            ->set('craft', 'sewing')
            ->assertSet('title', 'Wilma')
            ->assertCount('rows', 2)
            ->assertSet('rows.0.name', 'A0-Wilma Oberstoff.pdf')
            ->assertSet('rows.0.paper_format', 'a0')
            ->assertSet('rows.1.content_type', 'instructions');

        $component->call('save')->assertHasNoErrors();

        $pattern = Pattern::sole();
        expect($pattern->files()->pluck('original_name')->sort()->values()->all())
            ->toBe(['3-B-1 Mantel Wilma Naehanleitung D.pdf', 'A0-Wilma Oberstoff.pdf'])
            ->and(InboxFile::count())->toBe(0);
        Storage::disk(InboxFile::DISK)->assertMissing($a->storage_path);
        foreach ($pattern->files as $file) {
            Storage::disk(PatternFile::DISK)->assertExists($file->storage_path);
        }
    });

    it('turns inbox images into images', function () {
        $image = new Imagick;
        $image->newImage(40, 40, new ImagickPixel('red'));
        $image->setImageFormat('jpeg');
        $photo = app(InboxStore::class)->store(UploadedFile::fake()->createWithContent('Cover.jpg', $image->getImageBlob()));

        Livewire::withQueryParams(['inbox' => (string) $photo->id])
            ->test(CreatePattern::class)
            ->set('craft', 'sewing')
            ->set('title', 'Shirt')
            ->assertCount('imageRows', 1)
            ->call('save')
            ->assertHasNoErrors();

        expect(Pattern::sole()->coverImage)->not->toBeNull()
            ->and(InboxFile::count())->toBe(0);
    });

    it('leaves the inbox untouched when the form is not saved or a file is removed', function () {
        $a = inboxFile('a.pdf');
        $b = inboxFile('b.pdf');

        Livewire::withQueryParams(['inbox' => "{$a->id},{$b->id}"])
            ->test(CreatePattern::class)
            ->set('craft', 'sewing')
            ->set('title', 'Shirt')
            ->call('removeFile', 1)
            ->call('save');

        expect(InboxFile::pluck('id')->all())->toBe([$b->id]);
        Storage::disk(InboxFile::DISK)->assertExists($b->storage_path);

        Livewire::withQueryParams(['inbox' => (string) $b->id])->test(CreatePattern::class);
        expect(InboxFile::count())->toBe(1);
    });

    it('ignores unknown ids', function () {
        Livewire::withQueryParams(['inbox' => '999,abc'])->test(CreatePattern::class)->assertSet('rows', []);
    });
});

describe('adding to an existing pattern', function () {
    it('prefills the edit form and moves the files on save', function () {
        $pattern = Pattern::factory()->create(['craft' => Craft::Sewing]);
        app(PatternFileStore::class)->store($pattern, DummyPdf::upload('Anleitung.pdf'), new FileProperties(ContentType::Instructions, PaperFormat::A4, false, false));
        $file = inboxFile('Beamer Teil.pdf');

        Livewire::withQueryParams(['inbox' => (string) $file->id])
            ->test(EditPattern::class, ['pattern' => $pattern])
            ->assertSet('rows.0.paper_format', 'projector')
            ->assertSet('rows.0.content_type', 'pattern_sheet')
            ->call('save')
            ->assertHasNoErrors();

        expect($pattern->files()->count())->toBe(2)
            ->and(InboxFile::count())->toBe(0);
    });
});

describe('deleting into the inbox', function () {
    it('moves the files of a deleted pattern into the inbox when asked', function () {
        $pattern = Pattern::factory()->create(['title' => 'Coat']);
        $stored = app(PatternFileStore::class)->store($pattern, DummyPdf::upload('Coat A0.pdf'), new FileProperties(ContentType::PatternSheet, PaperFormat::A0, false, false));
        $bytes = Storage::disk(PatternFile::DISK)->get($stored->storage_path);

        Livewire::test(ShowPattern::class, ['pattern' => $pattern])
            ->call('deletePattern', true)
            ->assertRedirect(route('library'));

        $inbox = InboxFile::sole();
        expect($pattern->fresh())->toBeNull()
            ->and($inbox->original_name)->toBe('Coat A0.pdf')
            ->and($inbox->checksum_sha256)->toBe($stored->checksum_sha256)
            ->and(Storage::disk(InboxFile::DISK)->get($inbox->storage_path))->toBe($bytes)
            ->and(Storage::disk(PatternFile::DISK)->exists((string) $pattern->id))->toBeFalse();
    });

    it('deletes everything by default', function () {
        $pattern = Pattern::factory()->create();
        app(PatternFileStore::class)->store($pattern, DummyPdf::upload('a.pdf'), new FileProperties(ContentType::Combined, PaperFormat::A4, false, false));

        Livewire::test(ShowPattern::class, ['pattern' => $pattern])->call('deletePattern');

        expect(InboxFile::count())->toBe(0);
    });

    it('offers the option in the delete dialog, off by default', function () {
        $pattern = Pattern::factory()->create();

        $this->get(route('patterns.show', $pattern))
            ->assertSee(__('patterns.delete.to_inbox'))
            ->assertSeeHtml('data-delete-to-inbox');
    });

    it('moves a single deleted file into the inbox when asked', function () {
        $pattern = Pattern::factory()->create();
        $file = app(PatternFileStore::class)->store($pattern, DummyPdf::upload('Teil.pdf'), new FileProperties(ContentType::PatternSheet, PaperFormat::A4, false, false));

        Livewire::test(EditPattern::class, ['pattern' => $pattern])
            ->assertSee(__('files.delete_to_inbox'))
            ->call('deleteFile', $file->id, true);

        expect($file->fresh())->toBeNull()
            ->and(InboxFile::sole()->original_name)->toBe('Teil.pdf');
        Storage::disk(PatternFile::DISK)->assertMissing($file->storage_path);
    });

    it('keeps the DeletePattern default of deleting the files', function () {
        $pattern = Pattern::factory()->create();
        app(PatternFileStore::class)->store($pattern, DummyPdf::upload('a.pdf'), new FileProperties(ContentType::Combined, PaperFormat::A4, false, false));

        app(DeletePattern::class)($pattern);

        expect(InboxFile::count())->toBe(0);
    });
});
