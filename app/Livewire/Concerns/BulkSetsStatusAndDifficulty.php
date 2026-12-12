<?php

namespace App\Livewire\Concerns;

use App\Enums\Difficulty;
use App\Enums\PatternStatus;
use App\Hints\HintChecker;
use App\Models\Pattern;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Release 2, ticket 08: the library's multi-select sets status and difficulty.
 * The status is per person, so only the current person's status changes.
 * Needs the library's selectedPatterns() and finishBulk().
 */
trait BulkSetsStatusAndDifficulty
{
    /** Choice in the bulk bar that removes the value instead of setting one. */
    public const BULK_CLEAR = 'none';

    public string $bulkStatus = '';

    public string $bulkDifficulty = '';

    public function setBulkStatus(HintChecker $hints): void
    {
        $this->validate(
            ['bulkStatus' => ['required', Rule::in([self::BULK_CLEAR, ...array_column(PatternStatus::cases(), 'value')])]],
            attributes: ['bulkStatus' => __('status.field')],
        );
        $patterns = $this->selectedPatterns();
        if ($patterns->isEmpty()) {
            return;
        }

        $status = PatternStatus::tryFrom($this->bulkStatus);
        DB::transaction(fn () => $patterns->each(fn (Pattern $pattern) => $pattern->setStatus($status)));
        $this->finishBulk(
            $patterns,
            $hints,
            $status ? 'library.bulk.done_status' : 'library.bulk.done_no_status',
            $status?->label(),
        );
    }

    public function setBulkDifficulty(HintChecker $hints): void
    {
        $this->validate(
            ['bulkDifficulty' => ['required', Rule::in([self::BULK_CLEAR, ...array_column(Difficulty::cases(), 'value')])]],
            attributes: ['bulkDifficulty' => __('difficulty.field')],
        );
        $patterns = $this->selectedPatterns();
        if ($patterns->isEmpty()) {
            return;
        }

        $difficulty = Difficulty::tryFrom($this->bulkDifficulty);
        Pattern::whereKey($patterns->modelKeys())->update(['difficulty' => $difficulty?->value]);
        $this->finishBulk(
            $patterns,
            $hints,
            $difficulty ? 'library.bulk.done_difficulty' : 'library.bulk.done_no_difficulty',
            $difficulty?->label(),
        );
    }

    /** The bulk fields of this trait, reset together with the selection. */
    private function statusAndDifficultyBulkFields(): array
    {
        return ['bulkStatus', 'bulkDifficulty'];
    }
}
