<?php

use App\Enums\ContentType;
use App\Enums\PaperFormat;
use App\Files\FileProperties;
use App\Files\PatternFileStore;
use App\Hints\HintChecker;
use App\Hints\Rules\PossibleDuplicate;
use App\Livewire\CreatePattern;
use App\Livewire\EditPattern;
use App\Livewire\Hints;
use App\Livewire\ShowPattern;
use App\Models\Manufacturer;
use App\Models\Pattern;
use Livewire\Livewire;
use Tests\Support\DummyPdf;

function storePdf(Pattern $pattern, string $name, string $title): void
{
    app(PatternFileStore::class)->store($pattern, DummyPdf::upload($name, title: $title), new FileProperties(ContentType::Combined, PaperFormat::A4, false, false));
}

function duplicatesOf(Pattern $pattern): array
{
    return $pattern->hints()->where('rule', 'possible_duplicate')->orderBy('related_pattern_id')->pluck('related_pattern_id')->all();
}

it('finds patterns sharing a file', function () {
    $a = Pattern::factory()->create();
    $b = Pattern::factory()->create();
    $c = Pattern::factory()->create();
    storePdf($a, 'a.pdf', 'same');
    storePdf($b, 'b.pdf', 'same');
    storePdf($c, 'c.pdf', 'other');

    expect((new PossibleDuplicate)->check($a))->toBe([$b->id]);
});

it('finds very similar titles of the same manufacturer only', function (string $title, string $other, bool $similar) {
    $maker = Manufacturer::create(['name' => 'nadelwerk']);
    $a = Pattern::factory()->create(['title' => $title, 'manufacturer_id' => $maker->id]);
    $b = Pattern::factory()->create(['title' => $other, 'manufacturer_id' => $maker->id]);
    Pattern::factory()->create(['title' => $title]); // no manufacturer
    Pattern::factory()->create(['title' => $title, 'manufacturer_id' => Manufacturer::create(['name' => 'other'])->id]);

    expect((new PossibleDuplicate)->check($a))->toBe($similar ? [$b->id] : []);
})->with([
    'same' => ['Bluse Frieda', 'Bluse Frieda', true],
    'case and punctuation' => ['Bluse-Frieda', 'bluse frieda!', true],
    'umlauts' => ['Mädchenkleid Lotte', 'Maedchenkleid Lotte', true],
    'typo' => ['Wickelkleid Mila', 'Wickelkleid Mia', true],
    'short titles need to match exactly' => ['Lotte', 'Lotta', false],
    'different' => ['Bluse Frieda', 'Hose Paul', false],
    'size variant' => ['Shirt Kids', 'Shirt Damen', false],
]);

it('gives both patterns a hint after saving, each pointing at the other', function () {
    $a = Pattern::factory()->create();
    storePdf($a, 'a.pdf', 'same');
    app(HintChecker::class)->refresh($a);

    $b = Pattern::factory()->create();
    storePdf($b, 'b.pdf', 'same');
    app(HintChecker::class)->refresh($b);

    expect(duplicatesOf($a))->toBe([$b->id])->and(duplicatesOf($b))->toBe([$a->id]);
});

it('removes the hint on both sides when the cause is gone', function () {
    $a = Pattern::factory()->create();
    $b = Pattern::factory()->create();
    storePdf($a, 'a.pdf', 'same');
    storePdf($b, 'b.pdf', 'same');
    app(HintChecker::class)->refresh($a);

    Livewire::test(EditPattern::class, ['pattern' => $b])->call('deleteFile', $b->files()->sole()->id);

    expect(duplicatesOf($a))->toBe([])->and(duplicatesOf($b))->toBe([]);
});

it('drops the hint when the other pattern is deleted', function () {
    $a = Pattern::factory()->create();
    $b = Pattern::factory()->create();
    storePdf($a, 'a.pdf', 'same');
    storePdf($b, 'b.pdf', 'same');
    app(HintChecker::class)->refresh($a);

    Livewire::test(ShowPattern::class, ['pattern' => $b])->call('deletePattern');

    expect(duplicatesOf($a))->toBe([]);
});

it('dismisses per pair, on both sides, and a new duplicate is a new visible hint', function () {
    $a = Pattern::factory()->create();
    $b = Pattern::factory()->create();
    storePdf($a, 'a.pdf', 'same');
    storePdf($b, 'b.pdf', 'same');
    $checker = app(HintChecker::class);
    $checker->refresh($a);
    $hint = $a->hints()->where('rule', 'possible_duplicate')->sole();

    Livewire::test(Hints::class)->call('dismiss', $hint->id);
    expect($b->hints()->where('rule', 'possible_duplicate')->sole()->dismissed_at)->not->toBeNull();

    $c = Pattern::factory()->create();
    storePdf($c, 'c.pdf', 'same');
    $checker->refresh($c);

    $open = $a->hints()->where('rule', 'possible_duplicate')->open()->pluck('related_pattern_id')->all();
    expect($open)->toBe([$c->id]);

    Livewire::test(Hints::class)->set('showDismissed', true)->call('restore', $hint->id);
    expect($b->hints()->where('related_pattern_id', $a->id)->sole()->dismissed_at)->toBeNull();
});

it('links the other pattern in the hint', function () {
    $a = Pattern::factory()->create(['title' => 'Mantel A']);
    $b = Pattern::factory()->create(['title' => 'Mantel B']);
    storePdf($a, 'a.pdf', 'same');
    storePdf($b, 'b.pdf', 'same');
    app(HintChecker::class)->refresh($a);

    Livewire::test(ShowPattern::class, ['pattern' => $a])
        ->assertSee(__('hints.rules.possible_duplicate.title'))
        ->assertSeeHtml('href="'.route('patterns.show', $b).'"');
    Livewire::test(Hints::class)->assertSeeHtml('href="'.route('patterns.show', $b).'"');
});

describe('warning while uploading', function () {
    it('warns when an uploaded file already exists in a pattern', function () {
        $existing = Pattern::factory()->create(['title' => 'Mantel Wilma']);
        storePdf($existing, 'a.pdf', 'same');

        Livewire::test(CreatePattern::class)
            ->set('craft', 'sewing')
            ->set('newFiles', [DummyPdf::upload('copy.pdf', title: 'same')])
            ->assertSee(__('patterns.duplicate.exists'))
            ->assertSeeHtml('href="'.route('patterns.show', $existing).'"')
            ->assertSet('rows.0.duplicates', [['id' => $existing->id, 'title' => 'Mantel Wilma']]);
    });

    it('can keep the file: the warning goes, both patterns get the hint after saving', function () {
        $existing = Pattern::factory()->create();
        storePdf($existing, 'a.pdf', 'same');

        Livewire::test(CreatePattern::class)
            ->set('craft', 'sewing')
            ->set('title', 'Kopie')
            ->set('newFiles', [DummyPdf::upload('copy.pdf', title: 'same')])
            ->call('keepDuplicate', 0)
            ->assertSet('rows.0.duplicates', [])
            ->assertDontSee(__('patterns.duplicate.exists'))
            ->call('save');

        $new = Pattern::firstWhere('title', 'Kopie');
        expect(duplicatesOf($new))->toBe([$existing->id])->and(duplicatesOf($existing))->toBe([$new->id]);
    });

    it('can remove the file again', function () {
        storePdf(Pattern::factory()->create(), 'a.pdf', 'same');

        Livewire::test(CreatePattern::class)
            ->set('newFiles', [DummyPdf::upload('copy.pdf', title: 'same')])
            ->call('removeFile', 0)
            ->assertSet('rows', []);
    });

    it('does not warn about the pattern being edited', function () {
        $pattern = Pattern::factory()->create();
        storePdf($pattern, 'a.pdf', 'same');

        Livewire::test(EditPattern::class, ['pattern' => $pattern])
            ->set('newFiles', [DummyPdf::upload('again.pdf', title: 'same')])
            ->assertSet('rows.0.duplicates', []);
    });

    it('does not warn for a new file', function () {
        storePdf(Pattern::factory()->create(), 'a.pdf', 'same');

        Livewire::test(CreatePattern::class)
            ->set('newFiles', [DummyPdf::upload('new.pdf', title: 'different')])
            ->assertSet('rows.0.duplicates', [])
            ->assertDontSee(__('patterns.duplicate.exists'));
    });
});
