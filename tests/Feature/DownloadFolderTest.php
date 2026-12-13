<?php

use App\Enums\Craft;
use App\Import\ImportPlanner;
use App\Import\ImportStaging;
use App\Models\Category;
use Illuminate\Support\Facades\Storage;
use Tests\Support\DummyPdf;

// Release 4, ticket 03: download folders and wrapper folders
// (SPEC: Release 4, Download-Ordner und Hüllordner).

/** @param  array<string, string>  $files  relative path => PDF title */
function downloadPlan(array $files, Craft $craft = Craft::Knitting): array
{
    $staging = app(ImportStaging::class);
    $id = $staging->start();
    foreach ($files as $path => $title) {
        Storage::disk(ImportStaging::DISK)->put("{$id}/files/{$path}", DummyPdf::make($title));
    }

    return app(ImportPlanner::class)->plan($id, $craft);
}

/** The first child node of the (only) root. */
function firstChild(array $plan): array
{
    return $plan['roots'][0]['children'][0];
}

describe('download folders in knitting and crochet', function () {
    it('makes a folder with exactly one PDF a pattern', function (Craft $craft) {
        $plan = downloadPlan([
            'Root/Lebkuchen/Kleiner Lebkuchen.pdf' => 'l',
        ], $craft);

        expect(firstChild($plan))->toMatchArray(['kind' => 'pattern', 'title' => 'Kleiner Lebkuchen', 'path' => 'Root/Lebkuchen']);
    })->with([Craft::Knitting, Craft::Crochet]);

    it('keeps a folder named like a known category a category, its one PDF a pattern', function () {
        Category::create(['craft' => Craft::Knitting, 'name_de' => 'Socken', 'sort_order' => 99]);
        $plan = downloadPlan([
            'Root/Jacken/Wiesental Strickjacke.pdf' => 'j',
            'Root/Socken/Sockenwunder.pdf' => 's',
        ]);

        $children = $plan['roots'][0]['children'];
        expect(array_column($children, 'kind'))->toBe(['category', 'category'])
            ->and($children[0]['children'][0])->toMatchArray(['kind' => 'pattern', 'title' => 'Wiesental Strickjacke'])
            ->and($children[1]['children'][0])->toMatchArray(['kind' => 'pattern', 'title' => 'Sockenwunder']);
    });

    it('takes the title from the PDF when a top folder holds only that PDF', function () {
        $plan = downloadPlan(['Root/Musterwort Schal.pdf' => 'm']);

        expect($plan['roots'][0])->toMatchArray(['kind' => 'pattern', 'title' => 'Musterwort Schal']);
    });

    it('does not count shop supplements as the one PDF', function () {
        $plan = downloadPlan([
            'Root/Poncho/Poncho Erwachsene.pdf' => 'p',
            'Root/Poncho/gpsr-product-information.pdf' => 'g',
        ]);

        expect(firstChild($plan))->toMatchArray(['kind' => 'pattern', 'title' => 'Poncho Erwachsene']);
    });

    it('makes a folder named like a download a pattern, whatever it holds', function () {
        $plan = downloadPlan([
            'Root/wollshop_12345/Musterwort deutsch.pdf' => 'de',
            'Root/wollshop_12345/Musterwort english.pdf' => 'en',
            'Root/wollshop_12345/Musterwort suomeksi.pdf' => 'fi',
            'Root/wollshop_12345/gpsr-product-information.pdf' => 'g',
        ]);

        $pattern = firstChild($plan);
        expect($pattern['kind'])->toBe('pattern')
            ->and(array_column($pattern['files'], 'name'))->toBe(['Musterwort deutsch.pdf', 'Musterwort english.pdf', 'Musterwort suomeksi.pdf'])
            ->and($pattern['children'][0])->toMatchArray(['kind' => 'skipped', 'reason' => 'shop_supplement']);
    });

    it('never uses the download name as title when a PDF gives a better one', function () {
        $one = downloadPlan(['Root/wollshop_79384/Wiesental Strickjacke.pdf' => 'w']);
        $several = downloadPlan([
            'Root/wollshop_22193/Musterwort deutsch.pdf' => 'de',
            'Root/wollshop_22193/Musterwort english.pdf' => 'en',
        ]);

        expect(firstChild($one)['title'])->toBe('Wiesental Strickjacke')
            ->and(firstChild($several)['title'])->toBe('Musterwort');
    });

    it('recognises download names only as word, underscore and order number', function (string $name, bool $download) {
        $plan = downloadPlan([
            "Root/{$name}/Mütze.pdf" => 'm',
            "Root/{$name}/Schal.pdf" => 's',
        ]);

        expect(firstChild($plan)['kind'])->toBe($download ? 'pattern' : 'category');
    })->with([
        ['wollshop_12345', true],
        ['Garn-Laden_98765', true],
        ['Winter 2024', false],
        ['Socken', false],
        ['shop_12', false],
    ]);

    it('keeps a folder with several unrelated PDFs an uncertain category', function () {
        // A common name start is no rule: these are two different patterns.
        $plan = downloadPlan([
            'Root/Pullover/Nordlicht - Cardigan.pdf' => 'c',
            'Root/Pullover/Nordlicht - Sweater.pdf' => 's',
        ]);

        expect(firstChild($plan))->toMatchArray(['kind' => 'category', 'uncertain' => true])
            ->and(array_column(firstChild($plan)['children'], 'title'))->toBe(['Nordlicht - Cardigan', 'Nordlicht - Sweater']);
    });

    it('leaves sewing alone: a category folder with one PDF stays a category', function () {
        $plan = downloadPlan([
            'Root/Damen/Oberteile/Bluse Wilma.pdf' => 'b',
            'Root/Damen/Hosen/Hose Erna.pdf' => 'h',
        ], Craft::Sewing);

        $damen = firstChild($plan);
        expect($damen['kind'])->toBe('category')
            ->and(array_column($damen['children'], 'kind'))->toBe(['category', 'category']);
    });

    it('still lets the preview switch a download folder to a category', function () {
        $staging = app(ImportStaging::class);
        $id = $staging->start();
        Storage::disk(ImportStaging::DISK)->put("{$id}/files/Root/Socke/Socke.pdf", DummyPdf::make('s'));

        $plan = app(ImportPlanner::class)->plan($id, Craft::Knitting, ['Root/Socke' => 'category']);

        expect(firstChild($plan)['kind'])->toBe('category');
    });
});

describe('wrapper folders in every library', function () {
    it('merges a download folder around a single subfolder into it', function () {
        $plan = downloadPlan([
            'Root/wollshop_88299/AnleitungSockenwunder/Sockenwunder.pdf' => 's',
        ]);

        expect(firstChild($plan))->toMatchArray(['kind' => 'pattern', 'title' => 'Sockenwunder', 'path' => 'Root/wollshop_88299/AnleitungSockenwunder']);
    });

    it('merges a folder around a subfolder of the same name and takes the name with spaces', function (Craft $craft) {
        $plan = downloadPlan([
            'Root/LaceOwlDesign/Lace Owl Design/Anleitung Eule.pdf' => 'e',
            'Root/LaceOwlDesign/Lace Owl Design/Eule klein.pdf' => 'k',
        ], $craft);

        expect(firstChild($plan))->toMatchArray(['kind' => 'pattern', 'title' => 'Lace Owl Design']);
    })->with([Craft::Sewing, Craft::Knitting, Craft::Plotting]);

    it('takes the name with spaces also when the outer folder has it', function () {
        $plan = downloadPlan([
            'Root/Lace Owl Design/lace_owl_design/Anleitung Eule.pdf' => 'e',
        ], Craft::Sewing);

        expect(firstChild($plan))->toMatchArray(['kind' => 'pattern', 'title' => 'Lace Owl Design']);
    });

    it('keeps known category folders with only one subfolder', function () {
        $plan = downloadPlan([
            'Root/Damen/Oberteile/Bluse/Anleitung Bluse.pdf' => 'b',
        ], Craft::Sewing);

        $damen = firstChild($plan);
        expect($damen)->toMatchArray(['kind' => 'category', 'name' => 'Damen'])
            ->and($damen['children'][0])->toMatchArray(['kind' => 'category', 'name' => 'Oberteile']);
    });

    it('does not merge a folder that also holds files', function () {
        $plan = downloadPlan([
            'Root/wollshop_12345/Info.pdf' => 'i',
            'Root/wollshop_12345/Socke/Anleitung Socke.pdf' => 's',
        ]);

        expect(firstChild($plan))->toMatchArray(['kind' => 'category', 'name' => 'wollshop_12345']);
    });

    it('merges a top folder that is a wrapper', function () {
        $plan = downloadPlan([
            'wollshop_55555/Mütze Flocke/Anleitung Mütze.pdf' => 'm',
        ]);

        expect($plan['roots'][0])->toMatchArray(['kind' => 'pattern', 'title' => 'Mütze Flocke']);
    });
});
