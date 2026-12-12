<?php

namespace App\Livewire\Concerns;

use App\Enums\PatternStatus;
use Illuminate\Validation\Rule;

/**
 * The status field of the pattern form (release 2, ticket 04). Empty means no status.
 */
trait EditsStatus
{
    public string $status = '';

    /**
     * @return array<string, mixed>
     */
    protected function statusRules(): array
    {
        return ['status' => ['nullable', Rule::enum(PatternStatus::class)]];
    }

    protected function statusValue(): ?PatternStatus
    {
        return PatternStatus::tryFrom($this->status);
    }
}
