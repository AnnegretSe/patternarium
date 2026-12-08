<?php

namespace App\Livewire;

use App\Enums\Theme;
use App\Support\PaperTexture;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\Rule;
use Livewire\Component;

class Settings extends Component
{
    /** Five years: the choice belongs to this browser until changed. */
    private const COOKIE_MINUTES = 60 * 24 * 365 * 5;

    public string $theme = '';

    public bool $texture = true;

    public function mount(): void
    {
        $this->theme = Theme::fromCookie(request()->cookie(Theme::COOKIE))->value;
        $this->texture = PaperTexture::enabled();
    }

    public function updatedTexture(): void
    {
        $value = $this->texture ? 'on' : 'off';
        Cookie::queue(PaperTexture::COOKIE, $value, self::COOKIE_MINUTES);

        $this->dispatch('texture-changed', texture: $value);
    }

    public function updatedTheme(): void
    {
        $this->validate(['theme' => ['required', Rule::enum(Theme::class)]]);

        Cookie::queue(Theme::COOKIE, $this->theme, self::COOKIE_MINUTES);

        $this->dispatch('theme-changed', theme: $this->theme);
    }

    public function render(): View
    {
        return view('livewire.settings', [
            'themes' => Theme::cases(),
        ])->title(__('settings.title'));
    }
}
