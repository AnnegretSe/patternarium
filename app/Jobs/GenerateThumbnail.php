<?php

namespace App\Jobs;

use App\Models\Pattern;
use App\Thumbnails\ThumbnailGenerator;
use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Builds the tile image (and in plotting the motif previews) outside the request:
 * parsing and rendering PDFs and SVGs takes a while.
 */
class GenerateThumbnail implements ShouldBeUnique, ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 300;

    public bool $deleteWhenMissingModels = true;

    public function __construct(public Pattern $pattern, public bool $fresh = false) {}

    public function uniqueId(): string
    {
        return (string) $this->pattern->id;
    }

    public function handle(ThumbnailGenerator $generator): void
    {
        $generator->generate($this->pattern, $this->fresh);
    }
}
