<?php

namespace App\Livewire;

use App\Models\Pattern;
use App\Models\PatternHint;
use App\Support\SelectedLibrary;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Url;
use Livewire\Component;

/** "Nacharbeiten": every pattern with open hints, in the selected library. */
class Hints extends Component
{
    #[Url(as: 'dismissed')]
    public bool $showDismissed = false;

    public function dismiss(int $hintId): void
    {
        PatternHint::findOrFail($hintId)->dismiss();
    }

    public function restore(int $hintId): void
    {
        PatternHint::findOrFail($hintId)->restore();
    }

    public function render(): View
    {
        $library = SelectedLibrary::current();
        $visible = fn ($hints) => $this->showDismissed ? $hints : $hints->whereNull('dismissed_at');

        return view('livewire.hints', [
            'patterns' => Pattern::query()
                ->when($library, fn ($query) => $query->where('craft', $library))
                ->whereHas('hints', $visible)
                ->with(['hints' => fn ($hints) => $visible($hints)->with('relatedPattern')->orderBy('id'), 'coverImage', 'manufacturer'])
                ->orderBy('title')
                ->get(),
        ])->title(__('hints.title'));
    }
}
