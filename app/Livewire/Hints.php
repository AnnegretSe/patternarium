<?php

namespace App\Livewire;

use App\Files\TitleSuggestions;
use App\Hints\HintChecker;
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

    /**
     * Release 2, ticket 01: takes a title suggestion at a cryptic title. There is no form
     * here, so it is saved right away; the hint then disappears by itself.
     */
    public function useTitleSuggestion(int $patternId, string $suggestion): void
    {
        $pattern = Pattern::findOrFail($patternId);
        if (! in_array($suggestion, app(TitleSuggestions::class)->forPattern($pattern), true)) {
            return;
        }

        $pattern->update(['title' => TitleSuggestions::apply($pattern->title, $suggestion)]);
        app(HintChecker::class)->refresh($pattern);
    }

    public function render(): View
    {
        $library = SelectedLibrary::current();
        $visible = fn ($hints) => $this->showDismissed ? $hints : $hints->whereNull('dismissed_at');

        $patterns = Pattern::query()
            ->when($library, fn ($query) => $query->where('craft', $library))
            ->whereHas('hints', $visible)
            ->with(['hints' => fn ($hints) => $visible($hints)->with('relatedPattern')->orderBy('id'), 'coverImage', 'manufacturer'])
            ->orderBy('title')
            ->get();

        $titles = app(TitleSuggestions::class);

        return view('livewire.hints', [
            'patterns' => $patterns,
            'titleSuggestions' => $patterns
                ->filter(fn (Pattern $pattern) => $pattern->hints->contains('rule', 'cryptic_title'))
                ->mapWithKeys(fn (Pattern $pattern) => [$pattern->id => $titles->forPattern($pattern)])
                ->all(),
        ])->title(__('hints.title'));
    }
}
