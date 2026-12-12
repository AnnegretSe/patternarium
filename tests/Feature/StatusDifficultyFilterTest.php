<?php

use App\Enums\Craft;
use App\Enums\Difficulty;
use App\Enums\PatternStatus;
use App\Livewire\Library;
use App\Models\Pattern;
use App\Models\User;
use App\Support\SelectedLibrary;
use Livewire\Livewire;

/*
 * Release 2, ticket 07: filter the library by status (of the current person) and by
 * difficulty. Several values at once are OR; "none" finds patterns without a value.
 */

function filterPattern(string $title, ?PatternStatus $status = null, ?Difficulty $difficulty = null, Craft $craft = Craft::Sewing): Pattern
{
    $pattern = Pattern::factory()->create(['title' => $title, 'craft' => $craft, 'difficulty' => $difficulty]);
    $pattern->setStatus($status);

    return $pattern;
}

function filteredLibrary(array $query = [], string $craft = 'sewing')
{
    return Livewire::withCookie(SelectedLibrary::COOKIE, $craft)->withQueryParams($query)->test(Library::class);
}

describe('status filter', function () {
    beforeEach(function () {
        filterPattern('Bluse Wunsch', PatternStatus::WantToMake);
        filterPattern('Hose Arbeit', PatternStatus::InProgress);
        filterPattern('Rock Fertig', PatternStatus::Done);
        filterPattern('Kleid Ohne');
    });

    it('filters by one status', function () {
        filteredLibrary(['status' => 'done'])
            ->assertSee('Rock Fertig')
            ->assertDontSee(['Bluse Wunsch', 'Hose Arbeit', 'Kleid Ohne']);
    });

    it('combines several statuses with OR', function () {
        filteredLibrary(['status' => 'want_to_make,in_progress'])
            ->assertSee(['Bluse Wunsch', 'Hose Arbeit'])
            ->assertDontSee(['Rock Fertig', 'Kleid Ohne']);
    });

    it('finds patterns without a status', function () {
        filteredLibrary(['status' => 'none'])
            ->assertSee('Kleid Ohne')
            ->assertDontSee(['Bluse Wunsch', 'Hose Arbeit', 'Rock Fertig']);

        filteredLibrary(['status' => 'none,done'])
            ->assertSee(['Kleid Ohne', 'Rock Fertig'])
            ->assertDontSee(['Bluse Wunsch', 'Hose Arbeit']);
    });

    it('ignores unknown values instead of showing nothing', function () {
        filteredLibrary(['status' => 'bogus'])
            ->assertSee(['Bluse Wunsch', 'Hose Arbeit', 'Rock Fertig', 'Kleid Ohne'])
            ->assertSet('status', '');

        filteredLibrary(['status' => 'bogus,done'])
            ->assertSee('Rock Fertig')
            ->assertDontSee('Kleid Ohne');
    });

    it('uses the status of the current person only', function () {
        $other = User::factory()->create();
        Pattern::where('title', 'Kleid Ohne')->first()->setStatus(PatternStatus::Done, $other);

        // The default person has no status for it ...
        filteredLibrary(['status' => 'done'])->assertSee('Rock Fertig')->assertDontSee('Kleid Ohne');
        filteredLibrary(['status' => 'none'])->assertSee('Kleid Ohne');

        // ... the other person has, and none for the others.
        $this->actingAs($other);
        filteredLibrary(['status' => 'done'])->assertSee('Kleid Ohne')->assertDontSee('Rock Fertig');
        filteredLibrary(['status' => 'none'])->assertSee(['Bluse Wunsch', 'Rock Fertig'])->assertDontSee('Kleid Ohne');
    });

    it('toggles values from the filter panel and keeps a canonical order', function () {
        filteredLibrary()
            ->call('toggleFilterValue', 'status', 'done')
            ->assertSet('status', 'done')
            ->call('toggleFilterValue', 'status', 'want_to_make')
            ->assertSet('status', 'want_to_make,done')
            ->call('toggleFilterValue', 'status', 'none')
            ->assertSet('status', 'want_to_make,done,none')
            ->call('toggleFilterValue', 'status', 'done')
            ->assertSet('status', 'want_to_make,none')
            ->call('toggleFilterValue', 'status', 'bogus')
            ->assertSet('status', 'want_to_make,none')
            ->call('toggleFilterValue', 'manufacturer', 'done')
            ->assertSet('manufacturer', '');
    });

    it('shows the active statuses as one removable chip', function () {
        app()->setLocale('de');

        filteredLibrary(['status' => 'want_to_make,none'])
            ->assertSeeHtml('data-filter-chip="status"')
            ->assertSee('Status: will ich machen, ohne Status')
            ->call('clearFilter', 'status')
            ->assertSet('status', '')
            ->assertSee(['Hose Arbeit', 'Rock Fertig']);
    });
});

describe('difficulty filter', function () {
    beforeEach(function () {
        filterPattern('Schal Leicht', difficulty: Difficulty::Beginner);
        filterPattern('Jacke Mittel', difficulty: Difficulty::Intermediate);
        filterPattern('Mantel Schwer', difficulty: Difficulty::Advanced);
        filterPattern('Tasche Ohne');
    });

    it('combines several levels with OR', function () {
        filteredLibrary(['difficulty' => 'beginner,intermediate'])
            ->assertSee(['Schal Leicht', 'Jacke Mittel'])
            ->assertDontSee(['Mantel Schwer', 'Tasche Ohne']);
    });

    it('finds patterns without a difficulty', function () {
        filteredLibrary(['difficulty' => 'none'])
            ->assertSee('Tasche Ohne')
            ->assertDontSee(['Schal Leicht', 'Jacke Mittel', 'Mantel Schwer']);
    });

    it('shows the active levels as one removable chip', function () {
        app()->setLocale('de');

        filteredLibrary(['difficulty' => 'beginner,none'])
            ->assertSeeHtml('data-filter-chip="difficulty"')
            ->assertSee('Schwierigkeit: Anfänger, ohne Angabe');
    });
});

describe('filter panel', function () {
    it('offers status and difficulty with their "none" option', function () {
        app()->setLocale('de');

        filteredLibrary()
            ->assertSeeHtml('data-filter-status="want_to_make"')
            ->assertSeeHtml('data-filter-status="none"')
            ->assertSeeHtml('data-filter-difficulty="advanced"')
            ->assertSeeHtml('data-filter-difficulty="none"')
            ->assertSee(['ohne Status', 'ohne Angabe']);
    });

    it('offers both filters under "All" as well', function () {
        filterPattern('Socke', PatternStatus::WantToMake, Difficulty::Beginner, Craft::Knitting);
        filterPattern('Bluse', PatternStatus::WantToMake, Difficulty::Advanced);
        filterPattern('Mütze', PatternStatus::Done, Difficulty::Beginner, Craft::Crochet);

        filteredLibrary([], 'all')
            ->assertSeeHtml('data-filter-status="in_progress"')
            ->assertSeeHtml('data-filter-difficulty="beginner"');

        filteredLibrary(['status' => 'want_to_make'], 'all')
            ->assertSee(['Socke', 'Bluse'])
            ->assertDontSee('Mütze');
    });

    it('marks the chosen values as checked', function () {
        filteredLibrary(['status' => 'done', 'difficulty' => 'none'])
            ->assertSeeHtmlInOrder(['data-filter-status="done"', 'checked'])
            ->assertSeeHtmlInOrder(['data-filter-difficulty="none"', 'checked']);
    });
});

describe('combined with other filters and search', function () {
    it('narrows with AND', function () {
        filterPattern('Bluse Anna', PatternStatus::WantToMake, Difficulty::Beginner);
        filterPattern('Bluse Berta', PatternStatus::WantToMake, Difficulty::Advanced);
        filterPattern('Hose Clara', PatternStatus::WantToMake, Difficulty::Beginner);
        filterPattern('Bluse Doris', PatternStatus::Done, Difficulty::Beginner);

        filteredLibrary(['status' => 'want_to_make', 'difficulty' => 'beginner', 'q' => 'bluse'])
            ->assertSee('Bluse Anna')
            ->assertDontSee(['Bluse Berta', 'Hose Clara', 'Bluse Doris']);
    });

    it('clears them together with all other filters', function () {
        filterPattern('Bluse Anna', PatternStatus::WantToMake);

        filteredLibrary(['status' => 'done', 'difficulty' => 'none'])
            ->assertDontSee('Bluse Anna')
            ->call('clearFilters')
            ->assertSet('status', '')
            ->assertSet('difficulty', '')
            ->assertSee('Bluse Anna');
    });
});
