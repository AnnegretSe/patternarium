<?php

namespace App\Livewire;

use App\Enums\Theme;
use App\Support\Language;
use App\Support\PaperTexture;
use App\Support\Preferences;
use Illuminate\Contracts\View\View;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Settings extends Component
{
    public string $theme = '';

    public bool $texture = true;

    public string $language = '';

    public function mount(): void
    {
        $this->theme = Theme::fromCookie(Preferences::get(Theme::COOKIE))->value;
        $this->texture = PaperTexture::enabled();
        $this->language = app()->getLocale();
    }

    /** Every text on the page changes, so the page is loaded again in the new language. */
    public function updatedLanguage(): void
    {
        $this->validate(['language' => ['required', Rule::in(Language::SUPPORTED)]]);

        Preferences::put(Language::COOKIE, $this->language);

        $this->redirectRoute('settings');
    }

    public function updatedTexture(): void
    {
        $value = $this->texture ? 'on' : 'off';
        Preferences::put(PaperTexture::COOKIE, $value);

        $this->dispatch('texture-changed', texture: $value);
    }

    public function updatedTheme(): void
    {
        $this->validate(['theme' => ['required', Rule::enum(Theme::class)]]);

        Preferences::put(Theme::COOKIE, $this->theme);

        $this->dispatch('theme-changed', theme: $this->theme);
    }

    public function render(): View
    {
        return view('livewire.settings', [
            'themes' => Theme::cases(),
            'languages' => Language::SUPPORTED,
        ])->title(__('settings.title'));
    }
}
