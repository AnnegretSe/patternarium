<?php

namespace App\Console\Commands;

use App\Models\Pattern;
use App\Thumbnails\ThumbnailGenerator;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('patterns:thumbnails')]
#[Description('Queue the tile image and motif previews of every pattern again (e.g. after an update of the rules)')]
class RefreshThumbnails extends Command
{
    public function handle(ThumbnailGenerator $thumbnails): int
    {
        $count = 0;
        Pattern::query()->lazyById()->each(function (Pattern $pattern) use ($thumbnails, &$count) {
            $thumbnails->queue($pattern, fresh: true);
            $count++;
        });

        $this->info("Queued {$count} patterns. A queue worker (php artisan queue:work) builds the images.");

        return self::SUCCESS;
    }
}
