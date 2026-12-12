<?php

use App\Enums\Craft;
use App\Enums\PatternStatus;
use App\Livewire\CreatePattern;
use App\Livewire\EditPattern;
use App\Livewire\Library;
use App\Livewire\ShowPattern;
use App\Models\Manufacturer;
use App\Models\Pattern;
use App\Models\PatternUserStatus;
use App\Models\User;
use App\Support\CurrentUser;
use Livewire\Livewire;

/*
 * Release 2, ticket 04: where the user stands with a pattern (SPEC: Release 2: Metadaten).
 * The status is per person; without a login it is the default user's.
 */

function patternWithStatus(?PatternStatus $status, array $attributes = []): Pattern
{
    $pattern = Pattern::factory()->create($attributes);
    $pattern->setStatus($status);

    return $pattern;
}

describe('the status values', function () {
    it('has want to make, in progress and done', function () {
        expect(array_map(fn (PatternStatus $s) => $s->value, PatternStatus::cases()))
            ->toBe(['want_to_make', 'in_progress', 'done']);
    });

    it('is labelled in German and English', function () {
        app()->setLocale('de');
        expect(PatternStatus::WantToMake->label())->toBe('will ich machen')
            ->and(PatternStatus::InProgress->label())->toBe('in Arbeit')
            ->and(PatternStatus::Done->label())->toBe('fertig');

        app()->setLocale('en');
        expect(PatternStatus::WantToMake->label())->toBe('want to make')
            ->and(PatternStatus::Done->label())->toBe('done');
    });

    it('is empty for a new pattern and read back as the enum', function () {
        $pattern = Pattern::factory()->create();
        expect($pattern->refresh()->status)->toBeNull();

        $pattern->setStatus(PatternStatus::InProgress);
        expect($pattern->refresh()->status)->toBe(PatternStatus::InProgress);

        $pattern->setStatus(null);
        expect($pattern->refresh()->status)->toBeNull()
            ->and(PatternUserStatus::count())->toBe(0);
    });
});

describe('the form', function () {
    it('saves a status when creating a pattern', function () {
        Livewire::test(CreatePattern::class)
            ->set('craft', 'sewing')
            ->set('title', 'Bluse Lotte')
            ->set('status', 'want_to_make')
            ->call('save')
            ->assertHasNoErrors();

        expect(Pattern::sole()->status)->toBe(PatternStatus::WantToMake);
    });

    it('allows no status', function () {
        Livewire::test(CreatePattern::class)
            ->set('craft', 'knitting')
            ->set('title', 'Raglan')
            ->call('save')
            ->assertHasNoErrors();

        expect(Pattern::sole()->status)->toBeNull();
    });

    it('rejects an unknown status', function () {
        Livewire::test(CreatePattern::class)
            ->set('craft', 'sewing')
            ->set('title', 'Bluse')
            ->set('status', 'finished')
            ->call('save')
            ->assertHasErrors('status');

        expect(Pattern::count())->toBe(0);
    });

    it('loads, changes and clears the status when editing', function () {
        $pattern = patternWithStatus(PatternStatus::InProgress);

        Livewire::test(EditPattern::class, ['pattern' => $pattern])
            ->assertSet('status', 'in_progress')
            ->set('status', 'done')
            ->call('save')
            ->assertHasNoErrors();
        expect($pattern->refresh()->status)->toBe(PatternStatus::Done);

        Livewire::test(EditPattern::class, ['pattern' => $pattern])
            ->set('status', '')
            ->call('save');
        expect($pattern->refresh()->status)->toBeNull();
    });

    it('offers every status and "none" in the form', function () {
        Livewire::test(CreatePattern::class)
            ->assertSeeHtml('data-status-field')
            ->assertSee(__('status.none'))
            ->assertSee(PatternStatus::WantToMake->label())
            ->assertSee(PatternStatus::InProgress->label())
            ->assertSee(PatternStatus::Done->label());
    });
});

describe('the detail page', function () {
    it('shows the status below the manufacturer, before the edit button', function () {
        $pattern = patternWithStatus(PatternStatus::InProgress, [
            'title' => 'Bluse Lotte',
            'manufacturer_id' => Manufacturer::create(['name' => 'nadelwerk'])->id,
        ]);

        $this->get(route('patterns.show', $pattern))->assertSeeInOrder([
            'data-pattern-manufacturer',
            'nadelwerk',
            'data-pattern-status',
            PatternStatus::InProgress->label(),
            route('patterns.edit', $pattern),
        ], false);
    });

    it('marks the current status as pressed', function () {
        $pattern = patternWithStatus(PatternStatus::Done);

        Livewire::test(ShowPattern::class, ['pattern' => $pattern])
            ->assertSeeHtml('data-status-option="done" aria-pressed="true"')
            ->assertSeeHtml('data-status-option="want_to_make" aria-pressed="false"');
    });

    it('switches the status in place, without the form', function () {
        $pattern = Pattern::factory()->create();

        Livewire::test(ShowPattern::class, ['pattern' => $pattern])
            ->call('setStatus', 'want_to_make')
            ->assertSeeHtml('data-status-option="want_to_make" aria-pressed="true"');
        expect($pattern->refresh()->status)->toBe(PatternStatus::WantToMake);
    });

    it('clears the status when the pressed one is chosen again', function () {
        $pattern = patternWithStatus(PatternStatus::InProgress);

        Livewire::test(ShowPattern::class, ['pattern' => $pattern])->call('setStatus', 'in_progress');

        expect($pattern->refresh()->status)->toBeNull();
    });

    it('ignores an unknown status', function () {
        $pattern = patternWithStatus(PatternStatus::Done);

        Livewire::test(ShowPattern::class, ['pattern' => $pattern])->call('setStatus', 'finished');

        expect($pattern->refresh()->status)->toBe(PatternStatus::Done);
    });
});

describe('the library', function () {
    it('shows a status mark with text on the tile', function () {
        patternWithStatus(PatternStatus::WantToMake, ['craft' => Craft::Sewing]);

        Livewire::test(Library::class)
            ->assertSeeHtml('data-status-mark="want_to_make"')
            ->assertSee(__('status.mark', ['status' => PatternStatus::WantToMake->label()]));
    });

    it('shows no mark without a status', function () {
        Pattern::factory()->create();

        Livewire::test(Library::class)->assertDontSeeHtml('data-status-mark');
    });

    it('has a status column in the list view', function () {
        patternWithStatus(PatternStatus::Done, ['title' => 'Bluse Lotte']);
        Pattern::factory()->create(['title' => 'Rock Ida']);

        Livewire::test(Library::class)->set('view', 'list')
            ->assertSeeHtml('data-status-column')
            ->assertSeeInOrder([__('status.field'), 'Bluse Lotte', PatternStatus::Done->label()]);
    });
});

describe('per person', function () {
    it('belongs to the default user while nobody is logged in', function () {
        $default = User::where('email', User::DEFAULT_EMAIL)->sole();
        expect(CurrentUser::get()->is($default))->toBeTrue();

        $pattern = patternWithStatus(PatternStatus::Done);

        expect(PatternUserStatus::sole()->user_id)->toBe($default->id)
            ->and($pattern->statusFor($default))->toBe(PatternStatus::Done);
    });

    it('lets two people hold different statuses for the same pattern', function () {
        $anna = User::factory()->create();
        $ben = User::factory()->create();
        $pattern = Pattern::factory()->create();

        $pattern->setStatus(PatternStatus::Done, $anna);
        $pattern->setStatus(PatternStatus::WantToMake, $ben);

        expect($pattern->statusFor($anna))->toBe(PatternStatus::Done)
            ->and($pattern->statusFor($ben))->toBe(PatternStatus::WantToMake);

        $this->actingAs($anna);
        expect(CurrentUser::get()->is($anna))->toBeTrue()
            ->and($pattern->fresh()->status)->toBe(PatternStatus::Done);
        Livewire::test(Library::class)->assertSeeHtml('data-status-mark="done"');

        $this->actingAs($ben);
        expect($pattern->fresh()->status)->toBe(PatternStatus::WantToMake);
        Livewire::test(Library::class)
            ->assertSeeHtml('data-status-mark="want_to_make"')
            ->assertDontSeeHtml('data-status-mark="done"');
    });

    it('changes only the current person\'s status on the detail page and in the form', function () {
        $anna = User::factory()->create();
        $ben = User::factory()->create();
        $pattern = Pattern::factory()->create();
        $pattern->setStatus(PatternStatus::InProgress, $ben);

        $this->actingAs($anna);
        Livewire::test(ShowPattern::class, ['pattern' => $pattern])->call('setStatus', 'done');
        Livewire::test(EditPattern::class, ['pattern' => $pattern->fresh()])
            ->assertSet('status', 'done')
            ->set('status', 'want_to_make')
            ->call('save');

        expect($pattern->statusFor($anna))->toBe(PatternStatus::WantToMake)
            ->and($pattern->statusFor($ben))->toBe(PatternStatus::InProgress);
    });

    it('goes away with the pattern', function () {
        $pattern = patternWithStatus(PatternStatus::Done);

        $pattern->delete();

        expect(PatternUserStatus::count())->toBe(0);
    });
});
