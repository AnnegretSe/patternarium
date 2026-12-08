<?php

use App\Enums\ContentType;
use App\Enums\Craft;
use App\Enums\PaperFormat;
use App\Files\FileProperties;
use App\Files\PatternFileStore;
use App\Models\Pattern;
use App\Models\PatternFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\Support\DummyPdf;

beforeEach(fn () => Storage::fake(PatternFile::DISK));

function addFile(
    Pattern $pattern,
    string $name,
    ContentType $type = ContentType::PatternSheet,
    PaperFormat $format = PaperFormat::A4,
    bool $layers = false,
    ?string $content = null,
): PatternFile {
    $upload = $content === null
        ? DummyPdf::upload($name)
        : UploadedFile::fake()->createWithContent($name, $content);

    return app(PatternFileStore::class)->store($pattern, $upload, new FileProperties($type, $format, $layers, false));
}

it('groups files by content in a fixed order and sorts each group by name', function () {
    $pattern = Pattern::factory()->create(['craft' => Craft::Sewing]);
    addFile($pattern, 'US-Letter-Lotte Oberstoff.pdf', format: PaperFormat::UsLetter);
    addFile($pattern, 'A0-Lotte Oberstoff.pdf', format: PaperFormat::A0);
    addFile($pattern, 'a0-Lotte Futterstoff.pdf', format: PaperFormat::A0);
    addFile($pattern, 'Lotte Naehanleitung.pdf', ContentType::Instructions);
    addFile($pattern, 'Teil 10.pdf');
    addFile($pattern, 'Teil 9.pdf');

    $this->get(route('patterns.show', $pattern))
        ->assertOk()
        ->assertSeeInOrder([
            ContentType::Instructions->label(),
            'Lotte Naehanleitung.pdf',
            ContentType::PatternSheet->label(),
            'a0-Lotte Futterstoff.pdf',
            'A0-Lotte Oberstoff.pdf',
            'Teil 9.pdf',
            'Teil 10.pdf',
            'US-Letter-Lotte Oberstoff.pdf',
        ])
        ->assertDontSee(ContentType::Combined->label())
        ->assertDontSee(ContentType::Chart->label());
});

it('shows format and layer badges for sewing patterns', function () {
    $pattern = Pattern::factory()->create(['craft' => Craft::Sewing]);
    addFile($pattern, 'Beamer.pdf', format: PaperFormat::Projector, layers: true);

    $html = $this->get(route('patterns.show', $pattern))->getContent();

    expect($html)->toMatch('/data-badge[^>]*>\s*'.preg_quote(PaperFormat::Projector->label(), '/').'\s*</')
        ->toMatch('/data-badge[^>]*>\s*'.preg_quote(__('files.layers'), '/').'\s*</');
});

it('shows no format badges for knitting patterns', function () {
    $pattern = Pattern::factory()->create(['craft' => Craft::Knitting]);
    addFile($pattern, 'Strickschrift.pdf', ContentType::Chart);

    $this->get(route('patterns.show', $pattern))
        ->assertSee(ContentType::Chart->label())
        ->assertDontSee('data-badge', false);
});

it('offers a preview for PDFs and only a download for other files', function () {
    $pattern = Pattern::factory()->create();
    $pdf = addFile($pattern, 'Anleitung.pdf', ContentType::Instructions);
    $svg = addFile($pattern, 'Plotter.svg', content: '<svg xmlns="http://www.w3.org/2000/svg"/>');

    $this->get(route('patterns.show', $pattern))
        ->assertSee(route('pattern-files.preview', $pdf), false)
        ->assertDontSee(route('pattern-files.preview', $svg), false)
        ->assertSee(route('pattern-files.download', $pdf), false)
        ->assertSee(route('pattern-files.download', $svg), false);
});

it('shows an empty state without files', function () {
    $pattern = Pattern::factory()->create();

    $this->get(route('patterns.show', $pattern))->assertSee(__('files.none'));
});

it('returns 404 for an unknown pattern', function () {
    $this->get('/patterns/999')->assertNotFound();
});

it('serves a PDF inline for the viewer', function () {
    $pattern = Pattern::factory()->create();
    $file = addFile($pattern, 'Anleitung (1).pdf', ContentType::Instructions);

    $response = $this->get(route('pattern-files.inline', $file))
        ->assertOk()
        ->assertHeader('Content-Type', 'application/pdf')
        ->assertHeader('X-Content-Type-Options', 'nosniff');

    expect($response->headers->get('Content-Disposition'))->toStartWith('inline')
        ->and($response->streamedContent())->toBe(Storage::disk(PatternFile::DISK)->get($file->storage_path));
});

it('refuses to serve other files inline', function (string $name, string $content) {
    $pattern = Pattern::factory()->create();
    $file = addFile($pattern, $name, content: $content);

    $this->get(route('pattern-files.inline', $file))->assertNotFound();
    $this->get(route('pattern-files.preview', $file))->assertNotFound();
})->with([
    'svg' => ['Plotter.svg', '<svg xmlns="http://www.w3.org/2000/svg"/>'],
    'html disguised as pdf' => ['Fake.pdf', '<html><script>alert(1)</script></html>'],
]);

it('shows the PDF viewer with the file and a way back', function () {
    $pattern = Pattern::factory()->create(['title' => 'Coat Lotte']);
    $file = addFile($pattern, 'Lotte Anleitung.pdf', ContentType::Instructions);

    $this->get(route('pattern-files.preview', $file))
        ->assertOk()
        ->assertSee('data-pdf-viewer', false)
        ->assertSee('data-src="'.route('pattern-files.inline', $file).'"', false)
        ->assertSee('data-assets="'.asset('vendor/pdfjs').'/"', false)
        ->assertSee('Lotte Anleitung.pdf')
        ->assertSee(route('patterns.show', $pattern), false)
        ->assertSee(route('pattern-files.download', $file), false);
});
