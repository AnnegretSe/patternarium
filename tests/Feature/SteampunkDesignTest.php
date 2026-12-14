<?php

use App\Models\Pattern;
use App\Support\Login;

/*
 * Release 2, ticket 02: more steampunk (SPEC: Gestaltung). Work pages get rivets, label
 * plates and gear dividers; showcase pages (detail, sign-in) get brass frames. All of it
 * hangs off data-style="steampunk" on <html>, so ticket 03 can switch it off per theme.
 */

it('marks every page with the steampunk style and shows the sewing machine logo', function () {
    $this->get(route('library'))
        ->assertOk()
        ->assertSee('data-style="steampunk"', false)
        ->assertSee('brass-rail', false)
        ->assertSee('logo-machine', false);
});

it('frames the detail page like a showcase', function () {
    $pattern = Pattern::factory()->create(['title' => 'Kleid Lindgard']);

    $response = $this->get(route('patterns.show', $pattern))->assertOk();

    expect(substr_count($response->getContent(), 'frame-double'))->toBe(3);
});

it('gives work pages rivets, label plates and a gear divider', function () {
    $this->get(route('settings'))
        ->assertOk()
        ->assertSee('rivets', false)
        ->assertSee('label-plate', false)
        ->assertSee('ornament-divider', false);
});

it('shows the sign-in page as a showcase with framed person tiles', function () {
    Login::enable(Login::manager(), 'Anni', 'geheim123');

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('data-style="steampunk"', false)
        ->assertSee('logo-machine', false)
        ->assertSee('frame-brass', false)
        ->assertSee('frame-double', false);
});

it('bundles the Victorian heading font and no longer Libre Baskerville', function () {
    $css = file_get_contents(resource_path('css/app.css'));
    $package = file_get_contents(base_path('package.json'));

    expect($css)->toContain('@fontsource/im-fell-english-sc')
        ->and($css)->toContain("--font-serif: 'IM Fell English SC'")
        ->and($css)->not->toContain('libre-baskerville')
        ->and($package)->toContain('@fontsource/im-fell-english-sc')
        ->and($package)->not->toContain('libre-baskerville');
});

it('keeps the decoration switchable per theme', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    foreach (['.rivets::before', '.label-plate', '.frame-brass', '.frame-double', '.brass-rail::after', '.tile-corner::after', '.bg-brass'] as $selector) {
        expect($css)->toContain("[data-style='steampunk'] {$selector}");
    }
});

/*
 * Release 4.1.1: the Victorian font was reported as hard to read. It stays where it is
 * large (logo, page titles); tile titles and small headings use the readable sans.
 */
it('sets tile titles and small headings in the readable sans', function () {
    $css = file_get_contents(resource_path('css/app.css'));
    expect($css)->toMatch("/\\[data-style='steampunk'\\] \\.heading-plain \\{\\s*font-family: var\\(--font-sans\\);/");

    Pattern::factory()->create(['title' => 'Bluse Kaffeeklatsch']);

    $this->get(route('library'))
        ->assertSee('data-tile-title class="heading-plain', false);
    $this->get(route('patterns.create'))
        ->assertSee('label-plate heading-plain text-lg', false);
});
