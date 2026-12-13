<?php

use App\Enums\Craft;
use App\Livewire\CreatePattern;
use App\Livewire\LibrarySwitcher;
use App\Models\Pattern;
use App\Support\SelectedLibrary;
use Illuminate\Support\Facades\Cookie;
use Livewire\Livewire;

beforeEach(function () {
    Pattern::factory()->create(['title' => 'Wrap Dress', 'craft' => Craft::Sewing]);
    Pattern::factory()->create(['title' => 'Cable Hat', 'craft' => Craft::Knitting]);
    Pattern::factory()->create(['title' => 'Amigurumi Fox', 'craft' => Craft::Crochet]);
});

it('shows all libraries on the very first visit', function () {
    $this->get(route('library'))
        ->assertSee('Wrap Dress')
        ->assertSee('Cable Hat')
        ->assertSee('Amigurumi Fox');
});

it('shows only patterns of the remembered library', function () {
    $this->withUnencryptedCookie(SelectedLibrary::COOKIE, 'knitting')
        ->get(route('library'))
        ->assertSee('Cable Hat')
        ->assertDontSee('Wrap Dress')
        ->assertDontSee('Amigurumi Fox');
});

it('falls back to all for an unknown remembered value', function () {
    $this->withUnencryptedCookie(SelectedLibrary::COOKIE, 'embroidery')
        ->get(route('library'))
        ->assertSee('Wrap Dress')
        ->assertSee('Cable Hat');
});

it('shows the library icon on tiles only when all libraries are shown', function () {
    $all = $this->get(route('library'))->getContent();
    expect(substr_count($all, 'data-craft-icon'))->toBe(3)
        ->and($all)->toContain(e(__('crafts.crochet')));

    $sewing = $this->withUnencryptedCookie(SelectedLibrary::COOKIE, 'sewing')
        ->get(route('library'))->getContent();
    expect($sewing)->not->toContain('data-craft-icon');
});

it('offers every library and "all" in the header and marks the current one', function () {
    $html = $this->withUnencryptedCookie(SelectedLibrary::COOKIE, 'crochet')
        ->get(route('settings'))
        ->assertSeeLivewire(LibrarySwitcher::class)
        ->assertSeeInOrder([__('crafts.sewing'), __('crafts.knitting'), __('crafts.crochet'), __('crafts.plotting'), __('library.all')])
        ->getContent();

    expect(substr_count($html, 'aria-pressed="true"'))->toBe(1)
        ->and($html)->toMatch('/aria-pressed="true"[^>]*>\s*<svg[^>]*data-library-switch-icon[^>]*>.*?<\/svg>\s*'.preg_quote(e(__('crafts.crochet')), '/').'/s');
});

it('remembers the selection and returns to the library', function (string $choice) {
    Livewire::test(LibrarySwitcher::class)
        ->call('select', $choice)
        ->assertHasNoErrors()
        ->assertRedirect(route('library'));

    expect(Cookie::queued(SelectedLibrary::COOKIE)?->getValue())->toBe($choice);
})->with(['sewing', 'knitting', 'crochet', 'plotting', 'all']);

it('shows the plotting library with its cutting blade icon (release 3)', function () {
    Pattern::factory()->create(['title' => 'Star Bundle', 'craft' => Craft::Plotting]);

    $html = $this->withUnencryptedCookie(SelectedLibrary::COOKIE, 'plotting')
        ->get(route('library'))
        ->assertSee('Star Bundle')
        ->assertDontSee('Wrap Dress')
        ->getContent();

    expect($html)->toMatch('/aria-pressed="true"[^>]*>\s*<svg[^>]*data-library-switch-icon[^>]*>.*?rotate\(35 12 12\).*?<\/svg>\s*'.preg_quote(e(__('crafts.plotting')), '/').'/s')
        ->and($html)->toContain('Anlässe')->toContain('Weihnachten');
});

it('ignores an unknown selection', function () {
    Livewire::test(LibrarySwitcher::class)
        ->call('select', 'embroidery')
        ->assertHasErrors(['selection'])
        ->assertNoRedirect();

    expect(Cookie::queued(SelectedLibrary::COOKIE))->toBeNull();
});

it('preselects the chosen library in the create form', function () {
    Livewire::withCookie(SelectedLibrary::COOKIE, 'crochet')
        ->test(CreatePattern::class)
        ->assertSet('craft', 'crochet');
});

it('requires choosing a library in the create form when all are shown', function () {
    Livewire::withCookie(SelectedLibrary::COOKIE, 'all')
        ->test(CreatePattern::class)
        ->assertSet('craft', '')
        ->set('title', 'Tote Bag')
        ->call('save')
        ->assertHasErrors(['craft' => 'required']);
});
