<?php

use App\Enums\Craft;
use App\Hints\HintChecker;
use App\Livewire\CreatePattern;
use App\Livewire\EditPattern;
use App\Livewire\Hints;
use App\Livewire\Library;
use App\Livewire\ShowPattern;
use App\Models\Manufacturer;
use App\Models\Pattern;
use App\Models\PatternHint;
use App\Support\SelectedLibrary;
use Livewire\Livewire;

function hintKeys(Pattern $pattern, bool $withDismissed = true): array
{
    return $pattern->hints()
        ->when(! $withDismissed, fn ($q) => $q->whereNull('dismissed_at'))
        ->orderBy('rule')->pluck('rule')->all();
}

it('computes the hints when a pattern is created', function () {
    Livewire::test(CreatePattern::class)->set('craft', 'sewing')->set('title', '12345')->call('save');

    expect(hintKeys(Pattern::sole()))->toBe(['cryptic_title', 'missing_cover', 'missing_manufacturer', 'no_category', 'no_files']);
});

it('removes a hint once the cause is fixed, after saving in the edit form', function () {
    $pattern = Pattern::factory()->create(['title' => '12345']);
    app(HintChecker::class)->refresh($pattern);

    Livewire::test(EditPattern::class, ['pattern' => $pattern])
        ->set('title', 'Bluse Frieda')
        ->set('manufacturer', 'Made by Oranges')
        ->call('save');

    expect(hintKeys($pattern))->not->toContain('cryptic_title')->not->toContain('missing_manufacturer');
});

it('keeps a dismissal only while the cause exists', function () {
    $pattern = Pattern::factory()->create();
    $checker = app(HintChecker::class);
    $checker->refresh($pattern);
    $hint = $pattern->hints()->where('rule', 'missing_manufacturer')->sole();

    Livewire::test(Hints::class)->call('dismiss', $hint->id);
    expect($hint->refresh()->dismissed_at)->not->toBeNull();

    $checker->refresh($pattern); // cause still there: stays dismissed
    expect($hint->refresh()->dismissed_at)->not->toBeNull();

    $pattern->update(['manufacturer_id' => Manufacturer::create(['name' => 'x'])->id]);
    $checker->refresh($pattern); // fixed: hint and dismissal gone
    expect(PatternHint::find($hint->id))->toBeNull();

    $pattern->update(['manufacturer_id' => null]);
    $checker->refresh($pattern); // back: a new, visible hint
    expect($pattern->hints()->where('rule', 'missing_manufacturer')->sole()->dismissed_at)->toBeNull();
});

it('lists patterns with open hints and can show and restore dismissed ones', function () {
    $open = Pattern::factory()->create(['title' => 'Offen']);
    $done = Pattern::factory()->create(['title' => 'Erledigt']);
    $checker = app(HintChecker::class);
    $checker->refresh($open);
    $checker->refresh($done);
    $done->hints()->update(['dismissed_at' => now()]);

    $component = Livewire::test(Hints::class)
        ->assertSee('Offen')
        ->assertDontSee('Erledigt')
        ->assertSee(__('hints.rules.missing_manufacturer.title'))
        ->assertSeeHtml('href="'.route('patterns.edit', $open).'"')
        ->set('showDismissed', true)
        ->assertSee('Erledigt');

    $hint = $done->hints()->where('rule', 'no_files')->sole();
    $component->call('restore', $hint->id);
    expect($hint->refresh()->dismissed_at)->toBeNull();
});

it('limits the list to the selected library', function () {
    $sewing = Pattern::factory()->create(['craft' => Craft::Sewing, 'title' => 'Shirt']);
    $knitting = Pattern::factory()->create(['craft' => Craft::Knitting, 'title' => 'Socke']);
    app(HintChecker::class)->refresh($sewing);
    app(HintChecker::class)->refresh($knitting);

    Livewire::withCookie(SelectedLibrary::COOKIE, 'sewing')->test(Hints::class)->assertSee('Shirt')->assertDontSee('Socke');
});

it('pins tiles with open hints and counts them in the sidebar', function () {
    $pattern = Pattern::factory()->create();
    Pattern::factory()->create(); // no hints computed
    app(HintChecker::class)->refresh($pattern);

    $this->get(route('library'))
        ->assertSeeHtml('data-hint-pin')
        ->assertSeeHtml('data-hints-count="1"')
        ->assertSee(route('hints'), false);

    $pattern->hints()->update(['dismissed_at' => now()]);
    $this->get(route('library'))->assertDontSeeHtml('data-hint-pin')->assertSeeHtml('data-hints-count="0"');
});

it('filters the grid by open hints', function () {
    $a = Pattern::factory()->create(['title' => 'Alpha']);
    Pattern::factory()->create(['title' => 'Beta']);
    app(HintChecker::class)->refresh($a);

    Livewire::withQueryParams(['hints' => '1'])->test(Library::class)
        ->assertSee('Alpha')->assertDontSee('Beta')
        ->assertSeeHtml('data-filter-chip="hints"');
});

it('shows open hints on the pattern page and can dismiss them there', function () {
    $pattern = Pattern::factory()->create();
    app(HintChecker::class)->refresh($pattern);
    $hint = $pattern->hints()->where('rule', 'missing_cover')->sole();

    Livewire::test(ShowPattern::class, ['pattern' => $pattern])
        ->assertSee(__('hints.rules.missing_cover.title'))
        ->call('dismissHint', $hint->id)
        ->assertDontSee(__('hints.rules.missing_cover.title'));
});

it('refuses to dismiss a hint of another pattern on the pattern page', function () {
    $pattern = Pattern::factory()->create();
    $other = Pattern::factory()->create();
    app(HintChecker::class)->refresh($other);

    Livewire::test(ShowPattern::class, ['pattern' => $pattern])
        ->call('dismissHint', $other->hints()->first()->id)
        ->assertNotFound();
});

it('can rebuild all hints from the console', function () {
    Pattern::factory()->count(2)->create();

    $this->artisan('patterns:hints')->assertSuccessful();

    expect(PatternHint::count())->toBeGreaterThan(0);
});
