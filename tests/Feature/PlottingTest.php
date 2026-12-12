<?php

use App\Enums\ContentType;
use App\Enums\Craft;
use App\Enums\PaperFormat;
use App\Files\FileProperties;
use App\Files\FilePropertySuggester;
use App\Files\PatternFileStore;
use App\Files\TitleSuggestions;
use App\Hints\HintChecker;
use App\Import\Importer;
use App\Import\ImportPlanner;
use App\Import\ImportStaging;
use App\Livewire\CreatePattern;
use App\Livewire\EditPattern;
use App\Livewire\ImportFolder;
use App\Livewire\Inbox;
use App\Livewire\Library;
use App\Models\InboxFile;
use App\Models\Pattern;
use App\Models\PatternFile;
use App\Models\Tag;
use App\Support\SelectedLibrary;
use App\Thumbnails\ThumbnailGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\DummyPdf;

/*
 * Release 3, ticket 03: the plotting library. Every file here is generated: SVG as a
 * string, PNG and JPEG with Imagick, PDF with the dummy PDF generator.
 */

beforeEach(function () {
    Storage::fake('local'); // Livewire's temporary uploads
    Storage::fake(PatternFile::DISK);
    Storage::fake(InboxFile::DISK);
    Queue::fake();
});

function plotSvg(string $colour = 'red', string $extra = ''): string
{
    return '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 10 10"><circle cx="5" cy="5" r="4" fill="'.$colour.'"/>'.$extra.'</svg>';
}

function plotImage(string $format = 'png', string $colour = 'blue'): string
{
    $image = new Imagick;
    $image->newImage(16, 16, new ImagickPixel($colour));
    $image->setImageFormat($format);

    return $image->getImageBlob();
}

function plotUpload(string $name, ?string $content = null): UploadedFile
{
    $content ??= match (strtolower(pathinfo($name, PATHINFO_EXTENSION))) {
        'svg' => plotSvg('#'.substr(md5($name), 0, 6)),
        'png' => plotImage('png', '#'.substr(md5($name), 0, 6)),
        'jpg', 'jpeg' => plotImage('jpeg'),
        default => null,
    };

    return $content === null ? DummyPdf::upload($name) : UploadedFile::fake()->createWithContent($name, $content);
}

function plotPattern(string $title = 'Sterne', array $files = []): Pattern
{
    $pattern = Pattern::factory()->create(['craft' => Craft::Plotting, 'title' => $title]);
    foreach ($files as $name => $type) {
        app(PatternFileStore::class)->store($pattern, plotUpload($name), new FileProperties($type, PaperFormat::A4, false, false));
    }

    return $pattern;
}

/** Stages files for a folder import; values are raw contents or null for a generated file. */
function plotStage(array $files): string
{
    $staging = app(ImportStaging::class);
    $id = $staging->start();
    foreach ($files as $path => $content) {
        $content ??= match (strtolower(pathinfo($path, PATHINFO_EXTENSION))) {
            'svg' => plotSvg('#'.substr(md5($path), 0, 6)),
            'png' => plotImage('png', '#'.substr(md5($path), 0, 6)),
            'jpg' => plotImage('jpeg'),
            default => DummyPdf::make($path),
        };
        Storage::disk(ImportStaging::DISK)->put("{$id}/files/{$path}", $content);
    }

    return $id;
}

describe('the library', function () {
    it('offers motifs and instructions only, and motifs nowhere else', function () {
        expect(ContentType::availableFor(Craft::Plotting))->toBe([ContentType::Motif, ContentType::Instructions])
            ->and(ContentType::availableFor(Craft::Sewing))->not->toContain(ContentType::Motif)
            ->and(ContentType::availableFor(Craft::Knitting))->not->toContain(ContentType::Motif)
            ->and(Craft::Plotting->hasPaperFormats())->toBeFalse()
            ->and(Craft::Plotting->hasCharts())->toBeFalse()
            ->and(__('crafts.plotting'))->toBe('Plotten');
    });

    it('comes with the material tags, shared across libraries', function () {
        expect(Tag::whereIn('key', ['htv', 'vinyl', 'paper', 'wood'])->orderBy('id')->pluck('name_de')->all())
            ->toBe(['Flex & Flock', 'Vinyl & Aufkleber', 'Papier & Karten', 'Holz']);

        // A material tag can go on a sewing pattern too.
        $sewing = Pattern::factory()->create(['craft' => Craft::Sewing]);
        $sewing->tags()->attach(Tag::where('key', 'htv')->sole());
        expect($sewing->tags()->sole()->name_en)->toBe('HTV');
    });

    it('makes a custom tag of the same name the predefined material tag', function () {
        Tag::where('key', 'wood')->delete();
        $custom = Tag::create(['name_de' => 'holz']);

        (require database_path('migrations/2026_12_12_160100_seed_plotting_categories_and_material_tags.php'))->up();

        expect(Tag::where('key', 'wood')->sole()->id)->toBe($custom->id)
            ->and(Tag::whereRaw('lower(name_de) = ?', ['holz'])->count())->toBe(1);
    });
});

describe('filename rules', function () {
    it('makes SVG and PNG motifs by their extension and PDFs instructions', function () {
        $suggester = app(FilePropertySuggester::class);
        $result = $suggester->suggest(['stern.svg', 'stern.png', 'Plotteranleitung.pdf', 'Sterne.pdf', 'Schnitt.pdf', 'Stern Motiv.pdf'], Craft::Plotting);

        expect(array_map(fn (FileProperties $p) => [$p->contentType, $p->guessed], $result))->toBe([
            [ContentType::Motif, false],
            [ContentType::Motif, false],
            [ContentType::Instructions, false],
            // no keyword: most likely the instructions, but only a guess
            [ContentType::Instructions, true],
            // "schnitt" means a pattern sheet when sewing; plotting has none
            [ContentType::Instructions, true],
            [ContentType::Motif, false],
        ]);
    });

    it('keeps SVG and PNG out of the motif rule in the other libraries', function () {
        $result = app(FilePropertySuggester::class)->suggest(['stern.svg'], Craft::Sewing);

        expect($result[0]->contentType)->not->toBe(ContentType::Motif);
    });
});

describe('creating', function () {
    it('takes SVG and PNG as motifs, a mockup PNG and a JPG as images, and saves without guessed hints', function () {
        Livewire::test(CreatePattern::class)
            ->set('craft', 'plotting')
            ->set('title', 'Sterne')
            ->set('newFiles', [
                plotUpload('stern.svg'),
                plotUpload('stern.png'),
                plotUpload('stern_mockup.png'),
                plotUpload('Vorschau.jpg'),
                plotUpload('Anleitung.pdf'),
            ])
            ->assertCount('rows', 3)
            ->assertSet('rows.0.content_type', 'motif')
            ->assertSet('rows.1.content_type', 'motif')
            ->assertSet('rows.2.content_type', 'instructions')
            ->assertSet('rows.0.guessed', false)
            ->assertCount('imageRows', 2)
            ->assertSet('imageRows.0.name', 'stern_mockup.png')
            ->assertDontSee(__('files.fields.paper_format'))
            ->assertSeeHtml('data-file-format')
            ->call('save')
            ->assertHasNoErrors();

        $pattern = Pattern::sole();
        expect($pattern->craft)->toBe(Craft::Plotting)
            ->and($pattern->files()->orderBy('id')->get()->map(fn ($f) => [$f->original_name, $f->content_type])->all())->toBe([
                ['stern.svg', ContentType::Motif],
                ['stern.png', ContentType::Motif],
                ['Anleitung.pdf', ContentType::Instructions],
            ])
            ->and($pattern->images()->count())->toBe(2)
            ->and($pattern->coverImage->original_name)->toBe('stern_mockup.png')
            ->and($pattern->hints()->pluck('rule')->all())->not->toContain('guessed_file_properties', 'missing_cover', 'no_files');
    });

    it('switches a PNG between motif and image', function () {
        $form = Livewire::test(CreatePattern::class)
            ->set('craft', 'plotting')
            ->set('title', 'Sterne')
            ->set('newFiles', [plotUpload('stern.png'), plotUpload('herz.svg')])
            ->assertCount('rows', 2)
            ->assertSeeHtml('data-switch-kind="image"')
            ->call('fileToImage', 0)
            ->assertCount('rows', 1)
            ->assertSet('imageRows.0.name', 'stern.png')
            ->assertSet('coverIndex', 0)
            ->assertSeeHtml('data-switch-kind="motif"');

        // an SVG cannot become an image
        $form->call('fileToImage', 0)->assertCount('rows', 1);

        $form->call('imageToFile', 0)
            ->assertCount('imageRows', 0)
            ->assertCount('rows', 2)
            ->assertSet('rows.1.name', 'stern.png')
            ->assertSet('rows.1.content_type', 'motif');
    });

    it('sorts new PNGs again when the library changes', function () {
        Livewire::withCookie(SelectedLibrary::COOKIE, SelectedLibrary::ALL)
            ->test(CreatePattern::class)
            ->set('newFiles', [plotUpload('stern.png'), plotUpload('mockup.png')])
            ->assertCount('imageRows', 2)
            ->set('craft', 'plotting')
            ->assertCount('rows', 1)
            ->assertSet('rows.0.name', 'stern.png')
            ->assertSet('imageRows.0.name', 'mockup.png')
            ->set('craft', 'sewing')
            ->assertCount('rows', 0)
            ->assertCount('imageRows', 2);
    });

    it('hides paper formats and layers when editing a plotting pattern', function () {
        $pattern = plotPattern(files: ['stern.svg' => ContentType::Motif]);

        Livewire::test(EditPattern::class, ['pattern' => $pattern])
            ->assertDontSee(__('files.fields.paper_format'))
            ->assertDontSee(__('files.fields.has_layers'))
            ->assertSee(__('files.content_types.motif'))
            ->assertDontSee(__('files.content_types.pattern_sheet'));
    });

    it('takes SVG and PNG into the inbox and from there into a plotting pattern', function () {
        Livewire::test(Inbox::class)->set('newFiles', [plotUpload('stern.svg'), plotUpload('stern.png'), plotUpload('cover.png')]);
        $ids = InboxFile::orderBy('id')->pluck('id')->implode(',');

        Livewire::withCookie(SelectedLibrary::COOKIE, 'plotting')
            ->withQueryParams(['inbox' => $ids])
            ->test(CreatePattern::class)
            ->assertSet('craft', 'plotting')
            ->assertCount('rows', 2)
            ->assertSet('imageRows.0.name', 'cover.png')
            ->set('title', 'Stern')
            ->call('save')
            ->assertHasNoErrors();

        expect(InboxFile::count())->toBe(0)
            ->and(Pattern::sole()->files()->pluck('content_type')->unique()->all())->toBe([ContentType::Motif]);
    });
});

describe('fact sheet', function () {
    it('saves the usage licence and shows the sizes as dimensions', function () {
        $pattern = plotPattern();

        Livewire::test(EditPattern::class, ['pattern' => $pattern])
            ->assertSee('Maße')
            ->assertSee('Nutzung / Lizenz')
            ->assertDontSee(__('fact_sheet.fields.fabric_requirement'))
            ->set('factSheet.sizes', '12 × 8 cm')
            ->set('factSheet.usage_license', 'Privat und Kleingewerbe bis 50 Stück')
            ->call('save')
            ->assertHasNoErrors();

        expect($pattern->refresh()->usage_license)->toBe('Privat und Kleingewerbe bis 50 Stück');
        $this->get(route('patterns.show', $pattern))
            ->assertSeeInOrder(['Maße', '12 × 8 cm', 'Nutzung / Lizenz', 'Privat und Kleingewerbe bis 50 Stück']);
    });

    it('offers the usage licence for sewing too', function () {
        $pattern = Pattern::factory()->create(['craft' => Craft::Sewing, 'usage_license' => 'Nur privat']);

        $this->get(route('patterns.show', $pattern))->assertSeeInOrder(['Nutzung / Lizenz', 'Nur privat']);
    });
});

describe('detail page', function () {
    it('groups files of one name into one motif with format badges', function () {
        $pattern = plotPattern(files: [
            'stern.svg' => ContentType::Motif,
            'Stern.png' => ContentType::Motif,
            'herz.svg' => ContentType::Motif,
            'Anleitung.pdf' => ContentType::Instructions,
        ]);

        $html = $this->get(route('patterns.show', $pattern))
            ->assertSeeInOrder([__('files.motifs'), '(2)'])
            ->assertSeeInOrder(['Anleitung.pdf', 'PDF', __('files.motifs'), 'herz', 'SVG', 'Stern', 'PNG', 'SVG'])
            ->getContent();

        expect(substr_count($html, 'data-motif='))->toBe(2);
        foreach ($pattern->files as $file) {
            expect($html)->toContain(route('pattern-files.download', $file));
            if (! $file->isPdf()) {
                expect($html)->not->toContain(route('pattern-files.preview', $file));
            }
        }
    });

    it('shows no file format badges in the other libraries', function () {
        $pattern = Pattern::factory()->create(['craft' => Craft::Sewing]);
        app(PatternFileStore::class)->store($pattern, DummyPdf::upload('Anleitung.pdf'), new FileProperties(ContentType::Instructions, PaperFormat::A4, false, false));

        $this->get(route('patterns.show', $pattern))->assertDontSeeHtml('data-file-format');
    });
});

describe('serving SVG', function () {
    it('serves an SVG only as a sandboxed download that cannot run scripts', function () {
        $pattern = plotPattern();
        $svg = app(PatternFileStore::class)->store(
            $pattern,
            plotUpload('boese.svg', plotSvg(extra: '<script>alert(1)</script>')),
            new FileProperties(ContentType::Motif, PaperFormat::A4, false, false),
        );

        $response = $this->get(route('pattern-files.download', $svg))->assertOk();

        expect($response->headers->get('Content-Disposition'))->toStartWith('attachment')
            ->and($response->headers->get('Content-Security-Policy'))->toBe('sandbox')
            ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff');
        $this->get(route('pattern-files.inline', $svg))->assertNotFound();
        $this->get(route('pattern-files.preview', $svg))->assertNotFound();
    });

    it('serves an SVG from the inbox the same way', function () {
        Livewire::test(Inbox::class)->set('newFiles', [plotUpload('boese.svg', plotSvg(extra: '<script>alert(1)</script>'))]);

        $response = $this->get(route('inbox-files.download', InboxFile::sole()))->assertOk();

        expect($response->headers->get('Content-Disposition'))->toStartWith('attachment')
            ->and($response->headers->get('Content-Security-Policy'))->toBe('sandbox')
            ->and($response->headers->get('X-Content-Type-Options'))->toBe('nosniff');
    });
});

describe('search and filters', function () {
    beforeEach(function () {
        plotPattern('Weihnachtsset', ['tannenbaum.svg' => ContentType::Motif, 'tannenbaum.png' => ContentType::Motif]);
        plotPattern('Ostern', ['hase.png' => ContentType::Motif]);
        plotPattern('Nur Anleitung', ['Rentier Anleitung.pdf' => ContentType::Instructions]);
        $sewing = Pattern::factory()->create(['craft' => Craft::Sewing, 'title' => 'Bluse']);
        app(PatternFileStore::class)->store($sewing, plotUpload('hase.svg'), new FileProperties(ContentType::PatternSheet, PaperFormat::A4, false, false));
    });

    function plotLibrary(array $query = [], string $craft = 'plotting')
    {
        return Livewire::withCookie(SelectedLibrary::COOKIE, $craft)->withQueryParams($query)->test(Library::class);
    }

    it('finds plotting patterns by the filenames of their motifs', function () {
        expect(plotLibrary(['q' => 'tannenbaum'])->viewData('patterns')->pluck('title')->all())->toBe(['Weihnachtsset'])
            // instructions are no motifs
            ->and(plotLibrary(['q' => 'rentier'])->viewData('patterns')->pluck('title')->all())->toBe([])
            // under "all" too, but never by the files of a sewing pattern
            ->and(plotLibrary(['q' => 'hase'], SelectedLibrary::ALL)->viewData('patterns')->pluck('title')->all())->toBe(['Ostern']);
    });

    it('filters by "has SVG" and "has PNG"', function () {
        plotLibrary(['filetype' => 'svg'])
            ->assertViewHas('patterns', fn ($patterns) => $patterns->pluck('title')->all() === ['Weihnachtsset'])
            ->assertSee(__('library.filters.file_type_chip', ['type' => 'SVG']));
        expect(plotLibrary(['filetype' => 'png'])->viewData('patterns')->pluck('title')->sort()->values()->all())->toBe(['Ostern', 'Weihnachtsset'])
            ->and(plotLibrary(['filetype' => 'exe'])->viewData('patterns'))->toHaveCount(3);
    });

    it('offers the format filter only in plotting', function () {
        plotLibrary()->assertSeeHtml('id="filter-filetype"')->assertDontSeeHtml('id="filter-format"');
        plotLibrary([], 'sewing')->assertDontSeeHtml('id="filter-filetype"');
        expect(plotLibrary(['filetype' => 'svg'], 'sewing')->viewData('patterns')->pluck('title')->all())->toBe(['Bluse']);
    });
});

describe('folder import', function () {
    it('takes a bundle folder as one pattern with motifs, instructions and mockup images', function () {
        $id = plotStage([
            'Plotter/Anlässe/Weihnachten 2026/stern.svg' => null,
            'Plotter/Anlässe/Weihnachten 2026/stern.png' => null,
            'Plotter/Anlässe/Weihnachten 2026/tanne.svg' => null,
            'Plotter/Anlässe/Weihnachten 2026/Weihnachten_Mockup.png' => null,
            'Plotter/Anlässe/Weihnachten 2026/Foto.jpg' => null,
            'Plotter/Anlässe/Weihnachten 2026/Anleitung.pdf' => null,
            'Plotter/Anlässe/Weihnachten 2026/stern.dxf' => 'DXF',
            'Plotter/Anlässe/einzeln.svg' => null,
        ]);

        $plan = app(ImportPlanner::class)->plan($id, Craft::Plotting);
        $category = $plan['roots'][0]['children'][0];
        $bundle = collect($category['children'])->firstWhere('kind', 'pattern');

        expect($category['kind'])->toBe('category')
            ->and($category['existing_id'])->not->toBeNull() // the predefined "Anlässe"
            ->and($bundle['title'])->toBe('Weihnachten 2026')
            ->and(collect($bundle['files'])->pluck('content_type', 'name')->all())->toBe([
                'Anleitung.pdf' => 'instructions',
                'stern.png' => 'motif',
                'stern.svg' => 'motif',
                'tanne.svg' => 'motif',
            ])
            ->and(collect($bundle['files'])->where('guessed', true))->toBeEmpty()
            ->and(collect($bundle['images'])->pluck('name')->all())->toBe(['Foto.jpg', 'Weihnachten_Mockup.png'])
            ->and($bundle['children'][0])->toMatchArray(['kind' => 'skipped', 'name' => 'stern.dxf', 'reason' => 'unsupported'])
            ->and(collect($category['children'])->firstWhere('title', 'einzeln')['files'][0]['content_type'])->toBe('motif');

        $result = app(Importer::class)->run($id, $plan);

        expect($result)->toMatchArray(['patterns' => 2, 'files' => 5, 'images' => 2])
            ->and(Pattern::firstWhere('title', 'Weihnachten 2026')->craft)->toBe(Craft::Plotting)
            ->and(Pattern::firstWhere('title', 'Weihnachten 2026')->categories->sole()->key)->toBe('occasions');
    });

    it('puts a folder named "Plotten" into the plotting library', function () {
        $id = plotStage(['Root/Plotten/Herz/herz.svg' => null, 'Root/Nähen/Bluse/Bluse Anleitung.pdf' => null]);

        $roots = app(ImportPlanner::class)->plan($id, Craft::Sewing)['roots'][0]['children'];

        expect(collect($roots)->pluck('craft', 'name')->all())->toBe(['Nähen' => 'sewing', 'Plotten' => 'plotting']);
    });

    it('switches a PNG between image and motif in the preview', function () {
        $component = Livewire::test(ImportFolder::class)->set('craft', 'plotting')->call('startStaging');
        $id = $component->get('staging');
        foreach (['Set/stern.png' => plotImage(), 'Set/vorschau.png' => plotImage('png', 'red'), 'Set/Anleitung.pdf' => DummyPdf::make('a')] as $path => $content) {
            Storage::disk(ImportStaging::DISK)->put("{$id}/files/{$path}", $content);
        }
        $component->call('stagingComplete')->assertSeeHtml('data-switch-kind="image"')->assertSeeHtml('data-switch-kind="motif"');

        $pattern = $component->get('plan')['roots'][0];
        $star = collect($pattern['files'])->firstWhere('name', 'stern.png');
        expect(collect($pattern['images'])->pluck('name')->all())->toBe(['vorschau.png']);

        $component->call('toggleKind', $star['id']);
        $pattern = $component->get('plan')['roots'][0];
        expect(collect($pattern['images'])->pluck('name')->all())->toBe(['stern.png', 'vorschau.png'])
            ->and(collect($pattern['files'])->pluck('name')->all())->toBe(['Anleitung.pdf']);

        $preview = collect($pattern['images'])->firstWhere('name', 'vorschau.png');
        $component->call('toggleKind', $preview['id']);
        $pattern = $component->get('plan')['roots'][0];
        expect(collect($pattern['files'])->pluck('name')->all())->toBe(['Anleitung.pdf', 'vorschau.png']);

        $component->call('import');
        $saved = Pattern::sole();
        expect($saved->images()->sole()->original_name)->toBe('stern.png')
            ->and($saved->files()->where('original_name', 'vorschau.png')->sole()->content_type)->toBe(ContentType::Motif);
    });

    it('still skips SVG when importing into sewing', function () {
        $id = plotStage(['Root/Kat/Sub/x.pdf' => null, 'Root/Kat/plotter.svg' => null]);

        $kat = app(ImportPlanner::class)->plan($id, Craft::Sewing)['roots'][0]['children'][0];

        expect(collect($kat['children'])->firstWhere('name', 'plotter.svg'))->toMatchArray(['kind' => 'skipped', 'reason' => 'unsupported']);
    });
});

describe('PDF-only steps', function () {
    it('falls back to cover or placeholder without a PDF, without errors', function () {
        $pattern = plotPattern(files: ['stern.svg' => ContentType::Motif, 'stern.png' => ContentType::Motif]);
        $thumbnails = app(ThumbnailGenerator::class);

        $thumbnails->queue($pattern);
        $thumbnails->generate($pattern);

        expect($pattern->refresh()->thumbnail_status)->toBeNull()
            ->and($thumbnails->sourceFor($pattern))->toBeNull()
            ->and(app(TitleSuggestions::class)->sourceFor($pattern))->toBeNull();
        Queue::assertNothingPushed();
        $this->get(route('library'))->assertOk()->assertSee('Sterne');
    });

    it('gives motifs no hints of their own', function () {
        $pattern = plotPattern(files: ['stern.svg' => ContentType::Motif]);
        app(HintChecker::class)->refresh($pattern);

        expect($pattern->hints()->pluck('rule')->all())->not->toContain('guessed_file_properties', 'no_files');

        $empty = plotPattern('Leer');
        app(HintChecker::class)->refresh($empty);
        expect($empty->hints()->pluck('rule')->all())->toContain('no_files');
    });
});
