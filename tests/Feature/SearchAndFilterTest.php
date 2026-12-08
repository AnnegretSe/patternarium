<?php

use App\Enums\ContentType;
use App\Enums\Craft;
use App\Enums\PaperFormat;
use App\Livewire\Library;
use App\Models\Category;
use App\Models\Manufacturer;
use App\Models\Pattern;
use App\Models\Tag;
use App\Support\SelectedLibrary;
use Livewire\Livewire;

function sewingPattern(string $title, array $files = [], ?string $manufacturer = null, array $tags = []): Pattern
{
    $pattern = Pattern::factory()->create([
        'craft' => Craft::Sewing,
        'title' => $title,
        'manufacturer_id' => $manufacturer ? Manufacturer::findOrCreateByName($manufacturer)->id : null,
    ]);
    foreach ($files as $i => [$format, $layers]) {
        $pattern->files()->create([
            'storage_path' => "{$pattern->id}/files/{$i}.pdf",
            'original_name' => "{$i}.pdf",
            'content_type' => ContentType::PatternSheet,
            'paper_format' => $format,
            'has_layers' => $layers,
            'size_bytes' => 1,
            'checksum_sha256' => str_repeat('0', 64),
            'guessed' => false,
        ]);
    }
    foreach ($tags as $tag) {
        $pattern->tags()->attach(Tag::findOrCreateByName($tag));
    }

    return $pattern;
}

function library(array $query = [], string $craft = 'sewing')
{
    return Livewire::withCookie(SelectedLibrary::COOKIE, $craft)->withQueryParams($query)->test(Library::class);
}

describe('search', function () {
    beforeEach(function () {
        sewingPattern('Ärmelschoner Lotte', manufacturer: 'Studio Straße');
        sewingPattern('Bluse Frieda', manufacturer: 'nadelwerk', tags: ['Bubikragen']);
        sewingPattern('Mantel Wilma', tags: ['Webware']);
    });

    it('finds by title, manufacturer and tag', function (string $q, array $found) {
        $all = ['Ärmelschoner Lotte', 'Bluse Frieda', 'Mantel Wilma'];

        library(['q' => $q])->assertSee($found)->assertDontSee(array_values(array_diff($all, $found)));
    })->with([
        'title' => ['frieda', ['Bluse Frieda']],
        'umlaut, any case' => ['ÄRMEL', ['Ärmelschoner Lotte']],
        'manufacturer' => ['NADEL', ['Bluse Frieda']],
        'ß and ss' => ['strasse', ['Ärmelschoner Lotte']],
        'tag in German' => ['bubi', ['Bluse Frieda']],
        'tag in English' => ['woven', ['Mantel Wilma']],
        'all words must match' => ['mantel webware', ['Mantel Wilma']],
        'words across fields' => ['bluse nadelwerk', ['Bluse Frieda']],
    ]);

    it('treats wildcards literally and ignores blank input', function () {
        library(['q' => '%'])->assertDontSee(['Bluse Frieda', 'Mantel Wilma']);
        library(['q' => '   '])->assertSee(['Bluse Frieda', 'Mantel Wilma']);
    });

    it('updates while typing and keeps the term in the URL', function () {
        library()->set('q', 'wilma')->assertSee('Mantel Wilma')->assertDontSee('Bluse Frieda');
    });

    it('can be focused with the slash key', function () {
        library()->assertSeeHtml('x-on:keydown.slash.window');
    });

    it('respects the selected library', function () {
        Pattern::factory()->create(['craft' => Craft::Knitting, 'title' => 'Mantel gestrickt']);

        library(['q' => 'mantel'])->assertSee('Mantel Wilma')->assertDontSee('Mantel gestrickt');
        library(['q' => 'mantel'], 'all')->assertSee(['Mantel Wilma', 'Mantel gestrickt']);
    });
});

describe('filters', function () {
    beforeEach(function () {
        sewingPattern('Alpha', [[PaperFormat::A0, true], [PaperFormat::A4, false]], 'nadelwerk', ['Unisex']);
        sewingPattern('Beta', [[PaperFormat::Projector, false]], 'nadelwerk');
        sewingPattern('Gamma', [[PaperFormat::A4, false]], 'Fadenmaß', ['Unisex']);
    });

    it('filters by manufacturer', function () {
        $id = Manufacturer::firstWhere('name', 'nadelwerk')->id;

        library(['manufacturer' => $id])->assertSee(['Alpha', 'Beta'])->assertDontSee('Gamma');
    });

    it('filters by format and layers when sewing', function () {
        library(['format' => 'projector'])->assertSee('Beta')->assertDontSee(['Alpha', 'Gamma']);
        library(['format' => 'a4'])->assertSee(['Alpha', 'Gamma'])->assertDontSee('Beta');
        library(['layers' => '1'])->assertSee('Alpha')->assertDontSee(['Beta', 'Gamma']);
    });

    it('combines all filters', function () {
        $tops = Category::where('craft', Craft::Sewing)->where('key', 'women.tops')->sole();
        Pattern::whereIn('title', ['Alpha', 'Gamma'])->get()->each(fn (Pattern $p) => $p->categories()->attach($tops));

        library([
            'q' => 'a',
            'category' => $tops->id,
            'tag' => Tag::findByName('Unisex')->id,
            'manufacturer' => Manufacturer::firstWhere('name', 'nadelwerk')->id,
            'format' => 'a0',
            'layers' => '1',
        ])->assertSee('Alpha')->assertDontSee(['Beta', 'Gamma']);
    });

    it('shows format and layers only when sewing and ignores them elsewhere', function () {
        library()->assertSee(__('library.filters.format'))->assertSee(__('library.filters.layers'));

        Pattern::factory()->create(['craft' => Craft::Knitting, 'title' => 'Socke']);
        library(['format' => 'projector', 'layers' => '1'], 'knitting')
            ->assertDontSee(__('library.filters.format'))
            ->assertDontSee(__('library.filters.layers'))
            ->assertSee('Socke');
        library(['format' => 'projector'], 'all')->assertSee(['Alpha', 'Gamma', 'Socke']);
    });

    it('offers only manufacturers of the shown library', function () {
        Pattern::factory()->create(['craft' => Craft::Knitting, 'manufacturer_id' => Manufacturer::findOrCreateByName('Strickliesel')->id]);

        library()->assertSee(['nadelwerk', 'Fadenmaß'])->assertDontSee('Strickliesel');
    });

    it('ignores invalid filter values', function () {
        library(['format' => 'a3', 'manufacturer' => 'x', 'layers' => 'yes'])->assertSee(['Alpha', 'Beta', 'Gamma']);
    });
});

describe('chips', function () {
    it('shows each active filter as a removable chip', function () {
        sewingPattern('Alpha', [[PaperFormat::A0, true]], 'nadelwerk');

        library(['q' => 'alp', 'format' => 'a0', 'layers' => '1', 'manufacturer' => Manufacturer::first()->id])
            ->assertSeeHtml('data-filter-chip="q"')
            ->assertSeeHtml('data-filter-chip="format"')
            ->assertSeeHtml('data-filter-chip="layers"')
            ->assertSeeHtml('data-filter-chip="manufacturer"')
            ->assertSee(['„alp“', 'nadelwerk'])
            ->call('clearFilter', 'format')
            ->assertSet('format', '')
            ->assertSet('q', 'alp')
            ->call('clearFilters')
            ->assertSet('q', '')
            ->assertSet('manufacturer', '')
            ->assertSet('layers', '');
    });

    it('also lists category and tag as chips', function () {
        $tops = Category::where('craft', Craft::Sewing)->where('key', 'women.tops')->sole();

        library(['category' => $tops->id, 'tag' => Tag::findByName('Webware')->id])
            ->assertSeeHtml('data-filter-chip="category"')
            ->assertSeeHtml('data-filter-chip="tag"')
            ->call('clearFilter', 'category')
            ->assertSet('category', '');
    });

    it('shows no chips without filters', function () {
        library()->assertDontSeeHtml('data-filter-chip');
    });

    it('keeps the other filters in sidebar and tag links', function () {
        $tops = Category::where('craft', Craft::Sewing)->where('key', 'women.tops')->sole();

        $this->withUnencryptedCookie(SelectedLibrary::COOKIE, 'sewing')
            ->get(route('library', ['q' => 'bluse']))
            ->assertSee(e(route('library', ['category' => $tops->id, 'q' => 'bluse'])), false);
    });
});
