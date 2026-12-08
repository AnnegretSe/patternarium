<?php

use App\Enums\Craft;
use App\Livewire\ShowPattern;
use App\Models\Category;
use App\Models\Manufacturer;
use App\Models\Pattern;
use App\Models\Tag;
use Livewire\Livewire;

/*
 * Ticket 28: layout of the detail page, as agreed with the user on 2026-12-08.
 */

function detailPattern(): Pattern
{
    $pattern = Pattern::factory()->create([
        'craft' => Craft::Sewing,
        'title' => 'Bluse Lotte',
        'manufacturer_id' => Manufacturer::create(['name' => 'nadelwerk'])->id,
    ]);
    $tops = Category::create(['craft' => Craft::Sewing, 'name_de' => 'Oberteile', 'name_en' => 'Tops']);
    $blouses = Category::create(['craft' => Craft::Sewing, 'parent_id' => $tops->id, 'name_de' => 'Blusen', 'name_en' => 'Blouses']);
    $pattern->categories()->attach($blouses);
    $pattern->tags()->attach(Tag::create(['name_de' => 'Bubikragen', 'name_en' => 'Peter Pan collar']));

    return $pattern;
}

it('puts library and categories above the title, then manufacturer, edit, tags and hints', function () {
    $pattern = detailPattern();
    $pattern->hints()->create(['rule' => 'missing_cover']);

    $this->get(route('patterns.show', $pattern))->assertSeeInOrder([
        'data-pattern-context',
        Craft::Sewing->label(),
        'Oberteile',
        'Blusen',
        '<h1',
        'Bluse Lotte',
        'data-pattern-manufacturer',
        'nadelwerk',
        route('patterns.edit', $pattern),
        'data-pattern-tags',
        'Bubikragen',
        'data-pattern-hints',
    ], false);
});

it('links every category into the library', function () {
    $pattern = detailPattern();
    $blouses = Category::where('name_de', 'Blusen')->first();

    $this->get(route('patterns.show', $pattern))
        ->assertSee('href="'.route('library', ['category' => $blouses->id]).'"', false);
});

it('orders the sections files, comments, images and puts delete at the very bottom', function () {
    $pattern = detailPattern();

    $this->get(route('patterns.show', $pattern))->assertSeeInOrder([
        'id="files-heading"',
        'id="comments-heading"',
        'id="images-heading"',
        'data-pattern-delete',
    ], false);
});

it('collapses the hints by default and shows how many there are', function () {
    $pattern = detailPattern();
    $pattern->hints()->create(['rule' => 'missing_cover']);
    $pattern->hints()->create(['rule' => 'no_files']);

    Livewire::test(ShowPattern::class, ['pattern' => $pattern])
        ->assertSet('hintsOpen', false)
        ->assertSeeHtml('aria-controls="pattern-hints"')
        ->assertSeeHtml('aria-expanded="false"')
        ->assertSeeHtml('data-hints-count="2"')
        ->assertSeeHtml('data-hints-list="closed"')
        ->set('hintsOpen', true)
        ->assertSeeHtml('data-hints-list="open"');
});

it('shows no hints box without open hints', function () {
    Livewire::test(ShowPattern::class, ['pattern' => detailPattern()])->assertDontSeeHtml('data-pattern-hints');
});

it('enlarges the cover on click', function () {
    $pattern = detailPattern();
    $image = $pattern->images()->create(['original_name' => 'lotte.jpg', 'storage_path' => "{$pattern->id}/images/1.jpg"]);
    $pattern->update(['cover_image_id' => $image->id]);

    $this->get(route('patterns.show', $pattern))
        ->assertSee('data-pattern-cover', false)
        ->assertSee(__('images.open_named', ['name' => 'lotte.jpg']), false);
});
