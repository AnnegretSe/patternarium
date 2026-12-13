<?php

use App\Enums\DesignStyle;
use App\Livewire\Settings;
use App\Support\Login;
use Illuminate\Support\Facades\Cookie;
use Livewire\Livewire;

/*
 * Release 2, ticket 03: a second theme "Atelier" (SPEC: Gestaltung, "Zweites Theme Atelier").
 * Chosen in the settings independently of the colour mode; stored like every preference
 * (per person while the login is on, otherwise in the browser). It sets data-style on <html>,
 * which switches the steampunk decoration off.
 */

it('uses the steampunk style by default', function () {
    $this->get(route('library'))
        ->assertOk()
        ->assertSee('data-style="steampunk"', false);
});

it('renders the style stored in the cookie and ignores invalid values', function () {
    $this->withUnencryptedCookie('style', 'atelier')
        ->get(route('library'))
        ->assertSee('data-style="atelier"', false);

    $this->withUnencryptedCookie('style', 'neon')
        ->get(route('library'))
        ->assertSee('data-style="steampunk"', false);
});

it('offers the design next to the colour mode in the settings', function () {
    $this->get(route('settings'))
        ->assertOk()
        ->assertSee(__('settings.appearance.style'))
        ->assertSee(DesignStyle::Steampunk->label())
        ->assertSee(DesignStyle::Atelier->label())
        ->assertSee(__('settings.appearance.theme'));
});

it('stores the chosen design and switches it without reloading', function () {
    Livewire::test(Settings::class)
        ->set('style', 'atelier')
        ->assertHasNoErrors()
        ->assertDispatched('style-changed', style: 'atelier');

    expect(Cookie::queued('style')?->getValue())->toBe('atelier');
});

it('rejects an unknown design', function () {
    Livewire::test(Settings::class)
        ->set('style', 'neon')
        ->assertHasErrors(['style']);

    expect(Cookie::queued('style'))->toBeNull();
});

it('keeps the design with the person while the login is on', function () {
    $manager = Login::manager();
    Login::enable($manager, 'Anni', 'geheim123');
    $this->actingAs($manager->refresh());

    Livewire::test(Settings::class)->set('style', 'atelier');

    expect(Cookie::queued('style'))->toBeNull()
        ->and($manager->refresh()->settings['style'])->toBe('atelier');
    $this->get(route('library'))->assertSee('data-style="atelier"', false);
});

it('uses the browser design on the sign-in page', function () {
    Login::enable(Login::manager(), 'Anni', 'geheim123');

    $this->withUnencryptedCookie('style', 'atelier')
        ->get(route('login'))
        ->assertOk()
        ->assertSee('data-style="atelier"', false)
        ->assertSee('logo-spool', false);
});

it('shows a thread spool as logo in the atelier style', function () {
    $this->withUnencryptedCookie('style', 'atelier')
        ->get(route('library'))
        ->assertSee('logo-spool', false);
});

it('hides the paper texture option in the atelier style, which has no texture', function () {
    $this->withUnencryptedCookie('style', 'atelier')
        ->get(route('settings'))
        ->assertDontSee(__('settings.appearance.textures.steampunk.label'))
        ->assertDontSee(__('settings.appearance.textures.garnkorb.label'));

    $this->withUnencryptedCookie('style', 'steampunk')
        ->get(route('settings'))
        ->assertSee(__('settings.appearance.textures.steampunk.label'));
});

it('defines plain fonts, flat lines and no texture for atelier in the stylesheet', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    expect($css)->toContain(":root[data-style='atelier'] {")
        ->and($css)->toContain(":root[data-style='atelier'][data-theme='dark'] {")
        ->and($css)->toContain("[data-style='atelier'] .font-serif")
        ->and($css)->toContain("html[data-style='atelier']")
        ->and($css)->toContain("[data-style='atelier'] .seam");
});
