<?php

use App\Enums\ContentType;
use App\Enums\Craft;
use App\Enums\PaperFormat;
use App\Files\FileProperties;
use App\Files\PatternFileStore;
use App\Livewire\CreatePattern;
use App\Models\Pattern;
use App\Models\PatternFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Support\DummyPdf;

beforeEach(function () {
    Storage::fake('local'); // Livewire's temporary uploads
    Storage::fake(PatternFile::DISK);
});

function createForm(string $craft = 'sewing', string $title = 'Coat'): Testable
{
    return Livewire::test(CreatePattern::class)->set('craft', $craft)->set('title', $title);
}

it('suggests properties for uploaded files', function () {
    createForm()
        ->set('newFiles', [
            DummyPdf::upload('Mantel Naehanleitung.pdf'),
            DummyPdf::upload('A0-Mantel Oberstoff.pdf'),
            DummyPdf::upload('Beamer-Mantel Futter.pdf'),
        ])
        ->assertSet('newFiles', [])
        ->assertCount('rows', 3)
        ->assertSet('rows.0.name', 'Mantel Naehanleitung.pdf')
        ->assertSet('rows.0.content_type', 'instructions')
        ->assertSet('rows.1.content_type', 'pattern_sheet')
        ->assertSet('rows.1.paper_format', 'a0')
        ->assertSet('rows.2.paper_format', 'projector')
        ->assertSet('rows.2.guessed', false)
        ->assertSee('A0-Mantel Oberstoff.pdf');
});

it('updates untouched suggestions when more files are added', function () {
    createForm()
        ->set('newFiles', [DummyPdf::upload('12345.pdf')])
        ->assertSet('rows.0.content_type', 'combined')
        ->assertSet('rows.0.guessed', true)
        ->set('newFiles', [DummyPdf::upload('67890.pdf')])
        ->assertCount('rows', 2)
        ->assertSet('rows.0.content_type', 'pattern_sheet');
});

it('keeps properties the user changed and no longer marks them as guessed', function () {
    createForm()
        ->set('newFiles', [DummyPdf::upload('12345.pdf')])
        ->set('rows.0.content_type', 'instructions')
        ->assertSet('rows.0.guessed', false)
        ->set('newFiles', [DummyPdf::upload('67890.pdf')])
        ->assertSet('rows.0.content_type', 'instructions')
        ->assertSet('rows.1.content_type', 'pattern_sheet');
});

it('removes a file before saving', function () {
    createForm()
        ->set('newFiles', [DummyPdf::upload('Anleitung.pdf'), DummyPdf::upload('12345.pdf')])
        ->call('removeFile', 0)
        ->assertCount('rows', 1)
        ->assertSet('rows.0.name', '12345.pdf')
        ->assertSet('rows.0.content_type', 'combined')
        ->call('save');

    expect(PatternFile::sole()->original_name)->toBe('12345.pdf');
});

it('stores the files privately with checksum and size', function () {
    $content = DummyPdf::make('Coat instructions', 3);

    createForm()
        ->set('newFiles', [
            UploadedFile::fake()->createWithContent('Mantel Anleitung.pdf', $content),
            DummyPdf::upload('A0 Mantel.pdf'),
        ])
        ->set('rows.1.has_layers', true)
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('library'));

    $pattern = Pattern::sole();
    [$instructions, $sheet] = $pattern->files()->orderBy('id')->get()->all();

    expect($instructions)
        ->storage_path->toBe("{$pattern->id}/files/Mantel Anleitung.pdf")
        ->original_name->toBe('Mantel Anleitung.pdf')
        ->content_type->toBe(ContentType::Instructions)
        ->paper_format->toBe(PaperFormat::A4)
        ->has_layers->toBeFalse()
        ->size_bytes->toBe(strlen($content))
        ->checksum_sha256->toBe(hash('sha256', $content))
        ->guessed->toBeFalse()
        ->and($sheet)
        ->content_type->toBe(ContentType::PatternSheet)
        ->paper_format->toBe(PaperFormat::A0)
        ->has_layers->toBeTrue();

    Storage::disk(PatternFile::DISK)->assertExists($instructions->storage_path);
    expect(Storage::disk(PatternFile::DISK)->get($instructions->storage_path))->toBe($content);
});

it('stores guessed properties as guessed', function () {
    createForm()->set('newFiles', [DummyPdf::upload('schnittmuster-1234.pdf')])->call('save');

    expect(PatternFile::sole())
        ->content_type->toBe(ContentType::Combined)
        ->guessed->toBeTrue();
});

it('accepts files other than PDF', function () {
    createForm()
        ->set('newFiles', [
            UploadedFile::fake()->createWithContent('Plotter.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'),
            UploadedFile::fake()->createWithContent('Stickdatei.pes', random_bytes(64)),
        ])
        ->call('save')
        ->assertHasNoErrors();

    expect(PatternFile::pluck('original_name')->all())->toBe(['Plotter.svg', 'Stickdatei.pes']);
});

it('keeps both files when two have the same name', function () {
    createForm()
        ->set('newFiles', [DummyPdf::upload('Schnitt.pdf', 'one')])
        ->set('newFiles', [DummyPdf::upload('Schnitt.pdf', 'two')])
        ->call('save');

    $pattern = Pattern::sole();
    expect(PatternFile::orderBy('id')->pluck('storage_path')->all())->toBe([
        "{$pattern->id}/files/Schnitt.pdf",
        "{$pattern->id}/files/Schnitt (2).pdf",
    ]);
});

it('hides paper format and layers for knitting and crochet and stores A4 without layers', function () {
    createForm('sewing')
        ->set('newFiles', [DummyPdf::upload('Anleitung A0 layers.pdf')])
        ->assertSee(__('files.fields.paper_format'))
        ->set('craft', 'knitting')
        ->assertDontSee(__('files.fields.paper_format'))
        ->assertDontSee(__('files.fields.has_layers'))
        ->call('save')
        ->assertHasNoErrors();

    expect(PatternFile::sole())
        ->paper_format->toBe(PaperFormat::A4)
        ->has_layers->toBeFalse();
});

it('offers charts only for knitting and crochet', function () {
    $form = createForm('sewing')->set('newFiles', [DummyPdf::upload('Strickschrift.pdf')]);
    expect($form->html())->not->toContain('value="chart"');

    $form->set('craft', 'knitting')->assertSet('rows.0.content_type', 'chart');
    expect($form->html())->toContain('value="chart"');
});

it('rejects a chart for a sewing pattern', function () {
    createForm('sewing')
        ->set('newFiles', [DummyPdf::upload('Anleitung.pdf')])
        ->set('rows.0.content_type', 'chart')
        ->call('save')
        ->assertHasErrors(['rows.0.content_type']);

    expect(Pattern::count())->toBe(0);
});

it('resets a chart chosen by hand when switching to sewing', function () {
    createForm('crochet')
        ->set('newFiles', [DummyPdf::upload('Anleitung.pdf')])
        ->set('rows.0.content_type', 'chart')
        ->set('craft', 'sewing')
        ->assertSet('rows.0.content_type', 'instructions');
});

it('rejects invalid file properties', function () {
    createForm()
        ->set('newFiles', [DummyPdf::upload('Anleitung.pdf')])
        ->set('rows.0.paper_format', 'a3')
        ->call('save')
        ->assertHasErrors(['rows.0.paper_format']);
});

it('saves a pattern without files', function () {
    createForm()->call('save')->assertHasNoErrors();

    expect(Pattern::sole()->files)->toBeEmpty();
});

it('keeps pattern files out of the public folder', function () {
    $root = config('filesystems.disks.'.PatternFile::DISK.'.root');

    expect($root)->toBe(storage_path('app/patterns'))
        ->and(str_starts_with($root, public_path()))->toBeFalse()
        ->and(config('filesystems.disks.'.PatternFile::DISK.'.serve'))->toBeFalse();
});

it('downloads a file under its original name', function () {
    createForm()->set('newFiles', [DummyPdf::upload('Mantel Anleitung.pdf', 'Coat')])->call('save');
    $file = PatternFile::sole();

    $response = $this->get(route('pattern-files.download', $file))
        ->assertOk()
        ->assertDownload('Mantel Anleitung.pdf');

    expect($response->streamedContent())->toBe(Storage::disk(PatternFile::DISK)->get($file->storage_path));
});

it('returns 404 when the stored file is missing', function () {
    $file = PatternFile::factory()->create();

    $this->get(route('pattern-files.download', $file))->assertNotFound();
});

it('lists the files with download links on the pattern page', function () {
    createForm('sewing', 'Coat Lotte')
        ->set('newFiles', [DummyPdf::upload('Lotte Anleitung.pdf'), DummyPdf::upload('A0-Lotte.pdf')])
        ->call('save');
    $pattern = Pattern::sole();

    $this->get(route('library'))->assertSee(route('patterns.show', $pattern), false);

    $this->get(route('patterns.show', $pattern))
        ->assertOk()
        ->assertSee('Coat Lotte')
        ->assertSee(Craft::Sewing->label())
        ->assertSee('Lotte Anleitung.pdf')
        ->assertSee('A0-Lotte.pdf')
        ->assertSee(PaperFormat::A0->label())
        ->assertSee(route('pattern-files.download', $pattern->files->first()), false);
});

it('never writes outside the pattern folder, whatever the filename says', function (string $name) {
    $pattern = Pattern::factory()->create();
    $upload = UploadedFile::fake()->createWithContent($name, 'x');

    $file = app(PatternFileStore::class)->store(
        $pattern,
        $upload,
        new FileProperties(ContentType::Combined, PaperFormat::A4, false, true),
    );

    expect($file->storage_path)->toStartWith("{$pattern->id}/files/")
        ->and($file->storage_path)->not->toContain('..')
        ->and(substr_count($file->storage_path, '/'))->toBe(2)
        ->and($file->original_name)->toBe($upload->getClientOriginalName());
})->with(['../../evil.pdf', '..\\..\\evil.pdf', '.htaccess', 'a:b*c?.pdf']);
