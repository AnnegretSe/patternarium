<?php

use App\Enums\Craft;
use App\Models\Pattern;

it('shows an empty state when there are no patterns', function () {
    $this->get(route('library'))
        ->assertOk()
        ->assertSee(__('library.empty.title'))
        ->assertDontSee('data-pattern-tile', false);
});

it('shows every pattern as a tile with placeholder and title', function () {
    Pattern::factory()->create(['title' => 'Summer Dress', 'craft' => Craft::Sewing]);
    Pattern::factory()->create(['title' => 'Granny Square', 'craft' => Craft::Crochet]);

    $response = $this->get(route('library'))
        ->assertOk()
        ->assertSee('Summer Dress')
        ->assertSee('Granny Square')
        ->assertSee('data-tile-placeholder', false)
        ->assertDontSee(__('library.empty.title'));

    expect(substr_count($response->getContent(), 'data-pattern-tile'))->toBe(2);
});

it('lists the newest pattern first', function () {
    Pattern::factory()->create(['title' => 'Older', 'created_at' => now()->subDay()]);
    Pattern::factory()->create(['title' => 'Newer']);

    $this->get(route('library'))->assertSeeInOrder(['Newer', 'Older']);
});

it('escapes pattern titles', function () {
    Pattern::factory()->create(['title' => '<script>alert(1)</script>']);

    $this->get(route('library'))
        ->assertDontSee('<script>alert(1)</script>', false)
        ->assertSee('<script>alert(1)</script>');
});

it('has a plus menu in the header with every entry enabled', function () {
    $html = $this->get(route('library'))->assertOk()->getContent();

    expect($html)
        ->toContain('data-plus-menu')
        ->toContain('href="'.route('patterns.create').'"')
        ->toContain('href="'.route('categories.create').'"')
        ->toContain('href="'.route('tags.create').'"')
        ->toContain('href="'.route('inbox').'"')
        ->toContain('href="'.route('import').'"')
        ->toContain(e(__('layout.plus.pattern')))
        ->toContain(e(__('layout.plus.import_folder')))
        ->toContain(e(__('layout.plus.inbox_files')))
        ->toContain(e(__('layout.plus.category')))
        ->toContain(e(__('layout.plus.tag')))
        ->not->toContain('aria-disabled="true"');
});
