<?php

use App\Enums\Difficulty;
use App\Enums\PatternStatus;
use App\Livewire\Library;
use App\Models\Pattern;
use App\Models\User;
use Livewire\Livewire;

/*
 * Release 2, ticket 08: the library's multi-select also sets status and difficulty.
 * The status is per person, so a bulk change only touches the current person's.
 */

describe('setting the status in bulk', function () {
    it('offers status and difficulty in the bulk bar', function () {
        $pattern = Pattern::factory()->create();

        Livewire::test(Library::class)
            ->set('selected', [$pattern->id])
            ->assertSeeHtml('data-bulk-status')
            ->assertSeeHtml('data-bulk-difficulty')
            ->assertSee(__('library.bulk.status'))
            ->assertSee(__('library.bulk.difficulty'))
            ->assertSee(PatternStatus::WantToMake->label())
            ->assertSee(Difficulty::Advanced->label());
    });

    it('notes that only the own status changes once there are several people', function () {
        $pattern = Pattern::factory()->create();

        Livewire::test(Library::class)
            ->set('selected', [$pattern->id])
            ->assertDontSee(__('library.bulk.status_hint'));

        User::factory()->create();

        Livewire::test(Library::class)
            ->set('selected', [$pattern->id])
            ->assertSee(__('library.bulk.status_hint'));
    });

    it('sets the status of every selected pattern and nothing else', function () {
        [$a, $b, $untouched] = Pattern::factory()->count(3)->create();

        Livewire::test(Library::class)
            ->set('selected', [$a->id, $b->id])
            ->set('bulkStatus', PatternStatus::WantToMake->value)
            ->call('setBulkStatus')
            ->assertHasNoErrors()
            ->assertSet('selected', [])
            ->assertSet('bulkStatus', '')
            ->assertSee(trans_choice('library.bulk.done_status', 2, ['name' => PatternStatus::WantToMake->label()]));

        expect($a->refresh()->status)->toBe(PatternStatus::WantToMake)
            ->and($b->refresh()->status)->toBe(PatternStatus::WantToMake)
            ->and($untouched->refresh()->status)->toBeNull();
    });

    it('removes the status', function () {
        [$a, $b] = Pattern::factory()->count(2)->create();
        $a->setStatus(PatternStatus::Done);

        Livewire::test(Library::class)
            ->set('selected', [$a->id, $b->id])
            ->set('bulkStatus', Library::BULK_CLEAR)
            ->call('setBulkStatus')
            ->assertHasNoErrors()
            ->assertSee(trans_choice('library.bulk.done_no_status', 2));

        expect($a->refresh()->status)->toBeNull()
            ->and($b->refresh()->status)->toBeNull();
    });

    it('changes only the current person\'s status', function () {
        $pattern = Pattern::factory()->create();
        $other = User::factory()->create();
        $pattern->setStatus(PatternStatus::Done, $other);

        Livewire::test(Library::class)
            ->set('selected', [$pattern->id])
            ->set('bulkStatus', PatternStatus::InProgress->value)
            ->call('setBulkStatus');

        expect($pattern->refresh()->status)->toBe(PatternStatus::InProgress)
            ->and($pattern->statusFor($other))->toBe(PatternStatus::Done);
    });

    it('requires a choice and refuses unknown values', function (string $value) {
        $pattern = Pattern::factory()->create();

        Livewire::test(Library::class)
            ->set('selected', [$pattern->id])
            ->set('bulkStatus', $value)
            ->call('setBulkStatus')
            ->assertHasErrors('bulkStatus');

        expect($pattern->refresh()->status)->toBeNull();
    })->with(['empty' => '', 'unknown' => 'finished']);
});

describe('setting the difficulty in bulk', function () {
    it('sets the difficulty of every selected pattern and nothing else', function () {
        [$a, $b, $untouched] = Pattern::factory()->count(3)->create();

        Livewire::test(Library::class)
            ->set('selected', [$a->id, $b->id])
            ->set('bulkDifficulty', Difficulty::Beginner->value)
            ->call('setBulkDifficulty')
            ->assertHasNoErrors()
            ->assertSet('selected', [])
            ->assertSet('bulkDifficulty', '')
            ->assertSee(trans_choice('library.bulk.done_difficulty', 2, ['name' => Difficulty::Beginner->label()]));

        expect($a->refresh()->difficulty)->toBe(Difficulty::Beginner)
            ->and($b->refresh()->difficulty)->toBe(Difficulty::Beginner)
            ->and($untouched->refresh()->difficulty)->toBeNull();
    });

    it('removes the difficulty', function () {
        $pattern = Pattern::factory()->create(['difficulty' => Difficulty::Advanced]);

        Livewire::test(Library::class)
            ->set('selected', [$pattern->id])
            ->set('bulkDifficulty', Library::BULK_CLEAR)
            ->call('setBulkDifficulty')
            ->assertHasNoErrors()
            ->assertSee(trans_choice('library.bulk.done_no_difficulty', 1));

        expect($pattern->refresh()->difficulty)->toBeNull();
    });

    it('requires a choice and refuses unknown values', function (string $value) {
        $pattern = Pattern::factory()->create();

        Livewire::test(Library::class)
            ->set('selected', [$pattern->id])
            ->set('bulkDifficulty', $value)
            ->call('setBulkDifficulty')
            ->assertHasErrors('bulkDifficulty');

        expect($pattern->refresh()->difficulty)->toBeNull();
    })->with(['empty' => '', 'unknown' => 'expert']);
});

it('still offers no bulk delete', function () {
    $pattern = Pattern::factory()->create();

    expect(method_exists(Library::class, 'deleteSelected'))->toBeFalse();
    Livewire::test(Library::class)
        ->set('selected', [$pattern->id])
        ->assertDontSee(__('patterns.delete.action'));
});
