<?php

use App\Enums\ContentType;
use App\Enums\Craft;
use App\Enums\PaperFormat;
use App\Enums\ThumbnailStatus;
use App\Files\FileProperties;
use App\Files\PatternFileStore;
use App\Files\PatternImageStore;
use App\Jobs\GenerateThumbnail;
use App\Livewire\EditPattern;
use App\Livewire\ShowPattern;
use App\Models\Pattern;
use App\Models\PatternFile;
use App\Thumbnails\SvgSanitizer;
use App\Thumbnails\ThumbnailGenerator;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Js;
use Livewire\Livewire;
use Tests\Support\DummyPdf;

/*
 * Release 3, ticket 04: previews of plotter motifs, the tile image of plotting patterns and
 * the motif grid. Every file is generated: SVG as a string, PNG and JPEG with Imagick.
 */

beforeEach(function () {
    Storage::fake('local');
    Storage::fake(PatternFile::DISK);
});

function pvSvg(string $colour = 'red', string $inner = '', string $attributes = 'viewBox="0 0 10 10"'): string
{
    return '<svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" '.$attributes.'>'
        .'<rect width="10" height="10" fill="'.$colour.'"/>'.$inner.'</svg>';
}

function pvPng(string $colour = 'blue', int $width = 40, int $height = 40): string
{
    $image = new Imagick;
    $image->newImage($width, $height, new ImagickPixel($colour));
    $image->setImageFormat('png');

    return $image->getImageBlob();
}

/** @param  array<string, string|null>  $files  name => content (null: generated from the name) */
function pvPattern(array $files, Craft $craft = Craft::Plotting): Pattern
{
    $pattern = Pattern::factory()->create(['craft' => $craft, 'title' => 'Sterne']);
    foreach ($files as $name => $content) {
        $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $upload = match ($extension) {
            'pdf' => DummyPdf::upload($name),
            default => UploadedFile::fake()->createWithContent($name, $content ?? ($extension === 'svg' ? pvSvg() : pvPng())),
        };
        $type = in_array($extension, ['svg', 'png'], true) ? ContentType::Motif : ContentType::Instructions;
        app(PatternFileStore::class)->store($pattern, $upload, new FileProperties($type, PaperFormat::A4, false, false));
    }

    return $pattern;
}

function pvImage(Pattern $pattern, string $name, string $colour = 'green'): void
{
    $image = new Imagick;
    $image->newImage(30, 30, new ImagickPixel($colour));
    $image->setImageFormat('jpeg');
    app(PatternImageStore::class)->store($pattern, UploadedFile::fake()->createWithContent($name, $image->getImageBlob()));
}

function pvGenerate(Pattern $pattern, bool $fresh = false): Pattern
{
    (new GenerateThumbnail($pattern, $fresh))->handle(app(ThumbnailGenerator::class));

    return $pattern->refresh();
}

function pvRead(string $path): Imagick
{
    $image = new Imagick;
    $image->readImageBlob(Storage::disk(PatternFile::DISK)->get($path));

    return $image;
}

/** Colour at the centre as [r, g, b, a] with a in 0–1. */
function pvCentre(Imagick $image): array
{
    $pixel = $image->getImagePixelColor(intdiv($image->getImageWidth(), 2), intdiv($image->getImageHeight(), 2))->getColor();

    return [$pixel['r'], $pixel['g'], $pixel['b'], $pixel['a']];
}

function pvMotifFile(Pattern $pattern, string $name): PatternFile
{
    return $pattern->files()->where('original_name', $name)->sole();
}

describe('SVG sanitising', function () {
    it('removes scripts, foreignObject, event handlers and every external reference', function () {
        $png = base64_encode(pvPng());
        $fake = base64_encode(pvSvg());
        $svg = <<<SVG
            <?xml version="1.0"?>
            <?xml-stylesheet href="http://example.test/evil.css"?>
            <!DOCTYPE svg [<!ENTITY secret SYSTEM "file:///etc/passwd">]>
            <svg xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 0 10 10" onload="alert(1)">
              <style>@import url("http://example.test/a.css"); .a { fill: url(http://example.test/p.svg#x); stroke: url(#grad); }</style>
              <script>alert(2)</script>
              <foreignObject><div xmlns="http://www.w3.org/1999/xhtml">x</div></foreignObject>
              <linearGradient id="grad"><stop offset="0" stop-color="red"/></linearGradient>
              <text>&secret;</text>
              <rect width="10" height="10" fill="url('https://example.test/f.svg#p')" onclick="alert(3)" style="filter: url(file:///etc/passwd)"/>
              <use xlink:href="#grad"/>
              <use href="other.svg#x"/>
              <image xlink:href="http://example.test/x.png" width="5" height="5"/>
              <image href="file:///etc/passwd" width="5" height="5"/>
              <image href="text:/etc/passwd" width="5" height="5"/>
              <image href="/etc/passwd" width="5" height="5"/>
              <image href="data:image/png;base64,{$fake}" width="5" height="5"/>
              <image href="data:image/png;base64,{$png}" width="5" height="5"/>
              <a href="javascript:alert(4)"><circle r="1"/></a>
              <animate attributeName="href" to="http://example.test/"/>
            </svg>
            SVG;

        $clean = app(SvgSanitizer::class)->sanitize($svg);

        expect($clean)->toStartWith('<svg')
            ->not->toContain('script', 'alert', 'foreignObject', 'onload', 'onclick', 'example.test',
                'passwd', 'secret', 'ENTITY', 'xml-stylesheet', '@import', 'other.svg', 'animate', 'javascript', $fake)
            ->toContain('xlink:href="#grad"', 'url(#grad)', 'data:image/png;base64,'.$png, '<circle');
        expect(substr_count($clean, '<image'))->toBe(1);
    });

    it('refuses what is not an SVG document', function (string $content) {
        app(SvgSanitizer::class)->sanitize($content);
    })->throws(RuntimeException::class)->with([
        'empty' => '',
        'not XML' => 'push graphic-context viewbox 0 0 10 10',
        'other root' => '<html><body/></html>',
    ]);

    it('scales the drawing to the preview size instead of the declared size', function () {
        $sanitizer = app(SvgSanitizer::class);

        expect($sanitizer->sanitize(pvSvg(attributes: 'width="20000mm" height="10000mm" viewBox="0 0 200 100"'), 400))
            ->toContain('width="400"', 'height="200"')
            ->and($sanitizer->sanitize(pvSvg(attributes: 'width="10mm" height="20mm"'), 400))
            ->toContain('width="200"', 'height="400"', 'viewBox="0 0 37.795');
    });
});

describe('rendering', function () {
    it('renders a hostile SVG without reading local files, contacting a server or running anything', function () {
        // A red picture on disk and a listening socket: the SVG points at both.
        $secret = storage_path('framework/testing/secret-'.uniqid().'.png');
        File::ensureDirectoryExists(dirname($secret));
        File::put($secret, pvPng('red', 100, 100));
        $server = stream_socket_server('tcp://127.0.0.1:0');
        $address = stream_socket_get_name($server, false);
        $marker = storage_path('framework/testing/ran-'.uniqid());

        $inner = '<script>fetch("http://'.$address.'/"); document.write("'.$marker.'")</script>'
            .'<foreignObject width="10" height="10"><iframe xmlns="http://www.w3.org/1999/xhtml" src="http://'.$address.'/"/></foreignObject>'
            .'<image width="10" height="10" xlink:href="'.$secret.'"/>'
            .'<image width="10" height="10" href="file://'.$secret.'"/>'
            .'<image width="10" height="10" href="http://'.$address.'/x.png"/>'
            .'<image width="10" height="10" href="file:///etc/passwd"/>'
            .'<rect width="10" height="10" fill="url(http://'.$address.'/p.svg#x)" opacity="0"/>';
        $evil = pvSvg('blue', $inner);
        $pattern = pvPattern(['stern.svg' => $evil]);
        stream_set_blocking($server, false);

        pvGenerate($pattern);

        $file = pvMotifFile($pattern, 'stern.svg');
        expect($pattern->thumbnail_status)->toBe(ThumbnailStatus::Ready)
            ->and(Storage::disk(PatternFile::DISK)->get($file->storage_path))->toBe($evil); // stored file untouched
        [$r, $g, $b] = pvCentre(pvRead($file->motifPreviewPath('large')));
        expect($b)->toBeGreaterThan(200)->and($r)->toBeLessThan(60); // blue, not the red secret
        expect(@stream_socket_accept($server, 0))->toBeFalse()
            ->and(file_exists($marker))->toBeFalse();

        fclose($server);
        File::delete($secret);
    });

    it('makes grid and large previews with transparency, and the tile from the first motif', function () {
        $pattern = pvPattern([
            'stern.svg' => '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 10"><rect x="5" y="2" width="10" height="6" fill="#00c000"/></svg>',
            'baum.png' => pvPng('#c00000', 2400, 1200),
        ]);

        pvGenerate($pattern);

        $svg = pvMotifFile($pattern, 'stern.svg');
        $png = pvMotifFile($pattern, 'baum.png');
        $grid = pvRead($svg->motifPreviewPath('grid'));
        $large = pvRead($svg->motifPreviewPath('large'));
        expect([$grid->getImageWidth(), $grid->getImageHeight()])->toBe([400, 200])
            ->and([$large->getImageWidth(), $large->getImageHeight()])->toBe([1600, 800])
            ->and($grid->getImagePixelColor(2, 2)->getColor()['a'])->toBe(0) // transparent corner
            ->and(pvCentre($grid)[1])->toBeGreaterThan(150)
            ->and(pvRead($png->motifPreviewPath('large'))->getImageWidth())->toBe(1600);

        // "baum" comes before "stern": the tile is red, at most 800 pixels.
        expect($pattern->thumbnail_status)->toBe(ThumbnailStatus::Ready);
        $tile = pvRead($pattern->thumbnailPath());
        [$r, $g] = pvCentre($tile);
        expect($r)->toBeGreaterThan(150)->and($g)->toBeLessThan(60)
            ->and($tile->getImageWidth())->toBe(800);
    });

    it('makes the preview of a motif from its PNG when it has both formats', function () {
        $pattern = pvPattern(['stern.svg' => pvSvg('red'), 'stern.png' => pvPng('blue')]);

        pvGenerate($pattern);

        expect(Storage::disk(PatternFile::DISK)->exists(pvMotifFile($pattern, 'stern.png')->motifPreviewPath('grid')))->toBeTrue()
            ->and(Storage::disk(PatternFile::DISK)->exists(pvMotifFile($pattern, 'stern.svg')->motifPreviewPath('grid')))->toBeFalse();
        [$r, , $b] = pvCentre(pvRead($pattern->thumbnailPath()));
        expect($b)->toBeGreaterThan(150)->and($r)->toBeLessThan(60);
    });

    it('fails gracefully for a motif that is not what its name says', function () {
        $pattern = pvPattern([
            'a-kaputt.png' => pvSvg('red'),                 // an SVG named .png
            'b-kaputt.svg' => 'push graphic-context',       // not XML at all
            'c-gut.svg' => pvSvg('blue'),
        ]);

        pvGenerate($pattern);

        $disk = Storage::disk(PatternFile::DISK);
        expect($pattern->thumbnail_status)->toBe(ThumbnailStatus::Failed) // the first motif is broken
            ->and($disk->exists(pvMotifFile($pattern, 'a-kaputt.png')->motifPreviewPath('grid')))->toBeFalse()
            ->and($disk->exists(pvMotifFile($pattern, 'b-kaputt.svg')->motifPreviewPath('grid')))->toBeFalse()
            ->and($disk->exists(pvMotifFile($pattern, 'c-gut.svg')->motifPreviewPath('grid')))->toBeTrue();
    });

    it('keeps a PDF thumbnail in plotting when there is no motif', function () {
        $pattern = pvPattern(['Anleitung.pdf' => null]);

        pvGenerate($pattern);

        expect($pattern->thumbnail_status)->toBe(ThumbnailStatus::Ready)
            ->and(app(ThumbnailGenerator::class)->sourceFor($pattern)->original_name)->toBe('Anleitung.pdf');
    });

    it('removes the previews of motifs that are gone', function () {
        $pattern = pvPattern(['stern.svg' => null, 'mond.svg' => null]);
        pvGenerate($pattern);
        $moon = pvMotifFile($pattern, 'mond.svg');
        $path = $moon->motifPreviewPath('grid');

        app(PatternFileStore::class)->delete($moon);
        pvGenerate($pattern);

        expect(Storage::disk(PatternFile::DISK)->exists($path))->toBeFalse()
            ->and(Storage::disk(PatternFile::DISK)->exists(pvMotifFile($pattern, 'stern.svg')->motifPreviewPath('grid')))->toBeTrue();
    });

    it('renders existing previews again only on request', function () {
        $pattern = pvPattern(['stern.svg' => null]);
        pvGenerate($pattern);
        $path = pvMotifFile($pattern, 'stern.svg')->motifPreviewPath('grid');
        Storage::disk(PatternFile::DISK)->put($path, 'old');

        pvGenerate($pattern);
        expect(Storage::disk(PatternFile::DISK)->get($path))->toBe('old');

        pvGenerate($pattern, fresh: true);
        expect(Storage::disk(PatternFile::DISK)->get($path))->not->toBe('old');
    });
});

describe('queueing', function () {
    it('renders all previews again on patterns:thumbnails', function () {
        Queue::fake();
        $pattern = pvPattern(['stern.svg' => null]);

        $this->artisan('patterns:thumbnails')->assertSuccessful();

        expect($pattern->refresh()->thumbnail_status)->toBe(ThumbnailStatus::Pending);
        Queue::assertPushed(GenerateThumbnail::class, fn (GenerateThumbnail $job) => $job->fresh && $job->pattern->is($pattern));
    });

    it('queues again on edit when a new motif has no preview yet', function () {
        $pattern = pvPattern(['stern.svg' => null]);
        pvGenerate($pattern);
        Queue::fake();

        Livewire::test(EditPattern::class, ['pattern' => $pattern])->call('save');
        Queue::assertNothingPushed();

        app(PatternFileStore::class)->store($pattern, UploadedFile::fake()->createWithContent('mond.svg', pvSvg()), new FileProperties(ContentType::Motif, PaperFormat::A4, false, false));
        Livewire::test(EditPattern::class, ['pattern' => $pattern])->call('save');
        Queue::assertPushed(GenerateThumbnail::class, 1);
    });
});

describe('tile image', function () {
    it('prefers the cover, then a mockup image, then the first motif', function () {
        $pattern = pvPattern(['stern.svg' => null]);
        pvGenerate($pattern);
        $thumbnail = route('patterns.thumbnail', ['pattern' => $pattern, 'v' => $pattern->thumbnail_updated_at->timestamp]);

        $this->get(route('library'))->assertSee($thumbnail, false);

        pvImage($pattern, 'Werkstatt.jpg');      // no image keyword, not the cover
        pvImage($pattern, 'stern_mockup.jpg');
        [$plain, $mockup] = $pattern->images()->orderBy('id')->get()->all();
        $this->get(route('library'))
            ->assertSee(route('images.show', [$mockup, 'tile']), false)
            ->assertDontSee(route('images.show', [$plain, 'tile']), false)
            ->assertDontSee($thumbnail, false);

        $pattern->update(['cover_image_id' => $plain->id]);
        $this->get(route('library'))
            ->assertSee(route('images.show', [$plain, 'tile']), false)
            ->assertDontSee(route('images.show', [$mockup, 'tile']), false);
    });

    it('keeps sewing as it was: no mockup step', function () {
        $pattern = pvPattern(['Anleitung.pdf' => null], Craft::Sewing);
        pvGenerate($pattern);
        pvImage($pattern, 'mockup.jpg');

        $this->get(route('library'))
            ->assertSee(route('patterns.thumbnail', ['pattern' => $pattern, 'v' => $pattern->thumbnail_updated_at->timestamp]), false)
            ->assertDontSee(route('images.show', [$pattern->images()->sole(), 'tile']), false);
    });
});

describe('motif grid', function () {
    it('shows the motifs as a grid of previews that enlarge with one download per format', function () {
        $pattern = pvPattern(['stern.svg' => null, 'stern.png' => null, 'mond.svg' => null, 'Anleitung.pdf' => null]);
        pvGenerate($pattern);
        $starPng = pvMotifFile($pattern, 'stern.png');
        $starSvg = pvMotifFile($pattern, 'stern.svg');
        $version = $pattern->thumbnail_updated_at->timestamp;

        $page = $this->get(route('patterns.show', $pattern))->assertOk();

        $page->assertSee('data-motif-grid', false)
            ->assertSeeInOrder(['data-motif-tile="mond"', 'data-motif-tile="stern"', 'data-motifs'], false)
            ->assertSee('motif-checker', false)
            ->assertSee(route('pattern-files.motif', [$starPng, 'grid', 'v' => $version]), false)
            // The enlarged view: the large preview, and SVG and PNG each as a download.
            ->assertSee((string) Js::from([
                'src' => route('pattern-files.motif', [$starPng, 'large', 'v' => $version]),
                'name' => 'stern',
                'checker' => true,
                'downloads' => [
                    ['href' => route('pattern-files.download', $starPng), 'label' => __('files.download_as', ['format' => 'PNG'])],
                    ['href' => route('pattern-files.download', $starSvg), 'label' => __('files.download_as', ['format' => 'SVG'])],
                ],
            ]), false)
            ->assertDontSee(route('pattern-files.inline', $starSvg), false)
            ->assertDontSee('wire:poll', false);
    });

    it('shows no grid outside plotting', function () {
        $pattern = pvPattern(['Anleitung.pdf' => null], Craft::Sewing);

        $this->get(route('patterns.show', $pattern))->assertOk()->assertDontSee('data-motif-grid', false);
    });

    it('shows a turning gear while the previews are being made and polls, even with a cover', function () {
        Queue::fake();
        $pattern = pvPattern(['stern.svg' => null]);
        pvImage($pattern, 'cover.jpg');
        app(PatternImageStore::class)->assignCoverIfMissing($pattern);
        app(ThumbnailGenerator::class)->queue($pattern);

        Livewire::test(ShowPattern::class, ['pattern' => $pattern->refresh()])
            ->assertSee('data-motif-pending', false)
            ->assertSee(__('files.motif_pending'))
            ->assertSeeHtml('wire:poll');
    });

    it('shows a placeholder for a motif without preview', function () {
        $pattern = pvPattern(['stern.svg' => 'kaputt']);
        pvGenerate($pattern);

        $this->get(route('patterns.show', $pattern))
            ->assertSee('data-motif-placeholder', false)
            ->assertSee(__('files.motif_no_preview'));
    });

    it('serves previews as PNG through the controller and nothing else', function () {
        $pattern = pvPattern(['stern.svg' => null]);
        pvGenerate($pattern);
        $file = pvMotifFile($pattern, 'stern.svg');

        $this->get(route('pattern-files.motif', [$file, 'grid']))
            ->assertOk()
            ->assertHeader('Content-Type', 'image/png')
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('Content-Security-Policy', 'sandbox');
        $this->get(route('pattern-files.motif', [$file, 'original']))->assertNotFound();

        $other = pvPattern(['mond.svg' => null]); // never generated
        $this->get(route('pattern-files.motif', [pvMotifFile($other, 'mond.svg'), 'grid']))->assertNotFound();
    });
});
