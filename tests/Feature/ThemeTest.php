<?php

use App\Livewire\Settings;
use Illuminate\Support\Facades\Cookie;
use Livewire\Livewire;

it('follows the system theme by default', function () {
    $this->get(route('library'))
        ->assertOk()
        ->assertSee('data-theme="system"', false);
});

it('renders the theme stored in the cookie', function (string $theme) {
    $this->withUnencryptedCookie('theme', $theme)
        ->get(route('library'))
        ->assertSee('data-theme="'.$theme.'"', false);
})->with(['light', 'dark']);

it('ignores an invalid theme cookie', function () {
    $this->withUnencryptedCookie('theme', 'neon')
        ->get(route('library'))
        ->assertSee('data-theme="system"', false);
});

it('shows the settings page', function () {
    $this->get(route('settings'))
        ->assertOk()
        ->assertSeeLivewire(Settings::class)
        ->assertSee(__('settings.appearance.title'));
});

it('stores the chosen theme in a cookie', function () {
    Livewire::test(Settings::class)
        ->set('theme', 'dark')
        ->assertHasNoErrors()
        ->assertDispatched('theme-changed', theme: 'dark');

    expect(Cookie::queued('theme')?->getValue())->toBe('dark');
});

it('rejects an unknown theme', function () {
    Livewire::test(Settings::class)
        ->set('theme', 'neon')
        ->assertHasErrors(['theme']);

    expect(Cookie::queued('theme'))->toBeNull();
});
