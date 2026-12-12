<?php

use App\Enums\Craft;
use App\Enums\Difficulty;
use App\Livewire\CreatePattern;
use App\Livewire\EditPattern;
use App\Livewire\Library;
use App\Livewire\ShowPattern;
use App\Models\Pattern;
use App\Models\PatternFile;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Storage::fake(PatternFile::DISK);
    Storage::fake('local');
    Queue::fake();
});

describe('the difficulty enum', function () {
    it('has three levels in ascending order with one to three spools', function () {
        expect(Difficulty::cases())->toBe([Difficulty::Beginner, Difficulty::Intermediate, Difficulty::Advanced])
            ->and(array_map(fn (Difficulty $level) => $level->value, Difficulty::cases()))->toBe(['beginner', 'intermediate', 'advanced'])
            ->and(array_map(fn (Difficulty $level) => $level->spools(), Difficulty::cases()))->toBe([1, 2, 3]);
    });

    it('has a label in both languages', function () {
        app()->setLocale('de');
        expect(Difficulty::Beginner->label())->toBe('Anfänger')
            ->and(Difficulty::Intermediate->label())->toBe('Fortgeschritten')
            ->and(Difficulty::Advanced->label())->toBe('Profi');

        app()->setLocale('en');
        expect(Difficulty::Beginner->label())->toBe('Beginner')
            ->and(Difficulty::Intermediate->label())->toBe('Intermediate')
            ->and(Difficulty::Advanced->label())->toBe('Advanced');
    });

    it('is stored on the pattern and empty by default', function () {
        $pattern = Pattern::factory()->create();
        expect($pattern->fresh()->difficulty)->toBeNull();

        $pattern->update(['difficulty' => Difficulty::Intermediate]);
        expect($pattern->fresh()->difficulty)->toBe(Difficulty::Intermediate);
    });
});

describe('the form', function () {
    it('sets the difficulty when creating a pattern', function () {
        Livewire::test(CreatePattern::class)
            ->set('craft', 'sewing')
            ->set('title', 'Bluse Lotte')
            ->assertSeeHtml('name="difficulty"')
            ->set('difficulty', 'beginner')
            ->call('save')
            ->assertHasNoErrors();

        expect(Pattern::sole()->difficulty)->toBe(Difficulty::Beginner);
    });

    it('allows creating a pattern without difficulty', function () {
        Livewire::test(CreatePattern::class)
            ->set('craft', 'knitting')
            ->set('title', 'Mütze')
            ->call('save')
            ->assertHasNoErrors();

        expect(Pattern::sole()->difficulty)->toBeNull();
    });

    it('shows, changes and clears the difficulty when editing', function () {
        $pattern = Pattern::factory()->create(['craft' => Craft::Sewing, 'difficulty' => Difficulty::Advanced]);

        Livewire::test(EditPattern::class, ['pattern' => $pattern])
            ->assertSet('difficulty', 'advanced')
            ->set('difficulty', 'intermediate')
            ->call('save')
            ->assertHasNoErrors();
        expect($pattern->fresh()->difficulty)->toBe(Difficulty::Intermediate);

        Livewire::test(EditPattern::class, ['pattern' => $pattern->fresh()])
            ->set('difficulty', '')
            ->call('save')
            ->assertHasNoErrors();
        expect($pattern->fresh()->difficulty)->toBeNull();
    });

    it('rejects unknown values', function () {
        Livewire::test(CreatePattern::class)
            ->set('craft', 'sewing')
            ->set('title', 'Bluse Lotte')
            ->set('difficulty', 'expert')
            ->call('save')
            ->assertHasErrors('difficulty');

        expect(Pattern::count())->toBe(0);
    });
});

describe('the detail page', function () {
    it('shows the difficulty as spools with its label', function () {
        $pattern = Pattern::factory()->create(['difficulty' => Difficulty::Intermediate]);

        Livewire::test(ShowPattern::class, ['pattern' => $pattern])
            ->assertSeeHtml('data-pattern-difficulty')
            ->assertSeeHtml('data-spools="2"')
            ->assertSee('Fortgeschritten');
    });

    it('shows nothing without a difficulty', function () {
        $pattern = Pattern::factory()->create();

        Livewire::test(ShowPattern::class, ['pattern' => $pattern])
            ->assertDontSeeHtml('data-pattern-difficulty');
    });
});

describe('the library', function () {
    it('has a difficulty column in the list view', function () {
        Pattern::factory()->create(['title' => 'Bluse Lotte', 'difficulty' => Difficulty::Advanced]);
        Pattern::factory()->create(['title' => 'Rock Ida']);

        Livewire::test(Library::class)
            ->set('view', 'list')
            ->assertSeeHtml('data-difficulty-column')
            ->assertSeeHtml('data-spools="3"')
            ->assertSee('Profi');
    });

    it('does not show the difficulty on tiles', function () {
        Pattern::factory()->create(['difficulty' => Difficulty::Beginner]);

        Livewire::test(Library::class)
            ->set('view', 'grid')
            ->assertDontSeeHtml('data-spools=');
    });
});
