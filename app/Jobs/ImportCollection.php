<?php

namespace App\Jobs;

use App\Collection\CollectionImporter;
use App\Collection\CollectionImportFailed;
use App\Collection\TransferStatus;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Settings → Data → Import: brings an uploaded export into this (empty) installation in
 * the background. The uploaded ZIP is removed afterwards, whatever the outcome.
 *
 * The job runs from the queue table of the database it replaces. That is fine: the
 * worker only deletes the job row afterwards, which no longer exists in the imported
 * database (its queue is emptied on import).
 */
class ImportCollection implements ShouldQueue
{
    use Queueable;

    public int $tries = 1;

    public int $timeout = 6 * 3600;

    /** @param  string  $upload  path of the ZIP on the local disk */
    public function __construct(public string $upload) {}

    public function handle(CollectionImporter $importer): void
    {
        $status = TransferStatus::import();
        $status->running(0);

        try {
            $manifest = $importer->import(Storage::disk('local')->path($this->upload), fn (int $percent) => $status->running($percent));
            $status->done(['patterns' => (int) ($manifest['patterns'] ?? 0)]);
        } catch (CollectionImportFailed $failure) {
            $status->failed($failure->reason, $failure->replace);
        } finally {
            Storage::disk('local')->delete($this->upload);
        }
    }

    public function failed(?Throwable $error): void
    {
        TransferStatus::import()->failed('unexpected');
        Storage::disk('local')->delete($this->upload);
    }
}
