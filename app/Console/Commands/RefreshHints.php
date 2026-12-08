<?php

namespace App\Console\Commands;

use App\Hints\HintChecker;
use App\Models\Pattern;
use Illuminate\Console\Command;

class RefreshHints extends Command
{
    protected $signature = 'patterns:hints';

    protected $description = 'Check every pattern against the "Nacharbeiten" rules again';

    public function handle(HintChecker $checker): int
    {
        $count = 0;
        Pattern::query()->each(function (Pattern $pattern) use ($checker, &$count) {
            $checker->refresh($pattern);
            $count++;
        });
        $this->info("Checked {$count} patterns.");

        return self::SUCCESS;
    }
}
