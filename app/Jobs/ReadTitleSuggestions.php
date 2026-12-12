<?php

namespace App\Jobs;

use App\Files\TitleSuggestions;
use App\Models\PatternFile;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Reads the title suggestions of an instructions PDF outside the request (ticket 01):
 * parsing a large PDF takes a while.
 */
class ReadTitleSuggestions implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 300;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public PatternFile $file) {}

    public function uniqueId(): string
    {
        return (string) $this->file->id;
    }

    public function handle(TitleSuggestions $suggestions): void
    {
        $suggestions->read($this->file);
    }
}
