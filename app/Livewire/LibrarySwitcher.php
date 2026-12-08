<?php

namespace App\Livewire;

use App\Enums\Craft;
use App\Support\SelectedLibrary;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Validation\ValidationException;
use Livewire\Component;

class LibrarySwitcher extends Component
{
    public function select(string $selection): void
    {
        if (! in_array($selection, SelectedLibrary::choices(), true)) {
            throw ValidationException::withMessages([
                'selection' => __('validation.in', ['attribute' => __('patterns.fields.craft')]),
            ]);
        }

        Cookie::queue(SelectedLibrary::COOKIE, $selection, SelectedLibrary::COOKIE_MINUTES);

        $this->redirectRoute('library', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.library-switcher', [
            'crafts' => Craft::cases(),
            'current' => SelectedLibrary::current(),
        ]);
    }
}
