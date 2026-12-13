<?php

use App\Enums\Craft;
use App\Import\ImportEdits;
use App\Import\Importer;
use App\Import\ImportPlanner;
use App\Import\ImportStaging;
use App\Livewire\ImportFolder;
use App\Models\Category;
use App\Models\Pattern;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Support\DummyPdf;

/**
 * Release 4, ticket 05: between knitting and crochet the import suggests the library per
 * pattern from words in its file and folder names; the preview can switch it.
 */

/** @param  array<string, string>  $files  relative path => PDF title */
function stageYarnFiles(array $files): string
{
    $staging = app(ImportStaging::class);
    $id = $staging->start();
    foreach ($files as $path => $title) {
        Storage::disk(ImportStaging::DISK)->put("{$id}/files/{$path}", DummyPdf::make($title));
    }

    return $id;
}

/** Every pattern node of a plan by title. */
function yarnPatterns(array $plan): array
{
    $found = [];
    $walk = function (array $nodes) use (&$walk, &$found) {
        foreach ($nodes as $node) {
            if ($node['kind'] === 'pattern') {
                $found[$node['title']] = $node;
            }
            $walk($node['children'] ?? []);
        }
    };
    $walk($plan['roots']);

    return $found;
}

describe('suggesting the library per pattern', function () {
    it('suggests knitting or crochet from file and folder names and keeps the chosen library otherwise', function () {
        $id = stageYarnFiles([
            'Root/Tiere/Hase Amigurumi/Hase Anleitung.pdf' => 'a',
            'Root/Tiere/Wintermütze/Strickanleitung Mütze.pdf' => 'b',
            'Root/Tiere/Schal/Schal Anleitung.pdf' => 'c',
            'Root/Tiere/Beides/Häkel und Strick Anleitung.pdf' => 'd',
        ]);

        $patterns = yarnPatterns(app(ImportPlanner::class)->plan($id, Craft::Knitting));

        expect($patterns['Hase Amigurumi']['craft'])->toBe('crochet')
            ->and($patterns['Wintermütze']['craft'])->toBe('knitting')
            ->and($patterns['Schal']['craft'])->toBe('knitting')
            ->and($patterns['Beides']['craft'])->toBe('knitting')
            ->and($patterns['Hase Amigurumi']['folder_craft'])->toBe('knitting')
            ->and($patterns['Hase Amigurumi']['craft_switch'])->toBeTrue();
    });

    it('matches parts of words, also without umlauts', function () {
        $id = stageYarnFiles([
            'Root/Kat/Sub/Strickjacke Wiesental.pdf' => 'a',
            'Root/Kat/Sub/Haekelkorb.pdf' => 'b',
            'Root/Kat/Sub/Crochet Owl.pdf' => 'c',
            'Root/Kat/Sub/Ringelsocken.pdf' => 'd',
        ]);

        $patterns = yarnPatterns(app(ImportPlanner::class)->plan($id, Craft::Crochet));

        expect($patterns['Strickjacke Wiesental']['craft'])->toBe('knitting')
            ->and($patterns['Haekelkorb']['craft'])->toBe('crochet')
            ->and($patterns['Crochet Owl']['craft'])->toBe('crochet')
            ->and($patterns['Ringelsocken']['craft'])->toBe('knitting');
    });

    it('never switches into or out of sewing and plotting', function () {
        $id = stageYarnFiles(['Root/Kat/Sub/Häkelkleid.pdf' => 'a']);

        $pattern = yarnPatterns(app(ImportPlanner::class)->plan($id, Craft::Sewing))['Häkelkleid'];

        expect($pattern['craft'])->toBe('sewing')->and($pattern['craft_switch'])->toBeFalse();
    });

    it('works below a library folder named after knitting', function () {
        $id = stageYarnFiles(['Root/Stricken/Kat/Sub/Amigurumi Bär.pdf' => 'a']);

        $pattern = yarnPatterns(app(ImportPlanner::class)->plan($id, Craft::Sewing))['Amigurumi Bär'];

        expect($pattern['craft'])->toBe('crochet')->and($pattern['folder_craft'])->toBe('knitting');
    });

    it('drops the categories of the other library for a switched pattern', function () {
        $id = stageYarnFiles(['Root/Mützen/Sub/Häkelmütze.pdf' => 'a', 'Root/Mützen/Sub/Mütze glatt.pdf' => 'b']);
        $plan = ImportEdits::apply(app(ImportPlanner::class)->plan($id, Craft::Knitting), []);

        $patterns = yarnPatterns($plan);

        expect($patterns['Häkelmütze']['category_path'])->toBe('')
            ->and($patterns['Mütze glatt']['category_path'])->toBe('Mützen › Sub');
    });
});

describe('taking over with the library per pattern', function () {
    it('creates a switched pattern in its library without categories', function () {
        Queue::fake();
        $id = stageYarnFiles(['Root/Mützen/Sub/Häkelmütze.pdf' => 'a', 'Root/Mützen/Sub/Mütze glatt.pdf' => 'b']);
        $plan = app(ImportPlanner::class)->plan($id, Craft::Knitting);

        app(Importer::class)->run($id, $plan, ImportEdits::defaults($plan));

        $crochet = Pattern::firstWhere('title', 'Häkelmütze');
        $knitting = Pattern::firstWhere('title', 'Mütze glatt');
        expect($crochet->craft)->toBe(Craft::Crochet)
            ->and($crochet->categories)->toBeEmpty()
            ->and($crochet->hints()->pluck('rule')->all())->toContain('no_category')
            ->and($knitting->craft)->toBe(Craft::Knitting)
            ->and($knitting->categories->sole()->name_de)->toBe('Sub')
            ->and(Category::where('name_de', 'Sub')->sole()->craft)->toBe(Craft::Knitting);
    });
});

/** A preview component with these PDFs staged and planned. */
function yarnPreview(array $files, string $craft): Testable
{
    $component = Livewire::test(ImportFolder::class)->set('craft', $craft)->call('startStaging');
    $id = $component->get('staging');
    foreach ($files as $path => $title) {
        Storage::disk(ImportStaging::DISK)->put("{$id}/files/{$path}", DummyPdf::make($title));
    }

    return $component->call('stagingComplete');
}

describe('switching the library in the preview', function () {
    it('offers knitting and crochet per pattern and takes the choice over', function () {
        Queue::fake();
        $component = yarnPreview(['Root/Kat/Sub/Lebkuchenmann.pdf' => 'a', 'Root/Kat/Sub/Schal.pdf' => 'b'], 'knitting');
        $id = yarnPatterns($component->get('plan'))['Lebkuchenmann']['id'];

        $component->assertSeeHtml('id="craft-'.$id.'"')
            ->assertSee(__('crafts.crochet'))
            ->set("edits.{$id}.craft", 'crochet')
            ->assertSee(__('import.preview.craft_switched', ['library' => __('crafts.crochet')]))
            ->call('import');

        expect(Pattern::firstWhere('title', 'Lebkuchenmann')->craft)->toBe(Craft::Crochet)
            ->and(Pattern::firstWhere('title', 'Lebkuchenmann')->categories)->toBeEmpty()
            ->and(Pattern::firstWhere('title', 'Schal')->craft)->toBe(Craft::Knitting)
            ->and(Pattern::firstWhere('title', 'Schal')->categories)->toHaveCount(1);
    });

    it('can switch a suggested pattern back to the chosen library', function () {
        Queue::fake();
        $component = yarnPreview(['Root/Kat/Sub/Häkelmütze.pdf' => 'a'], 'knitting');
        $id = yarnPatterns($component->get('plan'))['Häkelmütze']['id'];
        expect($component->get('edits')[$id]['craft'])->toBe('crochet');

        $component->set("edits.{$id}.craft", 'knitting')->call('import');

        expect(Pattern::sole()->craft)->toBe(Craft::Knitting)
            ->and(Pattern::sole()->categories)->toHaveCount(1);
    });

    it('ignores a library other than knitting and crochet', function () {
        Queue::fake();
        $component = yarnPreview(['Root/Kat/Sub/Schal.pdf' => 'a'], 'knitting');
        $id = yarnPatterns($component->get('plan'))['Schal']['id'];

        $component->set("edits.{$id}.craft", 'sewing')->assertHasErrors("edits.{$id}.craft");
        $plan = ImportEdits::apply($component->get('plan'), [$id => ['craft' => 'plotting']]);

        expect(yarnPatterns($plan)['Schal']['craft'])->toBe('knitting');
    });

    it('shows no library switch in sewing', function () {
        $component = yarnPreview(['Root/Kat/Sub/Häkelkleid.pdf' => 'a'], 'sewing');
        $id = yarnPatterns($component->get('plan'))['Häkelkleid']['id'];

        $component->assertDontSeeHtml('id="craft-'.$id.'"');
        expect($component->get('edits')[$id])->not->toHaveKey('craft');
    });
});
