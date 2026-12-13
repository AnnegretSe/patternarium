<?php

namespace App\Jobs;

use App\Collection\CollectionExporter;
use App\Collection\ExportFiles;
use App\Collection\TransferStatus;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * Settings → Data → Export: writes the collection into a ZIP in the background; the page
 * shows the progress and then a download link (App\Collection\TransferStatus).
 */
class ExportCollection implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    /** A large collection takes a while; the worker's own limit is meant for tile images. */
    public int $timeout = 6 * 3600;

    public function handle(CollectionExporter $exporter, ExportFiles $exports): void
    {
        $status = TransferStatus::export();
        $status->running(0);

        $path = $exports->newPath();
        $exporter->exportTo($path, fn (int $percent) => $status->running($percent));

        $exports->keepOnly(basename($path));
        $status->done(['file' => basename($path)]);
    }

    public function failed(?Throwable $error): void
    {
        TransferStatus::export()->failed('failed');
    }
}
