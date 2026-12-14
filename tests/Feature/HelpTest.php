<?php

use App\Help\UserGuide;

/*
 * Release 4.1, ticket 02: the user guide. One source in docs/ for GitHub and the app; the
 * help page renders it in the interface language and serves its screenshots itself.
 */

/** @return list<string> */
function guideImages(string $language): array
{
    preg_match_all('#\]\((screenshots/[^)]+)\)#', file_get_contents(UserGuide::path($language)), $m);

    return $m[1];
}

it('shows the guide in the interface language', function (string $language, string $heading, string $anchor) {
    $this->withUnencryptedCookie('locale', $language)
        ->get(route('help'))
        ->assertOk()
        ->assertSee($heading)
        ->assertSee('id="'.$anchor.'"', escape: false);
})->with([
    ['de', 'Ein Muster anlegen', 'ein-muster-anlegen'],
    ['en', 'Creating a pattern', 'creating-a-pattern'],
]);

it('shows the other language on request', function () {
    $this->withUnencryptedCookie('locale', 'de')
        ->get(route('help', ['language' => 'en']))
        ->assertSee('Creating a pattern')
        ->assertDontSee('Ein Muster anlegen');
});

it('points the language links and screenshots at the app', function () {
    $this->get(route('help', ['language' => 'de']))
        ->assertSee('href="'.e(route('help', ['language' => 'en'])).'"', escape: false)
        ->assertSee('src="'.e(route('help.screenshot', ['language' => 'de', 'file' => 'library-grid.png'])).'"', escape: false)
        ->assertDontSee('src="screenshots/', escape: false);
});

it('has a heading for every entry of the table of contents', function (string $language) {
    $html = app(UserGuide::class)->html($language);
    preg_match_all('#href="\#([^"]+)"#', $html, $links);

    expect($links[1])->not->toBeEmpty();
    foreach ($links[1] as $anchor) {
        // Browsers match the percent-encoded link (#%C3%BCberblick) with the id "überblick".
        expect($html)->toContain('id="'.rawurldecode($anchor).'"');
    }
})->with(['de', 'en']);

it('keeps both languages in step', function () {
    $structure = fn (string $language) => [
        'chapters' => preg_match_all('/^## /m', file_get_contents(UserGuide::path($language))),
        'images' => array_map(fn (string $path) => basename($path), guideImages($language)),
    ];

    expect($structure('de'))->toBe($structure('en'));
});

it('uses only screenshots that exist, in its own language', function (string $language) {
    expect(guideImages($language))->not->toBeEmpty();
    foreach (guideImages($language) as $path) {
        expect($path)->toStartWith("screenshots/{$language}/")
            ->and(base_path("docs/{$path}"))->toBeFile();
    }
})->with(['de', 'en']);

it('serves the screenshots as PNG', function () {
    $this->get(route('help.screenshot', ['language' => 'en', 'file' => 'settings.png']))
        ->assertOk()
        ->assertHeader('Content-Type', 'image/png')
        ->assertHeader('X-Content-Type-Options', 'nosniff');
});

it('serves nothing else from docs', function (string $language, string $file) {
    $this->get("/help/screenshots/{$language}/{$file}")->assertNotFound();
})->with([
    ['fr', 'settings.png'],
    ['en', 'missing.png'],
    ['en', 'SETTINGS.png'],
    ['en', '..%2F..%2FSPEC.md'],
    ['en', 'settings.svg'],
]);

it('builds the same anchors as GitHub', function () {
    expect(UserGuide::slug('Wo stelle ich <em>was</em> ein?'))->toBe('wo-stelle-ich-was-ein')
        ->and(UserGuide::slug('Überblick'))->toBe('überblick')
        ->and(UserGuide::slug('Where do I set what'))->toBe('where-do-i-set-what');
});

it('links the help from the header and the settings', function () {
    $help = 'href="'.route('help').'"';

    $this->get(route('library'))->assertSee($help, escape: false);
    $this->get(route('settings'))->assertSee($help, escape: false)->assertSee(__('help.open'));
});
