<?php

use App\Enums\Craft;
use App\Livewire\CreatePattern;
use App\Models\Pattern;
use Livewire\Livewire;

it('shows the create form', function () {
    $this->get(route('patterns.create'))
        ->assertOk()
        ->assertSeeLivewire(CreatePattern::class)
        ->assertSee(__('patterns.create.title'))
        ->assertSee(__('crafts.sewing'))
        ->assertSee(__('crafts.knitting'))
        ->assertSee(__('crafts.crochet'));
});

it('creates a pattern and returns to the library', function () {
    Livewire::test(CreatePattern::class)
        ->set('craft', 'knitting')
        ->set('title', 'Raglan Sweater')
        ->call('save')
        ->assertHasNoErrors()
        ->assertRedirect(route('library'));

    $pattern = Pattern::sole();
    expect($pattern->title)->toBe('Raglan Sweater')
        ->and($pattern->craft)->toBe(Craft::Knitting);
});

it('trims the title', function () {
    Livewire::test(CreatePattern::class)
        ->set('craft', 'sewing')
        ->set('title', '  Blouse  ')
        ->call('save');

    expect(Pattern::sole()->title)->toBe('Blouse');
});

it('requires a title', function (string $title) {
    Livewire::test(CreatePattern::class)
        ->set('craft', 'sewing')
        ->set('title', $title)
        ->call('save')
        ->assertHasErrors(['title' => 'required'])
        ->assertSee(__('validation.required', ['attribute' => __('patterns.fields.title')]));

    expect(Pattern::count())->toBe(0);
})->with(['empty' => '', 'whitespace' => '   ']);

it('requires a library', function () {
    Livewire::test(CreatePattern::class)
        ->set('title', 'Blouse')
        ->call('save')
        ->assertHasErrors(['craft' => 'required'])
        ->assertSee(__('validation.required', ['attribute' => __('patterns.fields.craft')]));

    expect(Pattern::count())->toBe(0);
});

it('rejects an unknown library', function () {
    Livewire::test(CreatePattern::class)
        ->set('craft', 'embroidery')
        ->set('title', 'Blouse')
        ->call('save')
        ->assertHasErrors(['craft']);

    expect(Pattern::count())->toBe(0);
});

it('limits the title length', function () {
    Livewire::test(CreatePattern::class)
        ->set('craft', 'sewing')
        ->set('title', str_repeat('a', 256))
        ->call('save')
        ->assertHasErrors(['title' => 'max']);
});
