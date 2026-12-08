<?php

use App\Enums\ContentType;
use App\Enums\PaperFormat;
use App\Files\FileProperties;
use App\Files\PatternFileStore;
use App\Hints\HintChecker;
use App\Livewire\Settings;
use App\Models\Pattern;
use App\Models\PatternFile;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;
use Tests\Support\DummyPdf;

it('speaks German by default and English when chosen', function () {
    $this->get(route('settings'))->assertSee('lang="de"', false)->assertSee('Einstellungen');

    $this->withUnencryptedCookie('locale', 'en')->get(route('settings'))
        ->assertSee('lang="en"', false)
        ->assertSee('Settings')
        ->assertDontSee('Einstellungen');
});

it('ignores an unknown language', function () {
    $this->withUnencryptedCookie('locale', 'fr')->get(route('settings'))->assertSee('lang="de"', false);
});

it('remembers the chosen language and reloads the page', function () {
    Livewire::test(Settings::class)
        ->assertSet('language', 'de')
        ->set('language', 'en')
        ->assertHasNoErrors()
        ->assertRedirect(route('settings'));

    expect(Cookie::queued('locale')?->getValue())->toBe('en');
});

it('refuses a language that does not exist', function () {
    Livewire::test(Settings::class)->set('language', 'xx')->assertHasErrors('language');

    expect(Cookie::queued('locale'))->toBeNull();
});

it('names each language in its own language', function () {
    $this->withUnencryptedCookie('locale', 'en')->get(route('settings'))->assertSee('Deutsch')->assertSee('English');
    $this->get(route('settings'))->assertSee('Deutsch')->assertSee('English');
});

it('shows no German on any page in English', function (string $route) {
    Pattern::factory()->create(['title' => 'Coat']);

    $html = $this->withUnencryptedCookie('locale', 'en')->get(route($route))->assertOk()->getContent();
    // Visible text only: no tags, scripts or attribute values.
    $text = strip_tags(preg_replace('#<(script|style)\b.*?</\1>#s', '', $html));

    // Words that only the German interface uses.
    foreach (['Bibliothek', 'Einstellungen', 'Muster', 'Kategorie', 'Hersteller', 'Eingang', 'Nacharbeiten', 'Abbrechen', 'Speichern', 'Datei', 'Übernehmen', 'Hinzufügen', 'Suche'] as $word) {
        expect($text)->not->toContain($word);
    }
})->with(['library', 'categories.create', 'import', 'inbox', 'patterns.create', 'settings', 'categories.index', 'settings.merge', 'tags.create', 'hints']);

it('shows no German on the detail and edit pages in English', function (string $route) {
    Storage::fake(PatternFile::DISK);
    $pattern = Pattern::factory()->create(['title' => 'Coat']);
    app(PatternFileStore::class)->store($pattern, DummyPdf::upload('coat.pdf'), new FileProperties(ContentType::Combined, PaperFormat::A0, true, true));
    app(HintChecker::class)->refresh($pattern);
    $pattern->comments()->create(['body' => 'Nice']);

    $html = $this->withUnencryptedCookie('locale', 'en')->get(route($route, $pattern))->assertOk()->getContent();
    $text = strip_tags(preg_replace('#<(script|style)\b.*?</\1>#s', '', $html));

    foreach (['Bibliothek', 'Muster', 'Kategorie', 'Hersteller', 'Hinweis', 'Kommentar', 'Datei', 'Ebenen', 'Anleitung', 'Schnittbogen', 'Löschen', 'Bearbeiten', 'Speichern', 'geraten'] as $word) {
        expect($text)->not->toContain($word);
    }
})->with(['patterns.show', 'patterns.edit']);
