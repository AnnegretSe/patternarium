<?php

use App\Enums\ContentType;
use App\Enums\Craft;
use App\Import\ImportEdits;
use App\Import\ImportPlanner;
use App\Import\ImportPreview;
use App\Import\ImportStaging;
use App\Import\ShopSupplements;
use App\Livewire\ImportFolder;
use App\Models\Pattern;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Support\DummyPdf;

// Release 4, ticket 02: shop supplements (SPEC: Release 4, Shop-Beiblätter).

/** @param  array<string, string>  $files  relative path => PDF title */
function supplementPlan(array $files, Craft $craft = Craft::Knitting): array
{
    $staging = app(ImportStaging::class);
    $id = $staging->start();
    foreach ($files as $path => $title) {
        Storage::disk(ImportStaging::DISK)->put("{$id}/files/{$path}", DummyPdf::make($title));
    }

    return app(ImportPlanner::class)->plan($id, $craft);
}

/** @param  array<string, string>  $files  relative path => PDF title */
function supplementPreview(array $files, string $craft = 'knitting'): Testable
{
    $component = Livewire::test(ImportFolder::class)->set('craft', $craft)->call('startStaging');
    $id = $component->get('staging');
    foreach ($files as $path => $title) {
        Storage::disk(ImportStaging::DISK)->put("{$id}/files/{$path}", DummyPdf::make($title));
    }

    return $component->call('stagingComplete');
}

/** The first node or file entry with this name or title, searched through the whole plan. */
function supplementEntry(array $nodes, string $name): ?array
{
    foreach ($nodes as $node) {
        if (($node['title'] ?? $node['name'] ?? null) === $name) {
            return $node;
        }
        foreach ($node['files'] ?? [] as $file) {
            if ($file['name'] === $name) {
                return $file;
            }
        }
        if ($found = supplementEntry($node['children'] ?? [], $name)) {
            return $found;
        }
    }

    return null;
}

describe('recognising shop supplements', function () {
    it('finds the keywords as words and phrases, ignoring case and umlauts', function (string $name, bool $expected) {
        expect(ShopSupplements::is($name))->toBe($expected);
    })->with([
        ['gpsr-product-information.pdf', true],
        ['GPSR.pdf', true],
        ['Produktsicherheit_Wollshop.pdf', true],
        ['Product Safety Sheet.pdf', true],
        ['Widerrufsbelehrung.pdf', true],
        ['AGB Wollshop.pdf', true],
        ['terms-and-conditions.pdf', true],
        ['Produktinformation.pdf', true],
        ['Rechnung 12345.pdf', false],
        ['invoice.pdf', false],
        ['Sockenwunder Anleitung.pdf', false],
        ['Bagger.pdf', false],
        ['product.pdf', false],
        ['information safety product.pdf', false],
    ]);

    it('counts the PDFs that are no supplements', function () {
        expect(ShopSupplements::countPdfs(['Anleitung.pdf', 'gpsr-product-information.pdf', 'Foto.jpg', 'Rechnung.PDF']))->toBe(2)
            ->and(ShopSupplements::countPdfs(['agb.pdf']))->toBe(0);
    });
});

describe('the folder import', function () {
    it('skips a supplement in a pattern folder with its own reason', function () {
        $plan = supplementPlan([
            'Root/Wiesental/Wiesental Anleitung.pdf' => 'a',
            'Root/Wiesental/gpsr-product-information.pdf' => 'g',
        ]);

        $pattern = $plan['roots'][0]['children'][0];
        expect($pattern['kind'])->toBe('pattern')
            ->and(array_column($pattern['files'], 'name'))->toBe(['Wiesental Anleitung.pdf'])
            ->and($pattern['children'])->toHaveCount(1)
            ->and($pattern['children'][0])->toMatchArray(['kind' => 'skipped', 'name' => 'gpsr-product-information.pdf', 'reason' => 'shop_supplement', 'switchable' => true]);
    });

    it('makes no pattern of a supplement directly in a category folder', function () {
        $plan = supplementPlan([
            'Root/Socken/Sub/Ringel.pdf' => 'r',
            'Root/Socken/AGB.pdf' => 'agb',
        ]);

        expect(supplementEntry($plan['roots'], 'AGB.pdf'))->toMatchArray(['kind' => 'skipped', 'reason' => 'shop_supplement']);
    });

    it('does not let a supplement make a folder a pattern', function () {
        // "information" would be no keyword anyway; "Anleitung" in a supplement's name is.
        $plan = supplementPlan([
            'Root/Kat/Mütze.pdf' => 'm',
            'Root/Kat/Schal.pdf' => 's',
            'Root/Kat/Anleitung Widerrufsbelehrung.pdf' => 'w',
        ]);

        expect($plan['roots'][0]['children'][0])->toMatchArray(['kind' => 'category', 'uncertain' => true]);
    });

    it('keeps invoices', function () {
        $plan = supplementPlan([
            'Root/Wiesental/Wiesental Anleitung.pdf' => 'a',
            'Root/Wiesental/Rechnung 4711.pdf' => 'r',
        ]);

        expect(array_column($plan['roots'][0]['children'][0]['files'], 'name'))->toBe(['Rechnung 4711.pdf', 'Wiesental Anleitung.pdf']);
    });

    it('skips supplements in every library', function (Craft $craft) {
        $plan = supplementPlan([
            'Root/Muster/Muster Anleitung.pdf' => 'a',
            'Root/Muster/gpsr.pdf' => 'g',
        ], $craft);

        expect(supplementEntry($plan['roots'], 'gpsr.pdf'))->toMatchArray(['kind' => 'skipped', 'reason' => 'shop_supplement']);
    })->with([Craft::Sewing, Craft::Knitting, Craft::Crochet, Craft::Plotting]);
});

describe('the preview', function () {
    it('shows the supplement as skipped and takes it over as instructions on request', function () {
        Queue::fake();
        $component = supplementPreview([
            'Root/Wiesental/Wiesental Anleitung.pdf' => 'a',
            'Root/Wiesental/gpsr-product-information.pdf' => 'g',
        ]);
        $component->assertSee(__('import.preview.shop_supplement'))->assertSee(__('import.supplement.take'));

        $skipped = supplementEntry($component->get('plan')['roots'], 'gpsr-product-information.pdf');
        $component->call('toggleSupplement', $skipped['id']);

        $file = supplementEntry($component->get('plan')['roots'], 'gpsr-product-information.pdf');
        expect($file)->toMatchArray(['content_type' => 'instructions', 'supplement' => true])
            ->and($file)->not->toHaveKey('kind');
        $component->assertSee(__('import.supplement.skip'));

        $component->call('import');
        expect(Pattern::sole()->files()->pluck('original_name')->sort()->values()->all())->toBe(['Wiesental Anleitung.pdf', 'gpsr-product-information.pdf'])
            ->and(Pattern::sole()->files()->where('original_name', 'gpsr-product-information.pdf')->sole()->content_type)->toBe(ContentType::Instructions);
    });

    it('skips a taken-over supplement again', function () {
        $component = supplementPreview([
            'Root/Wiesental/Wiesental Anleitung.pdf' => 'a',
            'Root/Wiesental/gpsr.pdf' => 'g',
        ]);
        $id = supplementEntry($component->get('plan')['roots'], 'gpsr.pdf')['id'];
        $component->call('toggleSupplement', $id);
        $file = supplementEntry($component->get('plan')['roots'], 'gpsr.pdf');

        $component->call('toggleSupplement', $file['id']);

        expect(supplementEntry($component->get('plan')['roots'], 'gpsr.pdf'))->toMatchArray(['kind' => 'skipped', 'reason' => 'shop_supplement']);
    });

    it('turns a taken-over loose supplement into a pattern of its own', function () {
        $component = supplementPreview([
            'Root/Socken/Sub/Ringel.pdf' => 'r',
            'Root/Socken/AGB.pdf' => 'agb',
        ]);
        $component->call('toggleSupplement', supplementEntry($component->get('plan')['roots'], 'AGB.pdf')['id']);

        expect(supplementEntry($component->get('plan')['roots'], 'AGB'))->toMatchArray(['kind' => 'pattern']);
    });

    it('counts a skipped supplement as skipped', function () {
        $component = supplementPreview([
            'Root/Wiesental/Wiesental Anleitung.pdf' => 'a',
            'Root/Wiesental/gpsr.pdf' => 'g',
        ]);

        expect(ImportPreview::totals(ImportEdits::apply($component->get('plan'), $component->get('edits'))))->toMatchArray(['patterns' => 1, 'files' => 1, 'skipped' => 1]);
    });
});
