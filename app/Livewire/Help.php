<?php

namespace App\Livewire;

use App\Help\UserGuide;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/** The help page: the user guide in the interface language, or the one asked for. */
class Help extends Component
{
    #[Url]
    public string $language = '';

    public function render(UserGuide $guide): View
    {
        $language = UserGuide::language($this->language !== '' ? $this->language : app()->getLocale());

        return view('livewire.help', [
            'html' => $guide->html($language),
            'language' => $language,
        ])->title(__('help.title'));
    }
}
