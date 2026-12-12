<?php

namespace App\Console\Commands;

use App\Files\TitleSuggestions;
use App\Models\Pattern;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('patterns:title-suggestions')]
#[Description('Read the title suggestions of every pattern again (e.g. for patterns from before release 2)')]
class RefreshTitleSuggestions extends Command
{
    public function handle(TitleSuggestions $suggestions): int
    {
        $count = 0;
        Pattern::query()->lazyById()->each(function (Pattern $pattern) use ($suggestions, &$count) {
            if ($suggestions->refresh($pattern)) {
                $count++;
            }
        });

        $this->info("Queued {$count} patterns. A queue worker (php artisan queue:work) reads the suggestions.");

        return self::SUCCESS;
    }
}
