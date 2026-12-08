<?php

use App\Enums\ContentType;
use App\Enums\Craft;
use App\Enums\PaperFormat;
use App\Files\FilePropertySuggester;
use App\Files\PdfFacts;
use App\Files\PdfInspector;
use App\Import\ImportPlanner;
use App\Import\ImportStaging;
use App\Livewire\CreatePattern;
use App\Models\PatternFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\DummyPdf;

/** Layer names of real sewing patterns (examples/, not in the repo). */
const SIZE_LAYERS = ['Rahmen', 'Seitenzahlen', 'Beschriftung', '34', '36', '38', '40', '42', '44', '46', '48', '50', '52', '54'];

function pdfFile(array $pageSize = DummyPdf::A4, array $layers = [], ?array $cropTo = null): string
{
    $path = tempnam(sys_get_temp_dir(), 'pdf');
    file_put_contents($path, DummyPdf::make('x', 1, $pageSize, [], $layers, $cropTo));

    return $path;
}

describe('the paper format from the page size', function () {
    it('recognises the formats of real pattern files', function (float $width, float $height, ?PaperFormat $format) {
        expect(PdfInspector::formatFor($width, $height))->toBe($format);
    })->with([
        'A0 plot piece' => [2383, 1700, PaperFormat::A0],
        'plotter roll' => [2384, 8873, PaperFormat::A0],
        'A0 sheet' => [2384, 3370, PaperFormat::A0],
        'projector' => [12582, 5925, PaperFormat::Projector],
        'projector 2' => [11887, 6359, PaperFormat::Projector],
        'A4' => [595, 842, PaperFormat::A4],
        'A4 landscape' => [842, 595, PaperFormat::A4],
        'A4 trimmed' => [539, 785, PaperFormat::A4],
        'US Letter' => [612, 792, PaperFormat::UsLetter],
        'US Letter trimmed' => [555, 735, PaperFormat::UsLetter],
        'square booklet' => [595, 595, null],
        'A3' => [842, 1191, null],
    ]);
});

describe('layers named like sizes', function () {
    it('counts sizes and ignores meaningless names', function (array $names, int $count) {
        expect(app(PdfInspector::class)->sizeLayerCount($names))->toBe($count);
    })->with([
        'women sizes' => [SIZE_LAYERS, 11],
        'letters' => [['XS', 's', 'M', 'L', 'XL', 'Gitter'], 5],
        'prefixed' => [['Gr. 38', 'Größe 40', 'Size 10'], 3],
        'children' => [['98/104', '110/116', '122'], 3],
        'meaningless' => [['Layer1', 'Layer2', 'Ebene 1', '<Ebene>', '019', '023', '1'], 0],
        'duplicates' => [['38', '38'], 1],
    ]);

    it('reads format and size layers from a PDF', function () {
        $facts = app(PdfInspector::class)->inspect(pdfFile(DummyPdf::A0_ROLL, SIZE_LAYERS));

        expect($facts->paperFormat)->toBe(PaperFormat::A0)->and($facts->hasSizeLayers)->toBeTrue();
    });

    it('uses the CropBox of trimmed pages and finds no layers without them', function () {
        $facts = app(PdfInspector::class)->inspect(pdfFile(DummyPdf::LETTER, ['Layer1', 'Layer2'], cropTo: [555, 735]));

        expect($facts->paperFormat)->toBe(PaperFormat::UsLetter)->and($facts->hasSizeLayers)->toBeFalse();
    });

    it('gives nothing for files it cannot or should not read', function () {
        $notPdf = tempnam(sys_get_temp_dir(), 'x');
        file_put_contents($notPdf, 'hello');
        $broken = tempnam(sys_get_temp_dir(), 'x');
        file_put_contents($broken, "%PDF-1.4\ngarbage");
        $large = pdfFile();

        $inspector = app(PdfInspector::class);
        expect($inspector->inspect($notPdf))->toBeNull()
            ->and($inspector->inspect($broken))->toBeNull()
            ->and($inspector->inspect('/nowhere.pdf'))->toBeNull()
            ->and((new PdfInspector(['max_mb' => 0.0001] + config('import.pdf')))->inspect($large))->toBeNull();
    });
});

describe('suggestions', function () {
    function suggestWith(string $name, ?PdfFacts $facts, Craft $craft = Craft::Sewing, ?bool &$asked = null)
    {
        $asked = false;

        return app(FilePropertySuggester::class)->suggest([$name], $craft, inspect: function () use ($facts, &$asked) {
            $asked = true;

            return $facts;
        })[0];
    }

    it('takes format and layers from the PDF when the name says nothing', function () {
        $suggestion = suggestWith('Mantel Oberstoff.pdf', new PdfFacts(PaperFormat::A0, true));

        expect($suggestion->paperFormat)->toBe(PaperFormat::A0)
            ->and($suggestion->hasLayers)->toBeTrue()
            // a large format makes it a pattern sheet, as the word in the name would
            ->and($suggestion->contentType)->toBe(ContentType::PatternSheet);
    });

    it('lets the name win', function () {
        $suggestion = suggestWith('A4-Mantel Oberstoff.pdf', new PdfFacts(PaperFormat::A0, false));

        expect($suggestion->paperFormat)->toBe(PaperFormat::A4);
    });

    it('does not open the PDF when the name tells everything, nor for knitting', function () {
        suggestWith('A0 Mantel Ebenen.pdf', new PdfFacts(PaperFormat::A4, false), asked: $asked);
        expect($asked)->toBeFalse();

        $suggestion = suggestWith('Socke.pdf', new PdfFacts(PaperFormat::A0, true), Craft::Knitting, $asked);
        expect($asked)->toBeFalse()->and($suggestion->hasLayers)->toBeFalse();
    });

    it('does not turn a single A4 file into a pattern sheet', function () {
        expect(suggestWith('Bluse Lotte.pdf', new PdfFacts(PaperFormat::A4, false))->contentType)->toBe(ContentType::Combined);
    });
});

describe('where files come in', function () {
    it('suggests from the PDF in the form, and the result stays changeable', function () {
        Storage::fake('local');
        Storage::fake(PatternFile::DISK);

        Livewire::test(CreatePattern::class)->set('craft', 'sewing')->set('title', 'Mantel')
            ->set('newFiles', [
                DummyPdf::upload('Mantel Naehanleitung.pdf'),
                DummyPdf::upload('Mantel Oberstoff.pdf', pageSize: DummyPdf::PROJECTOR, layers: SIZE_LAYERS),
            ])
            ->assertSet('rows.1.paper_format', 'projector')
            ->assertSet('rows.1.has_layers', true)
            ->assertSet('rows.1.content_type', 'pattern_sheet')
            ->set('rows.1.paper_format', 'a0')
            ->set('rows.1.has_layers', false)
            ->assertSet('rows.1.paper_format', 'a0')
            ->assertSet('rows.1.has_layers', false);
    });

    it('suggests from the PDF in the folder import and remembers what it read', function () {
        $staging = app(ImportStaging::class);
        $id = $staging->start();
        Storage::disk(ImportStaging::DISK)->put("{$id}/files/Mantel/Mantel Anleitung.pdf", DummyPdf::make('a'));
        Storage::disk(ImportStaging::DISK)->put("{$id}/files/Mantel/Mantel Oberstoff.pdf", DummyPdf::make('b', 1, DummyPdf::A0_ROLL, [], SIZE_LAYERS));

        $file = app(ImportPlanner::class)->plan($id, Craft::Sewing)['roots'][0]['files'][1];

        expect($file)->toMatchArray(['name' => 'Mantel Oberstoff.pdf', 'paper_format' => 'a0', 'has_layers' => true, 'content_type' => 'pattern_sheet']);
        Storage::disk(ImportStaging::DISK)->assertExists("{$id}/pdf-facts.json");

        // planning again reads the remembered facts, even if the file could not be opened now
        Storage::disk(ImportStaging::DISK)->put("{$id}/files/Mantel/Mantel Oberstoff.pdf", 'not a pdf any more');
        expect(app(ImportPlanner::class)->plan($id, Craft::Sewing)['roots'][0]['files'][1]['paper_format'])->toBe('a0');
    });
});
