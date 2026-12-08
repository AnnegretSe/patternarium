<?php

use App\Livewire\Library;
use App\Models\Manufacturer;
use App\Models\Pattern;
use Livewire\Livewire;

/*
 * Ticket 27: the search sits behind a magnifier in the header; the filters have their own
 * toggle above the grid; the display controls keep their place when switching views.
 */

describe('magnifier in the header', function () {
    it('is on every page, labelled, and leads to the library with the search open', function (string $route) {
        $this->get(route($route))
            ->assertSee('data-search-button', false)
            ->assertSee('href="'.route('library', ['search' => 1]).'"', false)
            ->assertSee(__('layout.search.open'))
            ->assertSee('title="'.__('layout.search.hint').'"', false);
    })->with(['library', 'settings', 'inbox', 'hints']);

    it('toggles the search on click; the slash key only opens it', function () {
        $this->get(route('settings'))
            ->assertSee("x-on:click.prevent=\"go('toggle-search')\"", false)
            ->assertSee('x-on:keydown.slash.window="onSlash($event)"', false);

        Pattern::factory()->create();
        Livewire::test(Library::class)
            ->assertSeeHtml('x-on:toggle-search.window="toggleSearch()"')
            ->assertSeeHtml('x-on:open-search.window="openSearch()"');
    });
});

describe('search bar', function () {
    beforeEach(fn () => Pattern::factory()->create(['title' => 'Bluse Frieda']));

    it('is collapsed by default, with the filters', function () {
        Livewire::test(Library::class)
            ->assertSet('searchOpen', false)
            ->assertSet('filtersOpen', false)
            ->assertSeeHtml('data-search-bar="closed"')
            ->assertSeeHtml('data-filter-panel="closed"');
    });

    it('opens together with the filters when coming from the magnifier', function () {
        Livewire::withQueryParams(['search' => '1'])->test(Library::class)
            ->assertSet('searchOpen', true)
            ->assertSet('filtersOpen', true)
            ->assertSeeHtml('data-search-bar="open"')
            ->assertSeeHtml('data-filter-panel="open"');
    });

    it('stays open while a search is active, so nothing filters unseen', function () {
        Livewire::withQueryParams(['q' => 'frieda'])->test(Library::class)
            ->assertSet('searchOpen', true)
            ->assertSee('Bluse Frieda')
            ->assertSeeHtml('data-filter-chip="q"');
    });

    it('closes on Esc only when the field is empty', function () {
        Livewire::test(Library::class)->assertSeeHtml("x-on:keydown.escape=\"if (\$event.target.value === '') closeSearch()\"");
    });
});

describe('filter toggle', function () {
    it('sits in the controls row and shows the filters independently of the search', function () {
        Pattern::factory()->create(['manufacturer_id' => Manufacturer::create(['name' => 'nadelwerk'])->id]);

        Livewire::test(Library::class)
            ->assertSeeHtml('data-filter-toggle')
            ->assertSeeHtml('aria-controls="filter-panel"')
            ->set('filtersOpen', true)
            ->assertSet('searchOpen', false)
            ->assertSeeHtml('data-filter-panel="open"')
            ->assertSeeHtml('id="filter-manufacturer"');
    });

    it('stays reachable when no pattern matches', function () {
        Pattern::factory()->create(['title' => 'Bluse']);

        Livewire::test(Library::class)->set('q', 'Hose')
            ->assertSeeHtml('data-empty-state="pincushion"')
            ->assertSeeHtml('data-filter-toggle');
    });

    it('is not shown in an empty library', function () {
        Livewire::test(Library::class)->assertDontSeeHtml('data-filter-toggle');
    });
});

describe('calm switch between grid and list', function () {
    it('keeps the view switch, tile size and help text in both views', function () {
        Pattern::factory()->create();

        $grid = Livewire::test(Library::class)
            ->assertSeeHtml('id="tile-size"')
            ->assertDontSeeHtml('id="tile-size" disabled')
            ->assertSee(__('library.keyboard_help'));

        $grid->set('view', 'list')
            ->assertSeeHtml('data-pattern-list')
            ->assertSeeHtml('data-display-controls')
            ->assertSeeHtml('data-filter-toggle')
            ->assertSeeHtml('id="tile-size" disabled')
            ->assertSee(__('library.display.size_grid_only'))
            ->assertSee(__('library.keyboard_help'));
    });
});
