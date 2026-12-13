<?php

namespace App\Console\Commands;

use App\Collection\Backups;
use App\Collection\BackupSettings;
use App\Collection\TransferStatus;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Number;

/**
 * Release 3, ticket 05: one backup into storage/app/backups/. The scheduler runs it when
 * a backup is due (routes/console.php); by hand it backs up right away.
 */
#[Signature('collection:backup')]
#[Description('Back up the whole collection into storage/app/backups and remove the oldest backups beyond the number to keep')]
class BackupCollection extends Command
{
    public function handle(Backups $backups): int
    {
        $name = $backups->run();
        if ($name === null) {
            $this->warn('Skipped: a '.TransferStatus::busy().' is running. The scheduler tries again within the hour.');

            return self::FAILURE;
        }

        $path = (string) $backups->path($name);
        $this->info("Backed up to {$path} (".Number::fileSize((int) filesize($path)).'). Keeping the newest '.BackupSettings::keep().'.');

        return self::SUCCESS;
    }
}
