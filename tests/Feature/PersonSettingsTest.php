<?php

use App\Livewire\Library;
use App\Livewire\LibrarySwitcher;
use App\Livewire\People;
use App\Livewire\Settings;
use App\Models\User;
use App\Support\Login;
use App\Support\Preferences;
use Illuminate\Support\Facades\Cookie;
use Livewire\Livewire;

/*
 * Release 2, ticket 12: while the login is on, language, theme, paper texture, the
 * selected library, the view and the tile size belong to the person, not the browser
 * (SPEC: Login und Personen). Without login they stay in cookies.
 */

function switchLoginOn(string $name = 'Anni'): User
{
    $manager = Login::manager();
    Login::enable($manager, $name, 'geheim123');

    return $manager->refresh();
}

function settingsPerson(string $name): User
{
    return User::factory()->create(['name' => $name, 'password' => 'passwort1']);
}

describe('without login', function () {
    it('keeps the settings in cookies', function () {
        Livewire::test(Settings::class)->set('theme', 'dark');

        expect(Cookie::queued('theme')?->getValue())->toBe('dark')
            ->and(Login::manager()->refresh()->settings)->toBeNull();
    });

    it('reads the settings from cookies', function () {
        $this->withUnencryptedCookie('theme', 'dark')
            ->get(route('library'))
            ->assertSee('data-theme="dark"', false);
    });
});

describe('with login', function () {
    it('stores the settings with the signed-in person instead of a cookie', function () {
        $anni = switchLoginOn();
        $this->actingAs($anni);

        Livewire::test(Settings::class)
            ->set('theme', 'dark')
            ->set('texture', false);

        expect(Cookie::queued('theme'))->toBeNull()
            ->and(Cookie::queued('texture'))->toBeNull()
            ->and($anni->refresh()->settings)->toMatchArray(['theme' => 'dark', 'texture' => 'off']);
    });

    it('gives each person their own theme and language', function () {
        $anni = switchLoginOn();
        $bea = settingsPerson('Bea');
        $anni->forceFill(['settings' => ['theme' => 'dark', 'locale' => 'en']])->save();

        // Bea first: setLocale() also changes the configured default for later requests of this test.
        $this->actingAs($bea)->get(route('library'))
            ->assertSee('data-theme="system"', false)
            ->assertSee('lang="de"', false);

        $this->actingAs($anni)->get(route('library'))
            ->assertSee('data-theme="dark"', false)
            ->assertSee('lang="en"', false);
    });

    it('ignores the browser cookies while someone is signed in', function () {
        $anni = switchLoginOn();
        $anni->forceFill(['settings' => ['theme' => 'light']])->save();

        $this->actingAs($anni)
            ->withUnencryptedCookie('theme', 'dark')
            ->get(route('library'))
            ->assertSee('data-theme="light"', false);
    });

    it('stores the language with the person', function () {
        $anni = switchLoginOn();
        $this->actingAs($anni);

        Livewire::test(Settings::class)->set('language', 'en');

        expect($anni->refresh()->settings['locale'] ?? null)->toBe('en')
            ->and(Cookie::queued('locale'))->toBeNull();
    });

    it('remembers library, view and tile size per person', function () {
        $anni = switchLoginOn();
        $bea = settingsPerson('Bea');

        $this->actingAs($anni);
        Livewire::test(LibrarySwitcher::class)->call('select', 'knitting');
        Livewire::test(Library::class)->set('view', 'list')->set('tileSize', 'large');

        expect($anni->refresh()->settings)->toMatchArray([
            'library' => 'knitting',
            'library_view' => 'list',
            'tile_size' => 'large',
        ]);

        $this->actingAs($anni);
        Livewire::test(Library::class)->assertSet('view', 'list')->assertSet('tileSize', 'large');

        $this->actingAs($bea);
        Livewire::test(Library::class)->assertSet('view', 'grid')->assertSet('tileSize', 'medium');
        expect(Preferences::get('library'))->toBeNull();
    });

    it('starts new people with the defaults', function () {
        switchLoginOn();
        $bea = settingsPerson('Bea');

        $this->actingAs($bea)->get(route('settings'))
            ->assertSee('data-theme="system"', false)
            ->assertSee('data-texture="on"', false);
        expect($bea->settings)->toBeNull();
    });

    it('uses the browser cookies on the sign-in page', function () {
        $anni = switchLoginOn();
        $anni->forceFill(['settings' => ['theme' => 'light']])->save();

        $this->withUnencryptedCookie('theme', 'dark')
            ->get(route('login'))
            ->assertSee('data-theme="dark"', false);
    });
});

describe('switching the login on', function () {
    it('hands the current browser settings to the managing person', function () {
        Livewire::withCookies([
            'theme' => 'dark',
            'locale' => 'en',
            'texture' => 'off',
            'library' => 'crochet',
            'library_view' => 'list',
            'tile_size' => 'small',
        ])->test(People::class)
            ->set('name', 'Anni')
            ->set('password', 'geheim123')
            ->set('password_confirmation', 'geheim123')
            ->call('enable')
            ->assertHasNoErrors();

        expect(Login::manager()->settings)->toMatchArray([
            'theme' => 'dark',
            'locale' => 'en',
            'texture' => 'off',
            'library' => 'crochet',
            'library_view' => 'list',
            'tile_size' => 'small',
        ]);
    });

    it('ignores invalid cookie values when handing them over', function () {
        Livewire::withCookies(['theme' => 'neon', 'tile_size' => 'huge', 'locale' => 'en'])
            ->test(People::class)
            ->set('name', 'Anni')
            ->set('password', 'geheim123')
            ->set('password_confirmation', 'geheim123')
            ->call('enable')
            ->assertHasNoErrors();

        expect(Login::manager()->settings)->toBe(['locale' => 'en']);
    });
});

describe('switching the login off', function () {
    it('keeps using the managing person\'s settings', function () {
        $manager = switchLoginOn();
        $manager->forceFill(['settings' => ['theme' => 'dark']])->save();
        Login::disable();

        expect(Preferences::get('theme'))->toBe('dark');

        Livewire::test(Settings::class)->set('theme', 'light');

        expect($manager->fresh()->settings['theme'])->toBe('light');
    });

    it('leaves the settings in cookies when the login was never on', function () {
        Livewire::test(Settings::class)->set('theme', 'dark');

        expect(Login::manager()->fresh()->settings)->toBeNull();
    });
});
