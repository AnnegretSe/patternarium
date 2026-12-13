<?php

use App\Enums\DesignStyle;
use App\Livewire\Settings;
use App\Support\Login;
use Illuminate\Support\Facades\Cookie;
use Livewire\Livewire;

/*
 * Release 3, ticket 02: a third theme "Garnkorb" (SPEC: Gestaltung, "Drittes Theme Garnkorb").
 * Soft and cosy, lavender & mint, a ball of yarn as logo, a row of stitches as divider and a
 * knit texture in the background. Chosen like Atelier; data-style="garnkorb" on <html>.
 * The contrast of both modes is checked in LibraryDisplayTest.
 */

it('offers garnkorb as third design in the settings', function () {
    $this->get(route('settings'))
        ->assertOk()
        ->assertSeeInOrder([
            DesignStyle::Steampunk->label(),
            DesignStyle::Atelier->label(),
            DesignStyle::Garnkorb->label(),
        ]);
});

it('stores garnkorb and renders it on every page', function () {
    Livewire::test(Settings::class)
        ->set('style', 'garnkorb')
        ->assertHasNoErrors()
        ->assertDispatched('style-changed', style: 'garnkorb');

    expect(Cookie::queued('style')?->getValue())->toBe('garnkorb');

    $this->withUnencryptedCookie('style', 'garnkorb')
        ->get(route('library'))
        ->assertOk()
        ->assertSee('data-style="garnkorb"', false)
        ->assertSee('logo-yarn', false);
});

it('keeps garnkorb with the person while the login is on and uses it on the sign-in page', function () {
    $manager = Login::manager();
    Login::enable($manager, 'Anni', 'geheim123');
    $this->actingAs($manager->refresh());

    Livewire::test(Settings::class)->set('style', 'garnkorb');

    expect($manager->refresh()->settings['style'])->toBe('garnkorb');

    auth()->logout();
    $this->withUnencryptedCookie('style', 'garnkorb')
        ->get(route('login'))
        ->assertOk()
        ->assertSee('data-style="garnkorb"', false)
        ->assertSee('logo-yarn', false);
});

it('names the texture switch after the knit texture in garnkorb', function () {
    $this->withUnencryptedCookie('style', 'garnkorb')
        ->get(route('settings'))
        ->assertSee(__('settings.appearance.textures.garnkorb.label'))
        ->assertDontSee(__('settings.appearance.textures.steampunk.label'));

    Livewire::withCookies(['style' => 'steampunk'])
        ->test(Settings::class)
        ->assertSee(__('settings.appearance.textures.steampunk.label'))
        ->set('style', 'garnkorb')
        ->assertSee(__('settings.appearance.textures.garnkorb.label'))
        ->set('style', 'atelier')
        ->assertDontSee(__('settings.appearance.textures.garnkorb.label'));
});

it('defines tokens, Nunito, the knit texture and the stitch-row divider in the stylesheet', function () {
    $css = file_get_contents(resource_path('css/app.css'));
    $package = file_get_contents(base_path('package.json'));

    expect($css)->toContain(":root[data-style='garnkorb'] {")
        ->and($css)->toContain(":root[data-style='garnkorb'][data-theme='dark'] {")
        ->and($css)->toContain(":root[data-style='garnkorb'][data-theme='system'] {")
        ->and($css)->toContain('@fontsource/nunito')
        ->and($css)->toContain("[data-style='garnkorb'] .font-serif")
        ->and($css)->toContain("html[data-style='garnkorb']:not([data-texture='off'])")
        ->and($css)->toContain("[data-style='garnkorb'] .ornament-divider")
        ->and($css)->toContain("[data-style='garnkorb'] .logo-yarn")
        ->and($package)->toContain('@fontsource/nunito');
});

it('keeps the lavender fill with dark text in dark mode too', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    foreach ([":root[data-style='garnkorb'] {", ":root[data-style='garnkorb'][data-theme='dark'] {"] as $selector) {
        $block = substr($css, strpos($css, $selector));
        $block = substr($block, 0, strpos($block, '}'));

        expect($block)->toContain('--theme-brass: #b8a6e0;')
            ->and($block)->toContain('--theme-on-brass: #231c3a;');
    }
});

it('switches no steampunk decoration on in garnkorb', function () {
    $css = file_get_contents(resource_path('css/app.css'));

    // Every steampunk ornament is gated by data-style="steampunk", so it is off in garnkorb.
    preg_match_all('/^\s*([^{}\n]*(?:rivets::before|label-plate|frame-brass|brass-rail::after|tile-corner::after|\.bg-brass)[^{}\n]*)\{/m', $css, $matches);
    foreach ($matches[1] as $selector) {
        expect($selector)->toContain("[data-style='steampunk']");
    }

    $this->withUnencryptedCookie('style', 'garnkorb')
        ->get(route('settings'))
        ->assertSee('data-style="garnkorb"', false)
        ->assertDontSee('data-style="steampunk"', false);
});
