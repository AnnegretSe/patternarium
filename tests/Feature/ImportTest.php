<?php

use App\Enums\ContentType;
use App\Enums\Craft;
use App\Enums\PaperFormat;
use App\Files\FileProperties;
use App\Files\PatternFileStore;
use App\Import\ImportEdits;
use App\Import\Importer;
use App\Import\ImportPlanner;
use App\Import\ImportStaging;
use App\Jobs\GenerateThumbnail;
use App\Livewire\ImportFolder;
use App\Models\Category;
use App\Models\InboxFile;
use App\Models\Manufacturer;
use App\Models\Pattern;
use App\Models\PatternFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Support\DummyPdf;

/**
 * Puts files into a new staging area. A value is a PDF title (distinct titles give
 * distinct files), or 'IMAGE' for a small JPEG, or any other string as raw content.
 *
 * @param  array<string, string>  $files  relative path => content
 */
function stage(array $files): string
{
    $staging = app(ImportStaging::class);
    $id = $staging->start();
    foreach ($files as $path => $content) {
        if ($content === 'IMAGE') {
            $image = new Imagick;
            $image->newImage(20, 20, new ImagickPixel('blue'));
            $image->setImageFormat('jpeg');
            $content = $image->getImageBlob();
        } elseif (str_ends_with(strtolower($path), '.pdf')) {
            $content = DummyPdf::make($content);
        }
        Storage::disk(ImportStaging::DISK)->put("{$id}/files/{$path}", $content);
    }

    return $id;
}

function plan(array $files, Craft $craft = Craft::Sewing): array
{
    return app(ImportPlanner::class)->plan(stage($files), $craft);
}

/** The plan as "kind:label" lines with indentation, easy to compare. */
function outline(array $plan): array
{
    $lines = [];
    $walk = function (array $nodes, int $depth) use (&$walk, &$lines) {
        foreach ($nodes as $node) {
            $label = match ($node['kind']) {
                'root' => $node['name'].' ['.$node['craft'].']',
                'category' => $node['name'].($node['existing_id'] ? ' (existing)' : '').($node['uncertain'] ? ' (uncertain)' : ''),
                'pattern' => $node['title'].' ('.count($node['files']).' files, '.count($node['images']).' images)'.($node['duplicate'] ? ' (duplicate)' : ''),
                'skipped' => $node['name'].' ('.$node['reason'].')',
            };
            $lines[] = str_repeat('  ', $depth).$node['kind'].': '.$label;
            $walk($node['children'] ?? [], $depth + 1);
        }
    };
    $walk($plan['roots'], 0);
    foreach ($plan['inbox'] as $file) {
        $lines[] = 'inbox: '.$file['name'];
    }

    return $lines;
}

describe('the decision tree', function () {
    it('makes the root no category, folders with subfolders categories and keyword folders patterns', function () {
        $plan = plan([
            'Schnittmuster/Damen/Oberteile/Bluse Frieda/Frieda Anleitung.pdf' => 'a1',
            'Schnittmuster/Damen/Oberteile/Bluse Frieda/Frieda A0.pdf' => 'a2',
            'Schnittmuster/Damen/Oberteile/Shirt Lotte.pdf' => 'l',
        ]);

        expect(outline($plan))->toBe([
            'root: Schnittmuster [sewing]',
            '  category: Damen (existing)',
            '    category: Oberteile (existing)',
            '      pattern: Bluse Frieda (2 files, 0 images)',
            '      pattern: Shirt Lotte (1 files, 0 images)',
        ]);
    });

    it('reuses existing categories by name, in both languages and through synonyms', function () {
        $women = Category::where(['craft' => 'sewing', 'key' => 'women'])->sole();
        $tops = Category::where(['craft' => 'sewing', 'parent_id' => $women->id, 'name_en' => 'Tops'])->sole();

        $plan = plan(['Root/Damen/tops/Sub/x.pdf' => 'x', 'Root/Women/Neu/Sub/y.pdf' => 'y']);

        $damen = $plan['roots'][0]['children'][0];
        expect($damen['existing_id'])->toBe($women->id)
            ->and($damen['children'][0]['existing_id'])->toBe($tops->id)
            ->and($plan['roots'][0]['children'][1]['existing_id'])->toBe($women->id)
            ->and($plan['roots'][0]['children'][1]['children'][0]['existing_id'])->toBeNull();
    });

    it('reuses existing categories through English synonyms, apostrophes ignored', function (string $folder, string $key) {
        $plan = plan(["Root/{$folder}/Sub/x.pdf" => 'x']);

        expect($plan['roots'][0]['children'][0]['existing_id'])
            ->toBe(Category::where(['craft' => 'sewing', 'parent_id' => null, 'key' => $key])->sole()->id);
    })->with([
        ['Ladies', 'women'],
        ["Women's", 'women'],
        ['Women’s', 'women'],
        ['Woman', 'women'],
        ["Men's", 'men'],
        ['Mens', 'men'],
        ["Children's", 'kids'],
        ['Child', 'kids'],
    ]);

    it('maps synonyms below a category too', function (string $folder, string $key) {
        $plan = plan(["Root/Women/{$folder}/Sub/x.pdf" => 'x']);
        $women = Category::where(['craft' => 'sewing', 'key' => 'women'])->sole();

        expect($plan['roots'][0]['children'][0]['children'][0]['existing_id'])
            ->toBe(Category::where(['craft' => 'sewing', 'parent_id' => $women->id, 'key' => "women.{$key}"])->sole()->id);
    })->with([
        ['Pants', 'trousers'],
        ['Jackets', 'jackets_coats'],
        ['Mäntel', 'jackets_coats'],
    ]);

    it('takes a pattern folder from an image as well', function () {
        expect(outline(plan([
            'Root/Kat/Mütze/Mütze.pdf' => 'm',
            'Root/Kat/Mütze/foto.jpg' => 'IMAGE',
            'Root/Kat/Other/x.pdf' => 'x',
        ])))->toContain('    pattern: Mütze (1 files, 1 images)');
    });

    it('marks a folder without subfolders and keywords as an uncertain category of single PDFs', function () {
        expect(outline(plan([
            'Root/Kat/Shirts/Lotte.pdf' => 'l',
            'Root/Kat/Shirts/Mila.pdf' => 'm',
            'Root/Kat/Other/Sub/x.pdf' => 'x',
        ])))->toContain(
            '    category: Shirts (uncertain)',
            '      pattern: Lotte (1 files, 0 images)',
            '      pattern: Mila (1 files, 0 images)',
        );
    });

    it('assigns craft folders directly under the root to their library', function () {
        $plan = plan([
            'Root/Stricken/Socken/Socke Anleitung.pdf' => 's',
            'Root/Häkeln/Amigurumi.pdf' => 'a',
            'Root/Hosen/Sub/h.pdf' => 'h',
        ]);

        expect(outline($plan))->toBe([
            'root: Root [sewing]',
            '  root: Häkeln [crochet]',
            '    pattern: Amigurumi (1 files, 0 images)',
            '  category: Hosen',
            '    category: Sub (uncertain)',
            '      pattern: h (1 files, 0 images)',
            '  root: Stricken [knitting]',
            '    pattern: Socken (1 files, 0 images)',
        ]);
    });

    it('turns a single pattern folder that is dropped on its own into one pattern', function () {
        expect(outline(plan([
            'Mantel Wilma/Wilma Naehanleitung.pdf' => 'n1',
            'Mantel Wilma/A0-Wilma Oberstoff.pdf' => 'n2',
        ])))->toBe(['pattern: Mantel Wilma (2 files, 0 images)']);
    });

    it('sends loose files to the inbox', function () {
        expect(outline(plan(['lose.pdf' => 'l', 'Root/Sub/x.pdf' => 'x'])))->toContain('inbox: lose.pdf');
    });

    it('skips unsupported files, images outside patterns and system files', function () {
        $lines = outline(plan([
            'Root/Kat/Sub/x.pdf' => 'x',
            'Root/Kat/plotter.svg' => '<svg/>',
            'Root/Kat/foto.jpg' => 'IMAGE',
            'Root/Kat/.DS_Store' => '',
            'Root/Kat/Thumbs.db' => '',
        ]));

        expect($lines)->toContain('    skipped: plotter.svg (unsupported)', '    skipped: foto.jpg (image_outside_pattern)')
            ->and(implode("\n", $lines))->not->toContain('DS_Store')->not->toContain('Thumbs');
    });

    it('sets file properties by the filename rules and prefers a cover image', function () {
        $pattern = plan([
            'Mantel/Mantel Naehanleitung.pdf' => '1',
            'Mantel/A0-Mantel Oberstoff ebenen.pdf' => '2',
            'Mantel/a.jpg' => 'IMAGE',
            'Mantel/Cover.jpg' => 'IMAGE',
        ])['roots'][0];

        $files = collect($pattern['files'])->keyBy('name');
        expect($files['Mantel Naehanleitung.pdf']['content_type'])->toBe('instructions')
            ->and($files['A0-Mantel Oberstoff ebenen.pdf'])->toMatchArray(['content_type' => 'pattern_sheet', 'paper_format' => 'a0', 'has_layers' => true, 'guessed' => false])
            ->and($pattern['images'][$pattern['cover']]['name'])->toBe('Cover.jpg');
    });
});

describe('duplicates', function () {
    it('marks files that exist in a pattern and skips a pattern made only of them', function () {
        $existing = Pattern::factory()->create(['title' => 'Frieda']);
        app(PatternFileStore::class)->store($existing, DummyPdf::upload('a.pdf', title: 'same'), new FileProperties(ContentType::Combined, PaperFormat::A4, false, false));

        $plan = plan([
            'Root/Kat/Sub/Frieda.pdf' => 'same',
            'Root/Kat/Mantel/Mantel Anleitung.pdf' => 'same',
            'Root/Kat/Mantel/Mantel A0.pdf' => 'new',
        ]);

        expect(outline($plan))->toContain('      skipped: Frieda.pdf (duplicate)', '    pattern: Mantel (2 files, 0 images)');
        $mantel = $plan['roots'][0]['children'][0]['children'][0];
        expect($mantel['files'][1]['duplicate_of'])->toBe(['id' => $existing->id, 'title' => 'Frieda', 'path' => null])
            ->and($mantel['files'][0]['duplicate_of'])->toBeNull()
            ->and($plan['roots'][0]['children'][0]['children'][1]['children'][0]['duplicate_of']['id'])->toBe($existing->id);
    });

    it('marks the second copy of a file within the import', function () {
        expect(outline(plan([
            'Root/Kat/Sub/a.pdf' => 'same',
            'Root/Kat/Sub/b.pdf' => 'same',
        ])))->toContain('      pattern: a (1 files, 0 images)', '      skipped: b.pdf (duplicate)');
    });

    it('skips a pattern folder whose files all exist already', function () {
        $existing = Pattern::factory()->create();
        app(PatternFileStore::class)->store($existing, DummyPdf::upload('a.pdf', title: 'same'), new FileProperties(ContentType::Combined, PaperFormat::A4, false, false));

        expect(outline(plan(['Mantel/Mantel Anleitung.pdf' => 'same'])))->toBe(['pattern: Mantel (1 files, 0 images) (duplicate)']);
    });
});

describe('taking over', function () {
    it('creates categories, patterns, files and images, queues thumbnails and deletes the staging', function () {
        Queue::fake();
        $id = stage([
            'Root/Damen/Oberteile/Bluse Frieda/Frieda Anleitung.pdf' => 'a1',
            'Root/Damen/Oberteile/Bluse Frieda/Cover.jpg' => 'IMAGE',
            'Root/Damen/Neue Kategorie/Sub/Shirt.pdf' => 's',
            'Root/Stricken/Socke.pdf' => 'k',
            'Root/Kat/plotter.svg' => '<svg/>',
            'lose.pdf' => 'l',
        ]);
        $plan = app(ImportPlanner::class)->plan($id, Craft::Sewing);

        $result = app(Importer::class)->run($id, $plan);

        expect(Pattern::orderBy('title')->pluck('title')->all())->toBe(['Bluse Frieda', 'Shirt', 'Socke']);
        expect($result)->toMatchArray(['patterns' => 3, 'categories' => 2, 'files' => 3, 'images' => 1, 'skipped' => 1, 'inbox' => 1]);

        $frieda = Pattern::firstWhere('title', 'Bluse Frieda');
        $tops = Category::where(['craft' => 'sewing', 'name_de' => 'Oberteile'])->whereHas('parent', fn ($q) => $q->where('key', 'women'))->sole();
        expect($frieda->categories->pluck('id')->all())->toBe([$tops->id])
            ->and($frieda->files()->sole()->content_type)->toBe(ContentType::Instructions)
            ->and($frieda->coverImage)->not->toBeNull()
            ->and(Pattern::firstWhere('title', 'Socke')->craft)->toBe(Craft::Knitting)
            ->and(Pattern::firstWhere('title', 'Socke')->categories)->toBeEmpty()
            ->and(Category::where('name_de', 'Neue Kategorie')->sole()->parent->key)->toBe('women')
            ->and(Pattern::firstWhere('title', 'Shirt')->categories->sole()->name_de)->toBe('Sub')
            ->and(InboxFile::sole()->original_name)->toBe('lose.pdf')
            ->and($frieda->hints()->pluck('rule')->all())->toContain('missing_manufacturer');
        foreach (PatternFile::all() as $file) {
            Storage::disk(PatternFile::DISK)->assertExists($file->storage_path);
        }
        Queue::assertPushed(GenerateThumbnail::class, 3);
        Storage::disk(ImportStaging::DISK)->assertMissing($id);
    });

    it('does not import duplicates', function () {
        $existing = Pattern::factory()->create();
        app(PatternFileStore::class)->store($existing, DummyPdf::upload('a.pdf', title: 'same'), new FileProperties(ContentType::Combined, PaperFormat::A4, false, false));
        $id = stage(['Root/Kat/Sub/Copy.pdf' => 'same', 'Mantel/Mantel Anleitung.pdf' => 'same', 'Mantel/Mantel A0.pdf' => 'new']);

        app(Importer::class)->run($id, app(ImportPlanner::class)->plan($id, Craft::Sewing));

        expect(Pattern::where('title', 'Copy')->exists())->toBeFalse()
            ->and(Pattern::firstWhere('title', 'Mantel')->files()->pluck('original_name')->all())->toBe(['Mantel A0.pdf']);
    });

    it('leaves nothing behind when something fails', function () {
        $id = stage(['Root/Kat/Sub/a.pdf' => 'a']);
        $plan = app(ImportPlanner::class)->plan($id, Craft::Sewing);
        Storage::disk(ImportStaging::DISK)->delete("{$id}/files/Root/Kat/Sub/a.pdf");

        expect(fn () => app(Importer::class)->run($id, $plan))->toThrow(Exception::class);
        expect(Pattern::count())->toBe(0)->and(Category::where('name_de', 'Kat')->exists())->toBeFalse()
            ->and(Storage::disk(PatternFile::DISK)->allFiles())->toBe([]);
    });
});

describe('staging uploads', function () {
    it('completes a chunked upload into the staging area under its relative path', function () {
        $id = app(ImportStaging::class)->start();
        $bytes = DummyPdf::make('x');

        $upload = $this->postJson(route('uploads.store'), ['name' => 'x.pdf', 'size' => strlen($bytes)])->json('id');
        $this->call('POST', route('uploads.chunks', $upload), [], [], [], ['HTTP_X_UPLOAD_OFFSET' => '0', 'CONTENT_TYPE' => 'application/octet-stream'], $bytes)->assertOk();
        $this->postJson(route('uploads.complete', $upload), ['staging' => $id, 'path' => 'Root/Damen/x.pdf'])
            ->assertOk()
            ->assertJson(['sha256' => hash('sha256', $bytes)]);

        expect(Storage::disk(ImportStaging::DISK)->get("{$id}/files/Root/Damen/x.pdf"))->toBe($bytes);
    });

    it('refuses paths that leave the staging area and unknown staging areas', function (string $path, bool $known) {
        $id = $known ? app(ImportStaging::class)->start() : '00000000-0000-4000-8000-000000000000';
        $upload = $this->postJson(route('uploads.store'), ['name' => 'x.pdf', 'size' => 1])->json('id');
        $this->call('POST', route('uploads.chunks', $upload), [], [], [], ['HTTP_X_UPLOAD_OFFSET' => '0', 'CONTENT_TYPE' => 'application/octet-stream'], 'x');

        $this->postJson(route('uploads.complete', $upload), ['staging' => $id, 'path' => $path])->assertStatus($known ? 422 : 404);
    })->with([
        'parent' => ['../../evil.pdf', true],
        'absolute' => ['/etc/x.pdf', true],
        'unknown staging' => ['Root/x.pdf', false],
    ]);
});

describe('the import page', function () {
    it('is reachable from the plus menu', function () {
        $this->get(route('import'))->assertOk()->assertSee(__('import.title'))->assertSeeHtml('webkitdirectory');
    });

    it('needs a library before uploading', function () {
        Livewire::test(ImportFolder::class)->set('craft', '')->call('startStaging')->assertHasErrors('craft');
    });

    it('stages, previews, and takes over', function () {
        Queue::fake();
        $component = Livewire::test(ImportFolder::class)->set('craft', 'sewing')->call('startStaging');
        $id = $component->get('staging');
        foreach (['Root/Damen/Bluse Frieda/Frieda Anleitung.pdf' => 'a', 'Root/Damen/plotter.dxf' => 'x'] as $path => $content) {
            Storage::disk(ImportStaging::DISK)->put("{$id}/files/{$path}", str_ends_with($path, '.pdf') ? DummyPdf::make($content) : $content);
        }

        $component->call('stagingComplete')
            ->assertSee('Bluse Frieda')
            ->assertSee('plotter.dxf')
            ->assertSee(__('import.preview.unsupported'))
            ->call('import')
            ->assertRedirect(route('library'));

        expect(Pattern::sole()->title)->toBe('Bluse Frieda');
        Storage::disk(ImportStaging::DISK)->assertMissing($id);
    });

    it('discards the staging on cancel', function () {
        $component = Livewire::test(ImportFolder::class)->set('craft', 'sewing')->call('startStaging');
        $id = $component->get('staging');
        Storage::disk(ImportStaging::DISK)->put("{$id}/files/Root/x.pdf", DummyPdf::make('x'));

        $component->call('stagingComplete')->call('cancel')->assertSet('staging', null)->assertSet('plan', null);

        Storage::disk(ImportStaging::DISK)->assertMissing($id);
        expect(Pattern::count())->toBe(0);
    });
});

/** The id of the plan node (or file) with this title or name. */
function nodeId(array $plan, string $label): string
{
    $found = null;
    $walk = function (array $nodes) use (&$walk, &$found, $label) {
        foreach ($nodes as $node) {
            if (($node['title'] ?? $node['name'] ?? null) === $label) {
                $found ??= $node['id'];
            }
            foreach ([...($node['files'] ?? []), ...($node['images'] ?? [])] as $entry) {
                if ($entry['name'] === $label) {
                    $found ??= $entry['id'];
                }
            }
            $walk($node['children'] ?? []);
        }
    };
    $walk($plan['roots']);

    return $found ?? throw new RuntimeException("No node {$label}");
}

/** A preview component with these files staged and planned. */
function preview(array $files, string $craft = 'sewing'): Testable
{
    $component = Livewire::test(ImportFolder::class)->set('craft', $craft)->call('startStaging');
    $id = $component->get('staging');
    foreach ($files as $path => $content) {
        Storage::disk(ImportStaging::DISK)->put("{$id}/files/{$path}", $content === 'IMAGE' ? 'x' : DummyPdf::make($content));
    }

    return $component->call('stagingComplete');
}

describe('switching folders', function () {
    it('turns an uncertain folder into a pattern and a pattern folder into single PDFs', function () {
        $id = stage([
            'Root/Kat/Shirts/Lotte.pdf' => 'l',
            'Root/Kat/Shirts/Mila.pdf' => 'm',
            'Root/Kat/Mantel/Mantel Anleitung.pdf' => 'a',
            'Root/Kat/Mantel/Mantel A0.pdf' => 'b',
        ]);

        $plan = app(ImportPlanner::class)->plan($id, Craft::Sewing, ['Root/Kat/Shirts' => 'pattern', 'Root/Kat/Mantel' => 'category']);

        expect(outline($plan))->toBe([
            'root: Root [sewing]',
            '  category: Kat',
            '    category: Mantel',
            '      pattern: Mantel A0 (1 files, 0 images)',
            '      pattern: Mantel Anleitung (1 files, 0 images)',
            '    pattern: Shirts (2 files, 0 images)',
        ]);
    });

    it('offers the switch only for folders without subfolders and keeps others categories', function () {
        $id = stage(['Root/Kat/Sub/x.pdf' => 'x', 'Root/Kat/y.pdf' => 'y']);

        $plan = app(ImportPlanner::class)->plan($id, Craft::Sewing, ['Root/Kat' => 'pattern']);

        expect(outline($plan))->toContain('  category: Kat', '    category: Sub (uncertain)')
            ->and($plan['roots'][0]['children'][0]['toggle'])->toBeFalse()
            ->and($plan['roots'][0]['children'][0]['children'][0]['toggle'])->toBeTrue();
    });

    it('recomputes the preview at once and keeps corrections made by hand', function () {
        $component = preview([
            'Root/Kat/Shirts/Lotte.pdf' => 'l',
            'Root/Kat/Shirts/Mila.pdf' => 'm',
            'Root/Kat/Other/x.pdf' => 'x',
        ]);
        $plan = $component->get('plan');
        $lotte = nodeId($plan, 'Lotte.pdf');
        expect($component->get('edits')[$lotte]['content_type'])->toBe('combined');

        $component->set("edits.{$lotte}.paper_format", 'a0')
            ->call('toggle', nodeId($plan, 'Shirts'))
            ->assertSee(__('import.preview.make_category'));

        $plan = $component->get('plan');
        $shirts = nodeId($plan, 'Shirts');
        expect(outline($plan))->toContain('    pattern: Shirts (2 files, 0 images)')
            // the suggestion follows the new plan; the format set by hand stays
            ->and($component->get('edits')[$lotte])->toMatchArray(['paper_format' => 'a0', 'content_type' => 'pattern_sheet'])
            ->and($component->get('edits')[$shirts]['title'])->toBe('Shirts');
    });
});

describe('correcting the preview', function () {
    it('takes over titles, manufacturers and file properties changed in the table', function () {
        Queue::fake();
        Manufacturer::create(['name' => 'nadelwerk']);
        $component = preview([
            'Root/Kat/Sub/12345.pdf' => 'a',
            'Root/Kat/Mantel/Mantel Anleitung.pdf' => 'b',
            'Root/Kat/Mantel/Mantel A0.pdf' => 'c',
        ]);
        $plan = $component->get('plan');

        $component->set('edits.'.nodeId($plan, '12345').'.title', 'Bluse Lotte')
            ->set('edits.'.nodeId($plan, '12345').'.manufacturer', 'NADELWERK')
            ->set('edits.'.nodeId($plan, 'Mantel').'.manufacturer', 'Neu & Co')
            ->set('edits.'.nodeId($plan, 'Mantel A0.pdf').'.has_layers', true)
            ->set('edits.'.nodeId($plan, '12345.pdf').'.content_type', 'instructions')
            ->call('import')
            ->assertHasNoErrors();

        $lotte = Pattern::firstWhere('title', 'Bluse Lotte');
        expect($lotte->manufacturer->name)->toBe('nadelwerk')
            ->and($lotte->files->sole())->content_type->toBe(ContentType::Instructions)->guessed->toBeFalse()
            ->and(Pattern::firstWhere('title', 'Mantel')->manufacturer->name)->toBe('Neu & Co')
            ->and(PatternFile::firstWhere('original_name', 'Mantel A0.pdf')->has_layers)->toBeTrue()
            ->and(Manufacturer::count())->toBe(2);
    });

    it('needs a title', function () {
        $component = preview(['Root/Kat/Sub/a.pdf' => 'a']);
        $id = nodeId($component->get('plan'), 'a');

        $component->set("edits.{$id}.title", '  ')->assertHasErrors("edits.{$id}.title")
            ->call('import')->assertHasErrors("edits.{$id}.title");
        expect(Pattern::count())->toBe(0);
    });

    it('sets the manufacturer for chosen patterns and every pattern in a chosen folder', function () {
        $component = preview([
            'Root/Nadelwerk/Shirts/Lotte.pdf' => 'l',
            'Root/Nadelwerk/Hosen/Mila.pdf' => 'm',
            'Root/Andere/Sub/Einzeln.pdf' => 'e',
            'Root/Andere/Sub/Ohne.pdf' => 'o',
        ]);
        $plan = $component->get('plan');

        $component->set('selected', [nodeId($plan, 'Nadelwerk'), nodeId($plan, 'Einzeln')])
            ->set('bulkManufacturer', ' nadelwerk ')
            ->call('applyManufacturer')
            ->assertSet('selected', [])
            ->assertSet('bulkManufacturer', '');

        $edits = $component->get('edits');
        expect($edits[nodeId($plan, 'Lotte')]['manufacturer'])->toBe('nadelwerk')
            ->and($edits[nodeId($plan, 'Mila')]['manufacturer'])->toBe('nadelwerk')
            ->and($edits[nodeId($plan, 'Einzeln')]['manufacturer'])->toBe('nadelwerk')
            ->and($edits[nodeId($plan, 'Ohne')]['manufacturer'])->toBe('');
    });
});

describe('leaving out and the inbox', function () {
    it('leaves out deselected rows and everything below a deselected folder', function () {
        Queue::fake();
        $id = stage([
            'Root/Kat/Sub/a.pdf' => 'a',
            'Root/Kat/Sub/b.pdf' => 'b',
            'Root/Weg/Sub/c.pdf' => 'c',
            'Root/Kat/Mantel/Mantel Anleitung.pdf' => 'm1',
            'Root/Kat/Mantel/Mantel A0.pdf' => 'm2',
        ]);
        $plan = app(ImportPlanner::class)->plan($id, Craft::Sewing);
        $edits = ImportEdits::defaults($plan);
        $edits[nodeId($plan, 'b')]['action'] = 'skip';
        $edits[nodeId($plan, 'Weg')]['action'] = 'skip';
        $edits[nodeId($plan, 'Mantel A0.pdf')]['action'] = 'skip';

        $result = app(Importer::class)->run($id, $plan, $edits);

        expect(Pattern::orderBy('title')->pluck('title')->all())->toBe(['Mantel', 'a'])
            ->and(Pattern::firstWhere('title', 'Mantel')->files->pluck('original_name')->all())->toBe(['Mantel Anleitung.pdf'])
            ->and(Category::where('name_de', 'Weg')->exists())->toBeFalse()
            ->and($result)->toMatchArray(['patterns' => 2, 'skipped' => 3]);
    });

    it('puts patterns, single files and whole folders into the inbox instead', function () {
        Queue::fake();
        $id = stage([
            'Root/Kat/Sub/a.pdf' => 'a',
            'Root/Kat/Sub/b.pdf' => 'b',
            'Root/Eingang/Sub/c.pdf' => 'c',
            'Root/Kat/Mantel/Mantel Anleitung.pdf' => 'm1',
            'Root/Kat/Mantel/Mantel A0.pdf' => 'm2',
            'Root/Kat/Mantel/Cover.jpg' => 'IMAGE',
        ]);
        $plan = app(ImportPlanner::class)->plan($id, Craft::Sewing);
        $edits = ImportEdits::defaults($plan);
        $edits[nodeId($plan, 'b')]['action'] = 'inbox';
        $edits[nodeId($plan, 'Eingang')]['action'] = 'inbox';
        $edits[nodeId($plan, 'Mantel A0.pdf')]['action'] = 'inbox';

        $result = app(Importer::class)->run($id, $plan, $edits);

        expect(Pattern::orderBy('title')->pluck('title')->all())->toBe(['Mantel', 'a'])
            ->and(Pattern::firstWhere('title', 'Mantel')->coverImage)->not->toBeNull()
            ->and(InboxFile::orderBy('original_name')->pluck('original_name')->all())->toBe(['Mantel A0.pdf', 'b.pdf', 'c.pdf'])
            ->and(Category::where('name_de', 'Eingang')->exists())->toBeFalse()
            ->and($result['inbox'])->toBe(3);
        foreach (InboxFile::all() as $file) {
            Storage::disk(InboxFile::DISK)->assertExists($file->storage_path);
        }
    });

    it('leaves out a pattern with nothing left to take over', function () {
        $id = stage(['Root/Kat/Mantel/Mantel Anleitung.pdf' => 'm1', 'Root/Kat/Mantel/Mantel A0.pdf' => 'm2']);
        $plan = app(ImportPlanner::class)->plan($id, Craft::Sewing);
        $edits = ImportEdits::defaults($plan);
        $edits[nodeId($plan, 'Mantel A0.pdf')]['action'] = 'skip';
        $edits[nodeId($plan, 'Mantel Anleitung.pdf')]['action'] = 'inbox';

        app(Importer::class)->run($id, $plan, $edits);

        expect(Pattern::count())->toBe(0)->and(Category::where('name_de', 'Kat')->exists())->toBeFalse()
            ->and(InboxFile::sole()->original_name)->toBe('Mantel Anleitung.pdf');
    });

    it('shows the result of the choices in the preview', function () {
        $component = preview(['Root/Kat/Sub/a.pdf' => 'a', 'Root/Kat/Sub/b.pdf' => 'b']);
        $plan = $component->get('plan');

        $component->set('edits.'.nodeId($plan, 'Sub').'.action', 'inbox')
            ->assertSeeHtml('data-action="inbox"')
            ->assertSee(trans_choice('import.totals.patterns', 0))
            ->assertSee(trans_choice('import.totals.inbox', 2))
            ->assertSee(__('import.preview.follows_parent'));
    });
});

describe('hints in the preview', function () {
    it('marks rows with the rules of "Nacharbeiten" and follows the corrections', function () {
        $component = preview(['Root/12345.pdf' => 'a']);
        $id = nodeId($component->get('plan'), '12345');

        expect(hintsOf($component, $id))->toBe(['cryptic_title', 'missing_manufacturer', 'missing_cover', 'guessed_file_properties', 'no_category']);

        $component->set("edits.{$id}.title", 'Bluse Lotte')->set("edits.{$id}.manufacturer", 'nadelwerk');

        expect(hintsOf($component, $id))->toBe(['missing_cover', 'guessed_file_properties', 'no_category']);
    });

    it('finds a possible duplicate by title and manufacturer', function () {
        $existing = Pattern::factory()->create(['title' => 'Bluse Lotte', 'manufacturer_id' => Manufacturer::create(['name' => 'nadelwerk'])->id]);
        $component = preview(['Root/Kat/Sub/Bluse Lotte.pdf' => 'a']);
        $id = nodeId($component->get('plan'), 'Bluse Lotte');

        expect(hintsOf($component, $id))->not->toContain('possible_duplicate');
        $component->set("edits.{$id}.manufacturer", 'Nadelwerk')
            ->assertSeeHtml(route('patterns.show', $existing));
        expect(hintsOf($component, $id))->toContain('possible_duplicate');
    });

    it('never blocks taking over', function () {
        Queue::fake();
        preview(['Root/12345.pdf' => 'a'])->call('import')->assertHasNoErrors()->assertRedirect(route('library'));

        expect(Pattern::sole()->hints()->pluck('rule')->all())->toContain('cryptic_title');
    });
});

/** The hint rules shown in the preview row of a pattern. */
function hintsOf(Testable $component, string $id): array
{
    $html = $component->html();
    preg_match('/wire:key="row-'.$id.'".*?<\/tr>/s', $html, $row);
    preg_match_all('/data-hint="([a-z_]+)"/', $row[0] ?? '', $rules);

    return $rules[1];
}
